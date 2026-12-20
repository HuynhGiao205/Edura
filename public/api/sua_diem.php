
<?php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/KetQua/Service/SuaDiemService.php';

function traJSONSuaDiem(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

try {
    Auth::require();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        traJSONSuaDiem(405, [
            'success' => false,
            'error' => 'Phương thức không hợp lệ.'
        ]);
    }

    $user = Auth::user();

    if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
        traJSONSuaDiem(403, [
            'success' => false,
            'error' => 'Bạn không có quyền sửa điểm.'
        ]);
    }

    if (!Auth::verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        traJSONSuaDiem(403, [
            'success' => false,
            'error' => 'CSRF token không hợp lệ.'
        ]);
    }

    $evalId = (int)($_POST['eval_id'] ?? 0);

    $service = new SuaDiemService();
    $result = $service->capNhat($evalId, $_POST, $user);

    traJSONSuaDiem(
        (int)$result['status'],
        $result['data']
    );

} catch (Throwable $e) {
    error_log('[sua_diem] ' . $e->getMessage());

    traJSONSuaDiem(500, [
        'success' => false,
        'error' => 'Có lỗi xảy ra khi cập nhật điểm.'
    ]);
}
