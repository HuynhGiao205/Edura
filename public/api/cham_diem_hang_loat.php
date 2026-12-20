
<?php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/AI/Agent/DanhGiaAgent.php';

function traJSONHangLoat(int $status, array $data): never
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
        traJSONHangLoat(405, ['success' => false, 'error' => 'Phương thức không hợp lệ.']);
    }

    $user = Auth::user();

    if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
        traJSONHangLoat(403, ['success' => false, 'error' => 'Bạn không có quyền chấm điểm.']);
    }

    if (!Auth::verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        traJSONHangLoat(403, ['success' => false, 'error' => 'CSRF token không hợp lệ.']);
    }

    $db = getDB();
    $params = [];

    $sql = "
        SELECT s.id
        FROM submissions s
        INNER JOIN questions q ON q.id = s.question_id
        WHERE NOT EXISTS (
            SELECT 1
            FROM evaluations e
            WHERE e.submission_id = s.id
        )
        AND (
            s.answer_text IS NULL
            OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
        )
    ";

    if (($user['role'] ?? '') === 'teacher') {
        $stmt = $db->prepare("SELECT department FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$user['id']]);
        $department = trim((string)$stmt->fetchColumn());

        $topics = array_values(array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        ));

        if (empty($topics)) {
            traJSONHangLoat(403, [
                'success' => false,
                'error' => 'Bạn chưa được phân công chủ đề chấm bài.'
            ]);
        }

        $placeholders = implode(',', array_fill(0, count($topics), '?'));
        $sql .= " AND q.topic IN ($placeholders)";
        $params = $topics;
    }

    $sql .= " ORDER BY s.id ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $submissionIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($submissionIds)) {
        traJSONHangLoat(200, [
            'success' => true,
            'message' => 'Không có bài nộp mới cần chấm.',
            'count' => 0,
            'error_count' => 0
        ]);
    }

    $agent = new DanhGiaAgent();
    $count = 0;
    $errorCount = 0;

    foreach ($submissionIds as $id) {
        try {
            $agent->chamDiem((int)$id);
            $count++;
        } catch (Throwable $e) {
            $errorCount++;
            error_log('[cham_diem_hang_loat] Bài nộp ' . $id . ': ' . $e->getMessage());
        }
    }

    $message = "Đã chấm thành công {$count} bài nộp.";

    if ($errorCount > 0) {
        $message .= " Có {$errorCount} bài gặp lỗi, vui lòng kiểm tra lại.";
    }

    traJSONHangLoat(200, [
        'success' => true,
        'message' => $message,
        'count' => $count,
        'error_count' => $errorCount
    ]);

} catch (Throwable $e) {
    error_log('[cham_diem_hang_loat] ' . $e->getMessage());

    traJSONHangLoat(500, [
        'success' => false,
        'error' => 'Có lỗi xảy ra khi chấm điểm hàng loạt.'
    ]);
}
