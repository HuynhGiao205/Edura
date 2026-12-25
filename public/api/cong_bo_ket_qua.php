
<?php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/KetQua/Service/CongBoKetQuaService.php';

function traJSONCongBo(int $status, array $data): never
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
        traJSONCongBo(405, [
            'success' => false,
            'error' => 'Phương thức không hợp lệ.'
        ]);
    }

    $user = Auth::user();

    if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
        traJSONCongBo(403, [
            'success' => false,
            'error' => 'Bạn không có quyền công bố kết quả.'
        ]);
    }

    if (!Auth::verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        traJSONCongBo(403, [
            'success' => false,
            'error' => 'CSRF token không hợp lệ.'
        ]);
    }

    $service = new CongBoKetQuaService();

if (isset($_POST['topic'])) {
    // Công bố toàn bộ kết quả theo chủ đề.
    $topic = trim((string)$_POST['topic']);

    $result = $service->congBoTheoChuDe(
        $topic,
        $user
    );
} else {
    // Giữ tương thích với chức năng công bố theo bài kiểm tra cũ.
    $questionId = (int)($_POST['question_id'] ?? 0);

    $result = $service->congBo(
        $questionId,
        $user
    );
}

    traJSONCongBo(
        (int)$result['status'],
        $result['data']
    );

} catch (Throwable $e) {
    error_log('[cong_bo_ket_qua] ' . $e->getMessage());

    traJSONCongBo(500, [
        'success' => false,
        'error' => 'Có lỗi xảy ra khi công bố kết quả.'
    ]);
}
