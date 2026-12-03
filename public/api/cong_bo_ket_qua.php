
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

    // 6. Kiểm tra bài kiểm tra tồn tại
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

    // 8. Bắt đầu transaction
    $db->beginTransaction();

    // Khóa bản ghi câu hỏi để tránh hai yêu cầu công bố
    // cùng xử lý đồng thời một bài kiểm tra.
    $lockQuestion = $db->prepare("
        SELECT id
        FROM questions
        WHERE id = ?
        FOR UPDATE
    ");
    $lockQuestion->execute([$questionId]);

    // 9. Lấy và khóa các bài nộp hợp lệ cùng kết quả đánh giá
    // Bài bị hủy không được đưa vào danh sách.
    $submissionStmt = $db->prepare("
        SELECT
            s.id AS submission_id,
            e.id AS evaluation_id,
            e.score,
            e.is_published
        FROM submissions s
        LEFT JOIN evaluations e
            ON e.submission_id = s.id
        WHERE s.question_id = ?
          AND (
              s.answer_text IS NULL
              OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
          )
        ORDER BY s.id
        FOR UPDATE
    ");

    $submissionStmt->execute([$questionId]);
    $submissions = $submissionStmt->fetchAll(PDO::FETCH_ASSOC);

    $pendingCount = 0;
    $validCount = 0;

    foreach ($submissions as $submission) {
        // Chưa có kết quả hoặc chưa có điểm
        if (
            $submission['evaluation_id'] === null ||
            $submission['score'] === null
        ) {
            $pendingCount++;
        } else {
            $validCount++;
        }
    }

    // 10. Không cho công bố nếu còn bài chưa chấm
    if ($pendingCount > 0) {
        $db->rollBack();

        traJSON(400, [
            'success' => false,
            'error' => "Còn {$pendingCount} bài làm hợp lệ chưa được chấm. Vui lòng chấm đủ trước khi công bố."
        ]);
    }

    // 11. Kiểm tra có kết quả hợp lệ hay không
    if ($validCount === 0) {
        $db->rollBack();

        traJSON(400, [
            'success' => false,
            'error' => 'Bài kiểm tra chưa có kết quả hợp lệ để công bố.'
        ]);
    }

    // 12. Công bố các kết quả chưa được công bố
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

    // Số kết quả thực sự được cập nhật
    $publishedCount = $update->rowCount();

    // 13. Hoàn tất transaction
    $db->commit();

    if ($publishedCount > 0) {
        $message = "Đã công bố kết quả cho {$publishedCount} bài làm.";
    } else {
        $message = 'Tất cả kết quả hợp lệ đã được công bố trước đó.';
    }

    traJSON(200, [
        'success' => true,
        'message' => $message,
        'valid_count' => $validCount,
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
