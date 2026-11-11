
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

    // Lấy ID bài nộp
    $submissionId = (int)($_POST['submission_id'] ?? 0);

    if ($submissionId <= 0) {
        $respond(400, [
            'success' => false,
            'error' => 'ID bài nộp không hợp lệ.'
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
