<?php
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/AIService.php';

header('Content-Type: application/json; charset=utf-8');
Auth::require();

try {
    if (ob_get_length()) ob_clean();
    
    $submissionId = (int)($_POST['submission_id'] ?? 0);
    $question = trim($_POST['question'] ?? '');

    if ($submissionId <= 0 || empty($question)) {
        throw new Exception('Dữ liệu không hợp lệ.');
    }

    // 1. Lấy thông tin bài làm, nhận xét
    $stmt = getDB()->prepare("
        SELECT s.answer_text, q.content AS question_content, q.topic, e.feedback, e.score, e.competency_level
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        LEFT JOIN evaluations e ON e.submission_id = s.id
        WHERE s.id = ?
    ");
    $stmt->execute([$submissionId]);
    $data = $stmt->fetch();

    if (!$data) throw new Exception('Không tìm thấy bài nộp.');
    if ($data['score'] === null) throw new Exception('Bài làm chưa được chấm điểm.');

    // 2. Lưu câu hỏi của user vào Database
    getDB()->prepare("INSERT INTO chat_history (submission_id, sender, message) VALUES (?, 'user', ?)")
          ->execute([$submissionId, $question]);

    // 3. Lấy tài liệu RAG (nếu có)
    $materials = '';
    if (!empty($data['topic'])) {
        $stmtMat = getDB()->prepare("SELECT title, content FROM learning_materials WHERE topic = ? AND source_type = 'document' LIMIT 1");
        $stmtMat->execute([$data['topic']]);
        $rowMat = $stmtMat->fetch();
        if ($rowMat) {
            $materials = "TÀI LIỆU THAM KHẢO:\n" . mb_substr($rowMat['content'], 0, 2000);
        }
    }

    // 4. LẤY DANH SÁCH GIÁO VIÊN TRONG HỆ THỐNG
    $stmtTeachers = getDB()->query("SELECT full_name FROM users WHERE role = 'teacher'");
    $teachers = $stmtTeachers->fetchAll(PDO::FETCH_COLUMN);
    $teacherList = implode(", ", $teachers);

    // 5. Lấy lịch sử chat gần đây để AI hiểu ngữ cảnh
    $stmtHist = getDB()->prepare("SELECT sender, message FROM chat_history WHERE submission_id = ? ORDER BY id DESC LIMIT 5");
    $stmtHist->execute([$submissionId]);
    $historyRows = $stmtHist->fetchAll(PDO::FETCH_ASSOC);
    $historyText = "";
    foreach (array_reverse($historyRows) as $h) {
        $role = $h['sender'] === 'user' ? 'Học viên' : 'Trợ lý';
        $historyText .= "$role: {$h['message']}\n";
    }

    // 6. Tạo Prompt Tư vấn lộ trình (Mentor)
    $ai = new AIService();
    
    $systemPrompt = "Bạn là một trợ lý giáo vụ thân thiện, gần gũi như một người thầy/cô giáo. "
                  . "Tuyệt đối KHÔNG trả lời theo kiểu máy móc. Hãy dùng từ ngữ khích lệ, xưng 'thầy/cô' và gọi 'em'. "
                  . "Khi học viên hỏi về cách học hoặc xin lời khuyên, hãy chia lời khuyên thành 3 phần: Kiến thức nền, Kỹ năng Code, và Thực hành. "
                  . "ĐẶC BIỆT: Dựa vào danh sách giáo viên sau đây: [{$teacherList}]. "
                  . "Nếu em học viên cần hỏi thêm, hãy gợi ý tên một giáo viên phù hợp trong danh sách (ví dụ: 'Em có thể tìm gặp thầy/cô [Tên] để hỏi thêm nhé'). Tuyệt đối không tự bịa ra tên giáo viên ngoài danh sách.";
    
    $userPrompt = "--- THÔNG TIN BÀI LÀM ---\n"
                . "Đề bài: {$data['question_content']}\n"
                . "Bài làm: {$data['answer_text']}\n"
                . "Điểm: {$data['score']}/10\n"
                . "Nhận xét: {$data['feedback']}\n\n";

    if (!empty($materials)) {
        $userPrompt .= "--- TÀI LIỆU THAM KHẢO ---\n" . $materials . "\n\n";
    }
    
    $userPrompt .= "--- LỊCH SỬ TRÒ CHUYỆN ---\n" . $historyText . "\n";
    $userPrompt .= "Hãy trả lời câu hỏi mới nhất của học viên một cách tự nhiên, ngắn gọn, mang tính xây dựng và gợi ý giáo viên nếu cần.";

    // 7. Gọi AI
    $answer = $ai->chat($systemPrompt, $userPrompt, 0.6, false);

    // 8. Lưu câu trả lời của AI vào Database
    getDB()->prepare("INSERT INTO chat_history (submission_id, sender, message) VALUES (?, 'ai', ?)")
          ->execute([$submissionId, $answer]);

    echo json_encode(['success' => true, 'answer' => $answer], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}