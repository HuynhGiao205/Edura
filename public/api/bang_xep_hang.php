
<?php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/BangXepHang/Service/BangXepHangService.php';

function traJSONBangXepHang(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    if (!Auth::check()) {
        traJSONBangXepHang(401, [
            'success' => false,
            'error' => 'Vui lòng đăng nhập.'
        ]);
    }

    $user = Auth::user();

    if (
        $user['role'] !== 'admin'
        && Auth::isMaintenance()
    ) {
        traJSONBangXepHang(503, [
            'success' => false,
            'error' => 'Hệ thống đang bảo trì.'
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        traJSONBangXepHang(405, [
            'success' => false,
            'error' => 'Phương thức không hợp lệ.'
        ]);
    }

    $service = new BangXepHangService();

    traJSONBangXepHang(200, [
        'success' => true,
        'data' => $service->layTopHocVien()
    ]);

} catch (Throwable $e) {
    error_log('[bang_xep_hang] ' . $e->getMessage());

    traJSONBangXepHang(500, [
        'success' => false,
        'error' => 'Không thể tải bảng xếp hạng.'
    ]);
}
