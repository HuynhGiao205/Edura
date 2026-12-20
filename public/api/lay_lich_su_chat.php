
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/ChatAI/Controller/ChatAIController.php';

header('Content-Type: application/json; charset=utf-8');

function traVeJson(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    traVeJson(405, [
        'success' => false,
        'error' => 'Phương thức không được hỗ trợ.'
    ]);
}

Auth::require();

$user = Auth::user();
$submissionId = (int)($_GET['submission_id'] ?? 0);

$controller = new ChatAIController();

$result = $controller->layLichSu(
    $submissionId,
    $user
);

traVeJson(
    (int)($result['status'] ?? 500),
    $result['data'] ?? [
        'success' => false,
        'error' => 'Không thể tải lịch sử trò chuyện.'
    ]
);
