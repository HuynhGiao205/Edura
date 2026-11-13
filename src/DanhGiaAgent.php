<?php
// Bật hiển thị lỗi để dễ debug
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
        throw new Exception('Dữ liệu không hợp lệ (thiếu ID hoặc câu hỏi).');
    }

    // 1. Lấy thông tin bài làm, nhận xét và CHỦ ĐỀ
    $stmt = getDB()->prepare("
        SELECT s.answer_text, q.content AS question_content, q.topic, e.feedback, e.score, e.competency_level
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        LEFT JOIN evaluations e ON e.submission_id = s.id
        WHERE s.id = ?
    ");
    $stmt->execute([$submissionId]);
    $data = $stmt->fetch();

    if (!$data) {
        throw new Exception('Không tìm thấy bài nộp này trong hệ thống.');
    }
    if ($data['score'] === null) {
        throw new Exception('Bài làm chưa được AI chấm điểm, không thể hỏi đáp.');
    }

    // 2. LẤY TÀI LIỆU THAM KHẢO TỪ KHO RAG (Để Chatbot đọc)
    $materials = '';
    if (!empty($data['topic'])) {
        $stmtMat = getDB()->prepare("
            SELECT title, content 
            FROM learning_materials 
            WHERE topic = ? AND source_type = 'document' 
            LIMIT 1
        ");
        $stmtMat->execute([$data['topic']]);
        $rowMat = $stmtMat->fetch();
        if ($rowMat) {
            $materials = "TÀI LIỆU THAM KHẢO MÔN HỌC:\n" . mb_substr($rowMat['content'], 0, 3000); // Lấy 3000 ký tự đầu
        }
    }

    // 3. Tạo prompt cho AI
    $ai = new AIService();
    
    $systemPrompt = "Bạn là một trợ lý giáo vụ thân thiện. Hãy đọc kỹ thông tin bài làm, nhận xét của giáo viên AI, VÀ TÀI LIỆU THAM KHẢO (nếu có) bên dưới. "
                  . "Khi học viên hỏi, hãy giải thích rõ dựa trên điểm mạnh/yếu trong bài làm và TÀI LIỆU. "
                  . "Trả lời ngắn gọn, khích lệ tinh thần học viên.";
    
    $userPrompt = "--- THÔNG TIN BÀI LÀM ---\n"
                . "Đề bài: {$data['question_content']}\n"
                . "Bài làm của học viên: {$data['answer_text']}\n"
                . "Điểm số: {$data['score']}/10 (Xếp loại: {$data['competency_level']})\n"
                . "Nhận xét của AI: {$data['feedback']}\n\n";

    if (!empty($materials)) {
        $userPrompt .= "--- TÀI LIỆU THAM KHẢO ---\n" . $materials . "\n\n";
    }

    $userPrompt .= "--- CÂU HỎI CỦA HỌC VIÊN ---\n" . $question;

    // 4. Gọi AI (Truyền tham số false để trả về chat text)
    $answer = $ai->chat($systemPrompt, $userPrompt, 0.5, false);

    echo json_encode([
        'success' => true,
        'answer' => $answer
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    exit;
}