
<?php
// Chặn trình duyệt lưu cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/BaiNop/Controller/BaiNopController.php';
require_once __DIR__ . '/../../src/View/components/history/BangLichSuBaiNop.php';
require_once __DIR__ . '/../../src/Modules/BangXepHang/Service/BangXepHangService.php';

Auth::require('student');

$user = Auth::user();
$controller = new BaiNopController();
$history = $controller->layCuaHocVien((int)$user['id']);

// Gom lịch sử làm bài theo chủ đề
$groupedHistory = [];
$bangXepHang = (new BangXepHangService())->layTopHocVien();

foreach ($history as $h) {
    $topic = trim($h['topic'] ?? '');
    $topic = $topic !== '' ? $topic : 'Chủ đề chưa phân loại';

    $groupedHistory[$topic][] = $h;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử làm bài - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/lich_su.css">
</head>

<body>
    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <div class="main-content">
            <!-- BẢNG XẾP HẠNG -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-4">
        <h4 class="fw-bold mb-3">
            <i class="fas fa-trophy text-warning me-2"></i>
            Bảng xếp hạng Top 10 sinh viên
        </h4>

        <?php if (empty($bangXepHang)): ?>
            <p class="text-muted mb-0">Chưa có dữ liệu xếp hạng.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Hạng</th>
                            <th>Sinh viên</th>
                            <th>Lớp</th>
                            <th>Điểm trung bình</th>
                            <th>Số bài thi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bangXepHang as $i => $sv): ?>
                            <tr>
                                <td class="fw-bold">
                                    <?= $i + 1 ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sv['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($sv['lop'] ?? 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="fw-bold text-primary">
                                    <?= number_format((float)$sv['avg_score'], 2) ?>/10
                                </td>
                                <td><?= (int)$sv['total_exams'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- LỊCH SỬ LÀM BÀI -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">

                    <h3 class="mb-4 fw-bold">
                        <i class="fas fa-history text-primary me-2"></i>
                        Lịch sử làm bài của bạn
                    </h3>

                    <?php if (empty($groupedHistory)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5>Bạn chưa làm bài kiểm tra nào.</h5>
                            <p class="text-muted mb-0">
                                Lịch sử làm bài của bạn sẽ xuất hiện tại đây.
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php $index = 0; ?>

                            <?php foreach ($groupedHistory as $topic => $topicHistory): ?>
                                <?php
                                $index++;
                                $collapseId = 'historyCollapse' . $index;
                                $headingId = 'historyHeading' . $index;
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
                                                    Nhấn để xem lịch sử làm bài
                                                </small>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-3">
                                            <span class="topic-count">
                                                <?= count($topicHistory) ?> bài đã nộp
                                            </span>
                                            <i class="fas fa-chevron-down topic-arrow"></i>
                                        </div>
                                    </button>

                                    <div
                                        id="<?= $collapseId ?>"
                                        class="collapse"
                                        aria-labelledby="<?= $headingId ?>"
                                    >
                                        <div class="card-body border-top p-3 p-md-4">
                                            <?php renderBangLichSuBaiNop($topicHistory); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
