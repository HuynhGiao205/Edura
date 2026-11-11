<?php
ini_set('display_errors', 0);
error_reporting(0);
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/DanhGiaAgent.php';

header('Content-Type: application/json; charset=utf-8');
Auth::require();

try {
    if (ob_get_length()) ob_clean();
    
    // Chỉ lấy những bài chưa có điểm (LEFT JOIN với bảng evaluations)
    $stmt = getDB()->query("
        SELECT s.id FROM submissions s
        LEFT JOIN evaluations e ON e.submission_id = s.id
        WHERE e.id IS NULL
    ");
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