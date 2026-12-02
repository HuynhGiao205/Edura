<?php
ini_set('display_errors', 0);
error_reporting(0);
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/DanhGiaAgent.php';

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

// Chỉ giảng viên và quản trị viên được chấm điểm hàng loạt
$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'error' => 'Bạn không có quyền sử dụng chức năng chấm điểm hàng loạt.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {
    if (ob_get_length()) ob_clean();
    
    // Lấy bài chưa có điểm theo quyền của người dùng
if ($user['role'] === 'admin') {
    $stmt = getDB()->query("
        SELECT s.id
        FROM submissions s
        LEFT JOIN evaluations e ON e.submission_id = s.id
        WHERE e.id IS NULL
    ");
} else {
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
        throw new RuntimeException(
            'Tài khoản chưa được cấu hình chuyên môn.'
        );
    }

    $placeholders = implode(',', array_fill(0, count($topics), '?'));

    $stmt = getDB()->prepare("
        SELECT s.id
        FROM submissions s
        INNER JOIN questions q ON q.id = s.question_id
        LEFT JOIN evaluations e ON e.submission_id = s.id
        WHERE e.id IS NULL
          AND q.topic IN ($placeholders)
    ");
    $stmt->execute($topics);
}

$pendingSubmissions = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $count = 0;
    $agent = new DanhGiaAgent();
    
    // Chạy vòng lặp chấm từng bài
    foreach ($pendingSubmissions as $id) {
        try {
            $agent->chamDiem((int)$id);
            $count++;
        } catch (Exception $e) {
            // Bỏ qua nếu 1 bài bị lỗi, chạy tiếp bài khác
            continue;
        }
    }

    echo json_encode([
        'success' => true,
        'message' => "Đã chấm xong $count bài nộp!"
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    if (ob_get_length()) ob_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}