
<?php

header('Content-Type: application/json; charset=utf-8');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';

function traJSON(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

try {
    // 1. Kiểm tra đăng nhập
    Auth::require();
    $user = Auth::user();

    // 2. Chỉ cho phép POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        traJSON(405, [
            'success' => false,
            'error' => 'Phương thức yêu cầu không hợp lệ.'
        ]);
    }

    // 3. Kiểm tra quyền
    if (!in_array($user['role'], ['teacher', 'admin'], true)) {
        traJSON(403, [
            'success' => false,
            'error' => 'Bạn không có quyền công bố kết quả.'
        ]);
    }

    // 4. Kiểm tra CSRF
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (
        empty($csrfToken) ||
        !hash_equals(Auth::csrfToken(), $csrfToken)
    ) {
        traJSON(403, [
            'success' => false,
            'error' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.'
        ]);
    }

    // 5. Nhận question_id
    $questionId = filter_input(
        INPUT_POST,
        'question_id',
        FILTER_VALIDATE_INT
    );

    if (!$questionId || $questionId <= 0) {
        traJSON(400, [
            'success' => false,
            'error' => 'ID bài kiểm tra không hợp lệ.'
        ]);
    }

    $db = getDB();

    // 6. Kiểm tra bài kiểm tra tồn tại và lấy chủ đề
    $questionStmt = $db->prepare("
        SELECT id, topic
        FROM questions
        WHERE id = ?
        LIMIT 1
    ");
    $questionStmt->execute([$questionId]);

    $question = $questionStmt->fetch(PDO::FETCH_ASSOC);

    if (!$question) {
        traJSON(404, [
            'success' => false,
            'error' => 'Không tìm thấy bài kiểm tra.'
        ]);
    }

    // 7. Kiểm tra quyền giáo viên theo chủ đề
    if ($user['role'] === 'teacher') {
        $deptStmt = $db->prepare("
            SELECT department
            FROM users
            WHERE id = ?
            LIMIT 1
        ");
        $deptStmt->execute([$user['id']]);

        $department = trim((string)$deptStmt->fetchColumn());

        $departments = preg_split('/[,;]/', $department);
        $departments = array_filter(
            array_map('trim', $departments)
        );

        $topic = trim((string)$question['topic']);

        if (
            empty($departments) ||
            !in_array($topic, $departments, true)
        ) {
            traJSON(403, [
                'success' => false,
                'error' => 'Bạn không có quyền công bố kết quả của bài kiểm tra này.'
            ]);
        }
    }

    // 8. Đếm bài nộp hợp lệ chưa được chấm
    // Bài bị hủy được loại khỏi điều kiện công bố.
    $pendingStmt = $db->prepare("
        SELECT COUNT(*)
        FROM submissions s
        LEFT JOIN evaluations e
            ON e.submission_id = s.id
        WHERE s.question_id = ?
          AND (
              s.answer_text IS NULL
              OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
          )
          AND (
              e.id IS NULL
              OR e.score IS NULL
          )
    ");

    $pendingStmt->execute([$questionId]);
    $pendingCount = (int)$pendingStmt->fetchColumn();

    if ($pendingCount > 0) {
        traJSON(400, [
            'success' => false,
            'error' => "Còn {$pendingCount} bài làm hợp lệ chưa được chấm. Vui lòng chấm đủ trước khi công bố."
        ]);
    }

    // 9. Đếm số bài hợp lệ đã có kết quả
    $validStmt = $db->prepare("
        SELECT COUNT(*)
        FROM submissions s
        INNER JOIN evaluations e
            ON e.submission_id = s.id
        WHERE s.question_id = ?
          AND (
              s.answer_text IS NULL
              OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
          )
          AND e.score IS NOT NULL
    ");

    $validStmt->execute([$questionId]);
    $validCount = (int)$validStmt->fetchColumn();

    if ($validCount === 0) {
        traJSON(400, [
            'success' => false,
            'error' => 'Bài kiểm tra chưa có kết quả hợp lệ để công bố.'
        ]);
    }

    // 10. Công bố tất cả kết quả trong một giao dịch
    $db->beginTransaction();

    $update = $db->prepare("
        UPDATE evaluations e
        INNER JOIN submissions s
            ON s.id = e.submission_id
        SET
            e.is_published = 1,
            e.published_at = NOW()
        WHERE s.question_id = ?
          AND (
              s.answer_text IS NULL
              OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
          )
          AND e.score IS NOT NULL
          AND e.is_published = 0
    ");

    $update->execute([$questionId]);
    $publishedCount = $update->rowCount();

    $db->commit();

    traJSON(200, [
        'success' => true,
        'message' => "Đã công bố kết quả cho {$validCount} bài làm hợp lệ.",
        'published_count' => $publishedCount
    ]);

} catch (Throwable $e) {

    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    error_log('[CONG_BO_KET_QUA] ' . $e->getMessage());

    traJSON(500, [
        'success' => false,
        'error' => 'Đã xảy ra lỗi máy chủ khi công bố kết quả.'
    ]);
}
