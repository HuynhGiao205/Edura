<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';
require_once __DIR__ . '/../../src/View/components/exam/TheBaiKiemTra.php';
require_once __DIR__ . '/../../src/Modules/BaiNop/Controller/BaiNopController.php';

Auth::require('student');

$user = Auth::user();
$studentId = (int)$user['id'];

// Chỉ lấy bài kiểm tra thuộc lớp/học phần sinh viên đã ghi danh.
$service = new CauHoiController();
$questions = $service->layDanhSachChoSinhVien($studentId);

$baiNopController = new BaiNopController();
$submissions = $baiNopController->layCuaHocVien($studentId);

$attemptCounts = [];

foreach ($submissions as $submission) {
    $answer = $submission['answer_text'] ?? '';

    if (
        strpos(
            $answer,
            '[BÀI THI BỊ HỦY DO HỌC VIÊN RỜI KHỎI MÀN HÌNH THI]'
        ) !== false
    ) {
        continue;
    }

    $id = (int)$submission['question_id'];
    $attemptCounts[$id] = ($attemptCounts[$id] ?? 0) + 1;
}

// Gom các bài kiểm tra theo chủ đề.
$groupedQuestions = [];

foreach ($questions as $q) {
    $topic = trim($q['topic'] ?? '');
    $topic = $topic !== '' ? $topic : 'Chủ đề chưa phân loại';

    $groupedQuestions[$topic][] = $q;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phòng thi trực tuyến - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/danh_sach_bai_kiem_tra.css">
</head>

<body>
    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="m-0 fw-bold text-primary">
                    <i class="fas fa-laptop-code me-2"></i>
                    Phòng thi trực tuyến
                </h4>
            </div>

            <?php if (empty($groupedQuestions)): ?>
                <div class="alert alert-info text-center py-5 shadow-sm">
                    <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                    <h5>Hiện chưa có bài kiểm tra nào dành cho lớp học của bạn.</h5>
                    <p class="mb-0 text-muted">
                        Bài kiểm tra sẽ xuất hiện khi giảng viên tạo bài cho học phần bạn đang theo học.
                    </p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php $index = 0; ?>

                    <?php foreach ($groupedQuestions as $topic => $topicQuestions): ?>
                        <?php
                        $index++;
                        $collapseId = 'topicCollapse' . $index;
                        $headingId = 'topicHeading' . $index;
                        ?>

                        <div class="card topic-card">
                            <button
                                class="topic-header collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= $collapseId ?>"
                                aria-expanded="false"
                                aria-controls="<?= $collapseId ?>"
                                id="<?= $headingId ?>"
                            >
                                <div class="d-flex align-items-center gap-3">
                                    <div class="topic-icon">
                                        <i class="fas fa-book-open"></i>
                                    </div>

                                    <div>
                                        <h5 class="topic-name">
                                            <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
                                        </h5>
                                        <small class="text-muted">
                                            Nhấn để xem các bài kiểm tra
                                        </small>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-3">
                                    <span class="topic-count">
                                        <?= count($topicQuestions) ?> bài kiểm tra
                                    </span>
                                    <i class="fas fa-chevron-down topic-arrow"></i>
                                </div>
                            </button>

                            <div
                                id="<?= $collapseId ?>"
                                class="collapse"
                                aria-labelledby="<?= $headingId ?>"
                            >
                                <div class="card-body bg-light border-top p-4">
                                    <div class="row g-3">
                                        <?php foreach ($topicQuestions as $q): ?>
                                            <?php
                                            renderTheBaiKiemTra(
                                                $q,
                                                $topic,
                                                $attemptCounts[(int)$q['id']] ?? 0
                                            );
                                            ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
