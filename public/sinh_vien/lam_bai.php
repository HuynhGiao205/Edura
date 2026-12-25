
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/BaiNop/Controller/BaiNopController.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';

Auth::require('student');

$user = Auth::user();
$csrfToken = Auth::csrfToken();

$questionId = (int)($_GET['id'] ?? 0);

// Kiểm tra quyền truy cập bài thi theo lớp/học phần đã ghi danh.
$cauHoiController = new CauHoiController();

if (
    !$cauHoiController->kiemTraSinhVienDuocLamBai(
        $questionId,
        (int)$user['id']
    )
) {
    http_response_code(403);
    exit('Bạn không thuộc lớp học phần được phép làm bài kiểm tra này.');
}

$controller = new BaiNopController();

$question = $controller->layCauHoiTheoId($questionId);

if (!$question) {
    die('Không tìm thấy câu hỏi này.');
}

$message = '';

$submissions = $controller->layCuaHocVien((int)$user['id']);

$usedAttempts = 0;

foreach ($submissions as $submission) {
    if ((int)$submission['question_id'] !== $questionId) {
        continue;
    }

    if (
        strpos(
            $submission['answer_text'] ?? '',
            '[BÀI THI BỊ HỦY DO HỌC VIÊN RỜI KHỎI MÀN HÌNH THI]'
        ) !== false
    ) {
        continue;
    }

    $usedAttempts++;
}

$maxAttempts = max(1, (int)($question['max_attempts'] ?? 1));
$remainingAttempts = max(0, $maxAttempts - $usedAttempts);
$isExhausted = $remainingAttempts <= 0;

$isExpired = (
    !empty($question['deadline'])
    && strtotime($question['deadline']) < time()
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = 'Phiên gửi bài không hợp lệ. Vui lòng tải lại trang.';

    } elseif ($isExpired) {
        $message = 'Đã quá hạn nộp bài!';

    } elseif ($isExhausted) {
        $message = 'Bạn đã hết số lần được phép nộp bài.';

    } else {
        $answer = trim($_POST['answer'] ?? '');

        if ($answer === '') {
            $message = 'Vui lòng nhập câu trả lời!';
        } else {
            try {
                $controller->taoMoi(
                    (int)$user['id'],
                    $questionId,
                    $answer
                );

                header('Location: danh_sach_bai_kiem_tra.php?submitted=1');
                exit;

            } catch (RuntimeException $e) {
                $message = $e->getMessage();

            } catch (InvalidArgumentException $e) {
                $message = $e->getMessage();
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Làm bài thi - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/lam_bai.css">
</head>

<body
    class="bg-light"
    data-duration-seconds="<?= !empty($question['duration']) ? (int)$question['duration'] * 60 : 0 ?>"
>

    <!-- THANH CẢNH BÁO CHẾ ĐỘ THI -->
    <div class="bg-danger text-white text-center py-2 fw-bold shadow-sm sticky-top d-flex justify-content-center align-items-center gap-4">
        <span>
            <i class="fas fa-exclamation-triangle"></i>
            CHẾ ĐỘ THI ĐANG BẬT
        </span>

        <?php if (!empty($question['duration'])): ?>
            <span id="timer-box" class="text-dark">
                <i class="far fa-clock"></i>
                <span id="timer-display">--:--</span>
            </span>
        <?php endif; ?>
    </div>

    <div class="container mt-4 mb-5">
        <div class="row justify-content-center">
            <div class="col-md-10">

                <a
                    href="danh_sach_bai_kiem_tra.php"
                    class="text-decoration-none mb-3 d-inline-block text-secondary"
                    onclick="return confirm('Bạn có chắc muốn hủy bài thi? Mọi thao tác sẽ không được lưu.');"
                >
                    ← Hủy làm bài và quay lại
                </a>

                <div class="card shadow-lg border-0">
                    <div class="card-body p-4">

                        <h3 class="mb-4 text-primary fw-bold">
                            Phòng thi trực tuyến
                        </h3>

                        <!-- NỘI DUNG ĐỀ BÀI -->
                        <div
                            class="alert alert-primary bg-opacity-10 border-primary border-start border-4 no-select"
                            oncopy="return false;"
                            oncut="return false;"
                            oncontextmenu="return false;"
                        >
                            <strong>
                                Đề bài (Chủ đề:
                                <?= htmlspecialchars($question['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>):
                            </strong>

                            <br><br>

                            <div class="fs-5">
                                <?= nl2br(htmlspecialchars($question['content'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                            </div>

                            <?php if (!empty($question['attachment'])): ?>
                                <hr>

                                <div class="mt-2">
                                    <strong>
                                        <i class="fas fa-paperclip"></i>
                                        Tệp đính kèm:
                                    </strong>

                                    <a
                                        href="../uploads/<?= htmlspecialchars($question['attachment'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        class="btn btn-sm btn-outline-primary ms-2"
                                    >
                                        <i class="fas fa-download"></i>
                                        Tải xuống
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($question['deadline'])): ?>
                                <hr>

                                <div class="text-danger fw-bold">
                                    ⏰ Hạn chót nộp bài:
                                    <?= date('d/m/Y H:i', strtotime($question['deadline'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- THÔNG BÁO -->
                        <?php if ($message !== ''): ?>
                            <div class="alert alert-danger fw-bold">
                                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <!-- KIỂM TRA HẠN VÀ SỐ LƯỢT -->
                        <?php if ($isExpired): ?>

                            <div class="alert alert-danger text-center fw-bold py-4">
                                ⛔ Đã quá hạn nộp bài.
                                Hệ thống đã đóng bài kiểm tra này.
                            </div>

                        <?php elseif ($isExhausted): ?>

                            <div class="alert alert-danger text-center fw-bold py-4">
                                ⛔ Bạn đã sử dụng hết <?= $maxAttempts ?> lượt nộp bài.
                            </div>

                        <?php else: ?>

                            <div class="alert alert-info">
                                <i class="fas fa-redo me-1"></i>
                                Số lần đã nộp:
                                <?= $usedAttempts ?>/<?= $maxAttempts ?>.
                                Còn lại:
                                <?= $remainingAttempts ?> lượt.
                            </div>

                            <!-- FORM NỘP BÀI -->
                            <form method="POST" id="quizForm">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                >

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        Câu trả lời của bạn:
                                    </label>

                                    <textarea
                                        name="answer"
                                        id="answer-input"
                                        class="form-control"
                                        rows="12"
                                        placeholder="Nhập nội dung bài làm tại đây..."
                                        required
                                    ><?= htmlspecialchars($_POST['answer'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

                                    <small class="text-muted mt-1 d-block">
                                        Sau khi nộp bài, giảng viên sẽ xem xét và đánh giá kết quả.
                                        Bạn có thể xem điểm sau khi kết quả được công bố.
                                    </small>
                                </div>

                                <button
                                    type="submit"
                                    class="btn btn-success w-100 fw-bold py-3 fs-5"
                                    onclick="return confirm('Bạn có chắc chắn muốn nộp bài?');"
                                >
                                    <i class="fas fa-paper-plane"></i>
                                    Nộp bài
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- SCRIPT CHỐNG GIAN LẬN & ĐẾM NGƯỢC THỜI GIAN -->
    <script src="../assets/js/lam_bai.js"></script>

</body>
</html>
