
<?php

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/AI/Agent/DanhGiaAgent.php';

function traJSON(int $status, array $data): never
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
        traJSON(405, ['success' => false, 'error' => 'Phương thức không hợp lệ.']);
    }

    $user = Auth::user();

    if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
        traJSON(403, ['success' => false, 'error' => 'Bạn không có quyền chấm điểm.']);
    }

    if (!Auth::verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        traJSON(403, ['success' => false, 'error' => 'CSRF token không hợp lệ.']);
    }

    $submissionId = (int)($_POST['submission_id'] ?? 0);

    if ($submissionId <= 0) {
        traJSON(400, ['success' => false, 'error' => 'ID bài nộp không hợp lệ.']);
    }

    $db = getDB();

    $stmt = $db->prepare("
        SELECT
            s.id,
            q.topic,
            (
                SELECT e.is_published
                FROM evaluations e
                WHERE e.submission_id = s.id
                ORDER BY e.id DESC
                LIMIT 1
            ) AS is_published
        FROM submissions s
        INNER JOIN questions q ON q.id = s.question_id
        WHERE s.id = ?
        LIMIT 1
    ");
    $stmt->execute([$submissionId]);
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$submission) {
        traJSON(404, ['success' => false, 'error' => 'Không tìm thấy bài nộp.']);
    }

    if ((int)($submission['is_published'] ?? 0) === 1) {
        traJSON(403, ['success' => false, 'error' => 'Kết quả đã công bố, không thể chấm lại.']);
    }

    if (($user['role'] ?? '') === 'teacher') {
        $stmt = $db->prepare("SELECT department FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$user['id']]);
        $department = trim((string)$stmt->fetchColumn());

        $topics = array_values(array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        ));

        if (!in_array(trim((string)$submission['topic']), $topics, true)) {
            traJSON(403, ['success' => false, 'error' => 'Bạn không có quyền chấm bài thuộc chủ đề này.']);
        }
    }

    $agent = new DanhGiaAgent();
    $result = $agent->chamDiem($submissionId);

    traJSON(200, [
        'success' => true,
        'data' => $result
    ]);

} catch (Throwable $e) {
    error_log('[cham_diem_ai] ' . $e->getMessage());

    traJSON(500, [
        'success' => false,
        'error' => 'Có lỗi xảy ra khi chấm điểm AI. Vui lòng thử lại.'
    ]);
}
