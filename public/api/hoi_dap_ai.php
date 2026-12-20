
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/ChatAI/Controller/ChatAIController.php';

header('Content-Type: application/json; charset=utf-8');

function traVeJson(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// Chỉ chấp nhận POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    traVeJson(405, [
        'success' => false,
        'error' => 'Phương thức không được hỗ trợ.'
    ]);
}

// Kiểm tra đăng nhập.
Auth::require();

// Kiểm tra CSRF.
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!Auth::verifyCsrfToken($csrfToken)) {
    traVeJson(403, [
        'success' => false,
        'error' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.'
    ]);
}

try {
    $user = Auth::user();

    $submissionId = (int)($_POST['submission_id'] ?? 0);
    $question = trim((string)($_POST['question'] ?? ''));

    $controller = new ChatAIController();

    $result = $controller->hoiDap(
        $submissionId,
        $question,
        $user
    );

    traVeJson(
        (int)($result['status'] ?? 500),
        $result['data'] ?? [
            'success' => false,
            'error' => 'Không thể xử lý câu hỏi.'
        ]
    );
} catch (Throwable $e) {
    error_log(
        '[ChatAI API] ' . $e->getMessage()
    );

    traVeJson(500, [
        'success' => false,
        'error' => 'Hệ thống đang gặp sự cố khi xử lý câu hỏi. Vui lòng thử lại sau.'
    ]);
}
