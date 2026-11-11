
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


    // ==========================================
    // 4. KIỂM TRA KẾT QUẢ ĐÁNH GIÁ
    // ==========================================

    $db = getDB();

    $check = $db->prepare("
        SELECT id
        FROM evaluations
        WHERE id = ?
        LIMIT 1
    ");

    $check->execute([$evalId]);

    if (!$check->fetch(PDO::FETCH_ASSOC)) {
        traJSON(404, [
            'success' => false,
            'error' => 'Không tìm thấy kết quả đánh giá.'
        ]);
    }


    // ==========================================
    // 5. CẬP NHẬT ĐIỂM GIÁO VIÊN
    // ==========================================

    $stmt = $db->prepare("
        UPDATE evaluations
        SET
            score = ?,
            feedback = ?,
            is_manual_edited = 1
        WHERE id = ?
    ");

    $stmt->execute([
        $newScore,
        $newFeedback,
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
        'error' => $e->getMessage()
    ]);
}
