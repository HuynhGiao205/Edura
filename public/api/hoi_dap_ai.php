<?php
ini_set('display_errors', 0);
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/AIService.php';

header('Content-Type: application/json; charset=utf-8');

// Chỉ chấp nhận POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Phương thức yêu cầu không hợp lệ.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

Auth::require();

// Kiểm tra CSRF token
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!Auth::verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Phiên yêu cầu không hợp lệ. Vui lòng tải lại trang.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if (ob_get_length()) ob_clean();
    
    $submissionId = (int)($_POST['submission_id'] ?? 0);
    $question = trim($_POST['question'] ?? '');

    if ($submissionId <= 0 || empty($question)) {
        throw new Exception('Dữ liệu không hợp lệ.');
    }

    // 1. Kiểm tra quyền truy cập và lấy thông tin bài làm
$user = Auth::user();

if (!in_array($user['role'] ?? '', ['student', 'teacher', 'admin'], true)) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Bạn không có quyền sử dụng chức năng này.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}


$sql = "
    SELECT
        s.answer_text,
        q.content AS question_content,
        q.topic,
        e.feedback,
        e.score,
        e.competency_level,
        e.is_published
    FROM submissions s
    JOIN questions q ON q.id = s.question_id
    LEFT JOIN evaluations e ON e.submission_id = s.id
    WHERE s.id = ?
";


$params = [$submissionId];

// Học viên chỉ được truy cập bài làm của mình
if ($user['role'] === 'student') {
    $sql .= " AND s.user_id = ?";
    $params[] = $user['id'];
}

// Giảng viên chỉ được truy cập bài thuộc chuyên môn
if ($user['role'] === 'teacher') {
    $deptStmt = getDB()->prepare("
        SELECT department
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $deptStmt->execute([$user['id']]);

    $department = trim((string)$deptStmt->fetchColumn());

    $topics = array_filter(
        array_map('trim', preg_split('/[,;]/', $department))
    );

    if (empty($topics)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Tài khoản chưa được cấu hình chuyên môn.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $placeholders = implode(',', array_fill(0, count($topics), '?'));

    $sql .= " AND q.topic IN ($placeholders)";
    $params = array_merge($params, $topics);
}

$stmt = getDB()->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Không tìm thấy bài nộp hoặc bạn không có quyền truy cập.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Học viên chỉ được sử dụng chatbot khi kết quả đã công bố
if (
    $user['role'] === 'student' &&
    (int)($data['is_published'] ?? 0) !== 1
) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Kết quả chưa được giáo viên công bố. Bạn chưa thể sử dụng chatbot.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($data['score'] === null) {
    throw new Exception('Bài làm chưa được chấm điểm.');
}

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