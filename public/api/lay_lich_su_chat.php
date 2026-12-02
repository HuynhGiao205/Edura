
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
error_reporting(E_ALL);

$respond = static function (int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

// Chỉ chấp nhận GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $respond(405, [
        'success' => false,
        'error' => 'Phương thức yêu cầu không hợp lệ.'
    ]);
}

Auth::require();

$user = Auth::user();

if (!in_array($user['role'] ?? '', ['student', 'teacher', 'admin'], true)) {
    $respond(403, [
        'success' => false,
        'error' => 'Bạn không có quyền truy cập.'
    ]);
}

$submissionId = (int)($_GET['submission_id'] ?? 0);

if ($submissionId <= 0) {
    $respond(400, [
        'success' => false,
        'error' => 'ID bài nộp không hợp lệ.'
    ]);
}

// Kiểm tra quyền truy cập bài nộp
$sql = "
    SELECT
        s.id,
        s.user_id,
        q.topic,
        e.is_published
    FROM submissions s
    INNER JOIN questions q ON q.id = s.question_id
    LEFT JOIN evaluations e ON e.submission_id = s.id
    WHERE s.id = ?
";

$params = [$submissionId];

if ($user['role'] === 'student') {
    $sql .= " AND s.user_id = ?";
    $params[] = $user['id'];
}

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
        $respond(403, [
            'success' => false,
            'error' => 'Tài khoản chưa được cấu hình chuyên môn.'
        ]);
    }

    $placeholders = implode(',', array_fill(0, count($topics), '?'));
    $sql .= " AND q.topic IN ($placeholders)";
    $params = array_merge($params, $topics);
}

$stmt = getDB()->prepare($sql);
$stmt->execute($params);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    $respond(403, [
        'success' => false,
        'error' => 'Không tìm thấy bài nộp hoặc bạn không có quyền truy cập.'
    ]);
}

// Học viên chỉ được xem lịch sử chatbot sau khi kết quả được công bố
if (
    $user['role'] === 'student' &&
    (int)($submission['is_published'] ?? 0) !== 1
) {
    $respond(403, [
        'success' => false,
        'error' => 'Kết quả chưa được giáo viên công bố. Bạn chưa thể xem lịch sử chatbot.'
    ]);
}

// Chỉ lấy lịch sử sau khi xác minh quyền
$stmt = getDB()->prepare("
    SELECT sender, message
    FROM chat_history
    WHERE submission_id = ?
    ORDER BY id ASC
");
$stmt->execute([$submissionId]);

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

$respond(200, [
    'success' => true,
    'history' => $history
]);
