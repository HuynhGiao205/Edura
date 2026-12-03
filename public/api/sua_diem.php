
<?php

// ==========================================
// 1. CẤU HÌNH RESPONSE JSON
// ==========================================

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
ini_set('log_errors', '1');

error_reporting(E_ALL);

ob_start();

function traJSON(int $status, array $data): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }

    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

try {

    // ==========================================
    // 2. NẠP CẤU HÌNH VÀ KIỂM TRA ĐĂNG NHẬP
    // ==========================================

    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../src/Auth.php';

    Auth::require();

$user = Auth::user();

// Kiểm tra CSRF token
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!Auth::verifyCsrfToken($csrfToken)) {
    traJSON(403, [
        'success' => false,
        'error' => 'Phiên yêu cầu không hợp lệ. Vui lòng tải lại trang.'
    ]);
}

    if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
        traJSON(403, [
            'success' => false,
            'error' => 'Bạn không có quyền sửa điểm.'
        ]);
    }

    // Chỉ chấp nhận POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        traJSON(405, [
            'success' => false,
            'error' => 'Phương thức yêu cầu không hợp lệ.'
        ]);
    }


    // ==========================================
    // 3. LẤY VÀ KIỂM TRA DỮ LIỆU
    // ==========================================

    $evalId = (int)($_POST['eval_id'] ?? 0);

    $scoreInput = $_POST['score'] ?? null;

    $newFeedback = trim(
        (string)($_POST['feedback'] ?? '')
    );
$newCompetencyLevel = trim(
    (string)($_POST['competency_level'] ?? '')
);

$allowedLevels = [
    'Yếu',
    'Trung bình',
    'Khá',
    'Giỏi',
    'Xuất sắc'
];
    if (
        $evalId <= 0 ||
        $scoreInput === null ||
        !is_numeric($scoreInput)
    ) {
        traJSON(400, [
            'success' => false,
            'error' => 'Dữ liệu cập nhật không hợp lệ.'
        ]);
    }

    $newScore = (float)$scoreInput;
    // Tự động xác định xếp loại theo điểm mới.
if ($newScore < 4.0) {
    $newCompetencyLevel = 'Yếu';
} elseif ($newScore < 5.5) {
    $newCompetencyLevel = 'Trung bình';
} elseif ($newScore < 7.0) {
    $newCompetencyLevel = 'Khá';
} elseif ($newScore < 8.5) {
    $newCompetencyLevel = 'Giỏi';
} else {
    $newCompetencyLevel = 'Xuất sắc';
}
    if (
        !is_finite($newScore) ||
        $newScore < 0 ||
        $newScore > 10
    ) {
        traJSON(400, [
            'success' => false,
            'error' => 'Điểm phải nằm trong khoảng từ 0 đến 10.'
        ]);
    }
    if (
    $newCompetencyLevel !== '' &&
    !in_array($newCompetencyLevel, $allowedLevels, true)
) {
    traJSON(400, [
        'success' => false,
        'error' => 'Mức năng lực không hợp lệ.'
    ]);
}
// ==========================================
// 4. KIỂM TRA KẾT QUẢ VÀ QUYỀN SỬA ĐIỂM
// ==========================================

$db = getDB();

$check = $db->prepare("
    SELECT
        e.id,
        e.is_published,
        s.id AS submission_id,
        q.topic
    FROM evaluations e
    INNER JOIN submissions s ON s.id = e.submission_id
    INNER JOIN questions q ON q.id = s.question_id
    WHERE e.id = ?
    LIMIT 1
");

$check->execute([$evalId]);
$evaluation = $check->fetch(PDO::FETCH_ASSOC);

if (!$evaluation) {
    traJSON(404, [
        'success' => false,
        'error' => 'Không tìm thấy kết quả đánh giá.'
    ]);
}

// Không cho phép sửa kết quả đã công bố
if ((int)$evaluation['is_published'] === 1) {
    traJSON(403, [
        'success' => false,
        'error' => 'Kết quả đã được công bố. Không thể sửa điểm.'
    ]);
}

// Giáo viên chỉ được sửa điểm thuộc chuyên môn
if ($user['role'] === 'teacher') {
    $deptStmt = $db->prepare("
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

    if (
        empty($topics) ||
        !in_array(trim((string)$evaluation['topic']), $topics, true)
    ) {
        traJSON(403, [
            'success' => false,
            'error' => 'Bạn không có quyền sửa điểm bài nộp ngoài chuyên môn.'
        ]);
    }
}


    // ==========================================
    // 5. CẬP NHẬT ĐIỂM GIÁO VIÊN
    // ==========================================
$stmt = $db->prepare("
    UPDATE evaluations
    SET
        score = ?,
        feedback = ?,
        competency_level = ?,
        is_manual_edited = 1
    WHERE id = ?
      AND is_published = 0
");

$stmt->execute([
    $newScore,
    $newFeedback,
    $newCompetencyLevel,
    $evalId
]);


    // ==========================================
    // 6. ĐỌC LẠI KẾT QUẢ SAU KHI CẬP NHẬT
    // ==========================================

    $verify = $db->prepare("
        SELECT
            id,
            submission_id,
            score,
            feedback,
            competency_level,
            is_manual_edited
        FROM evaluations
        WHERE id = ?
        LIMIT 1
    ");

    $verify->execute([$evalId]);

    $updatedData = $verify->fetch(PDO::FETCH_ASSOC);

    if (!$updatedData) {
        throw new RuntimeException(
            'Không thể xác nhận kết quả sau khi cập nhật.'
        );
    }


    // ==========================================
    // 7. TRẢ KẾT QUẢ
    // ==========================================

    traJSON(200, [
        'success' => true,
        'message' => 'Cập nhật điểm thành công.',
        'data' => [
            'eval_id' => (int)$updatedData['id'],
            'submission_id' => (int)$updatedData['submission_id'],
            'score' => (float)$updatedData['score'],
            'feedback' => $updatedData['feedback'],
            'competency_level' => $updatedData['competency_level'],
            'is_manual_edited' => (int)$updatedData['is_manual_edited']
        ]
    ]);

} catch (Throwable $e) {

    error_log(
        '[SUA_DIEM] ' .
        $e->getMessage() .
        ' tại ' .
        $e->getFile() .
        ':' .
        $e->getLine()
    );

    traJSON(500, [
    'success' => false,
    'error' => 'Có lỗi xảy ra khi cập nhật điểm. Vui lòng thử lại.'
]);
}
