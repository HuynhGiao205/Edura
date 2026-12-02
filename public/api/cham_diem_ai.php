
<?php

// Luôn trả dữ liệu JSON
header('Content-Type: application/json; charset=utf-8');

// Không in cảnh báo PHP trực tiếp vào response
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Hàm trả JSON
$respond = static function (int $status, array $data): void {
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
};

try {

    // Chỉ chấp nhận POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $respond(405, [
            'success' => false,
            'error' => 'Phương thức yêu cầu không hợp lệ.'
        ]);
    }

    // Nạp các thành phần hệ thống
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../src/Auth.php';
    require_once __DIR__ . '/../../src/DanhGiaAgent.php';

    // Kiểm tra đăng nhập
Auth::require();

// Kiểm tra CSRF token
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!Auth::verifyCsrfToken($csrfToken)) {
    $respond(403, [
        'success' => false,
        'error' => 'Phiên yêu cầu không hợp lệ. Vui lòng tải lại trang.'
    ]);
}

// Chỉ giảng viên và quản trị viên được phép chấm điểm
$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    $respond(403, [
        'success' => false,
        'error' => 'Bạn không có quyền sử dụng chức năng chấm điểm AI.'
    ]);
}

// Lấy ID bài nộp
$submissionId = (int)($_POST['submission_id'] ?? 0);

    if ($submissionId <= 0) {
        $respond(400, [
            'success' => false,
            'error' => 'ID bài nộp không hợp lệ.'
        ]);
    }

    // Kiểm tra phạm vi bài nộp theo chuyên môn
if ($user['role'] === 'teacher') {
    $stmt = getDB()->prepare("
        SELECT department
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);

    $department = trim((string)$stmt->fetchColumn());
    $topics = array_filter(
        array_map('trim', preg_split('/[,;]/', $department))
    );

    if (empty($topics)) {
        $respond(403, [
            'success' => false,
            'error' => 'Tài khoản chưa được cấu hình chuyên môn.'
        ]);
    }

    $placeholders = implode(',', array_fill(0, count($topics), '?'));

    $stmt = getDB()->prepare("
        SELECT s.id
        FROM submissions s
        INNER JOIN questions q ON q.id = s.question_id
        WHERE s.id = ?
          AND q.topic IN ($placeholders)
        LIMIT 1
    ");

    $stmt->execute(array_merge([$submissionId], $topics));

    if (!$stmt->fetchColumn()) {
        $respond(403, [
            'success' => false,
            'error' => 'Bạn không có quyền chấm bài nộp ngoài chuyên môn của mình.'
        ]);
    }
}

// Không cho phép chấm lại bài đã công bố kết quả
$stmt = getDB()->prepare("
    SELECT is_published
    FROM evaluations
    WHERE submission_id = ?
    LIMIT 1
");
$stmt->execute([$submissionId]);

$isPublished = $stmt->fetchColumn();

if ($isPublished !== false && (int)$isPublished === 1) {
    $respond(403, [
        'success' => false,
        'error' => 'Bài làm đã được công bố kết quả, không thể chấm điểm lại.'
    ]);
}

// Khởi tạo Agent đánh giá
$agent = new DanhGiaAgent();

    // Thực hiện chấm điểm
    $ketQua = $agent->chamDiem($submissionId);

    // Trả kết quả thành công
    $respond(200, [
        'success' => true,
        'data' => $ketQua
    ]);

} catch (Throwable $e) {

    // Ghi lỗi chi tiết vào log Apache
    error_log(
        '[CHAM_DIEM_AI] ' .
        get_class($e) . ': ' .
        $e->getMessage() .
        ' tại ' . $e->getFile() .
        ':' . $e->getLine()
    );

    // Trả lỗi JSON
    $respond(500, [
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
