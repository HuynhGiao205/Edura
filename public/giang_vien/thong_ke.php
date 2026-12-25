
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/ThongKe/Service/ThongKeService.php';

Auth::require();
$user = Auth::user();

if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$isAdmin = $user['role'] === 'admin';
$selectedCourseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

$data = (new ThongKeService())->layDuLieu(
    (int)$user['id'],
    $isAdmin,
    $selectedCourseId
);

$availableCourses = $data['availableCourses'];
$canViewStats = $data['canViewStats'];
$selectedCourseId = $data['selectedCourseId'];

$totalCount = $data['totalCount'];
$gradedCount = $data['gradedCount'];
$pendingCount = $data['pendingCount'];
$publishedCount = $data['publishedCount'];
$averageScore = $data['averageScore'];

$officialLabels = $data['officialLabels'];
$officialData = $data['officialData'];
$officialColors = $data['officialColors'];

$analysisLabels = $data['analysisLabels'];
$analysisData = $data['analysisData'];
$analysisColors = $data['analysisColors'];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Thống kê năng lực - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="/Edura/public/assets/css/thong_ke_giao_vien.css?v=2">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main
        class="main-content"
        id="stats-chart-data"
        data-official-labels="<?= e(json_encode($officialLabels, JSON_UNESCAPED_UNICODE)) ?>"
        data-official-data="<?= e(json_encode($officialData)) ?>"
        data-official-colors="<?= e(json_encode($officialColors)) ?>"
        data-analysis-labels="<?= e(json_encode($analysisLabels, JSON_UNESCAPED_UNICODE)) ?>"
        data-analysis-data="<?= e(json_encode($analysisData)) ?>"
        data-analysis-colors="<?= e(json_encode($analysisColors)) ?>"
    >

        <?php require __DIR__ . '/../../src/View/components/thongke/BoLocHocPhan.php'; ?>

        <?php if (!$canViewStats): ?>

            <div class="stats-empty-alert">
                <span class="stats-empty-alert__icon">
                    <i class="fas fa-circle-info"></i>
                </span>

                <div>
                    <strong>Chưa có dữ liệu thống kê</strong>
                    <p class="mb-0">
                        Bạn chưa được phân công chủ đề chuyên môn hoặc chưa có chủ đề phù hợp để thống kê.
                    </p>
                </div>
            </div>

        <?php else: ?>

            <!-- TỔNG QUAN -->

            <section class="stats-overview">

                <div class="stats-section-heading">
                    <div>
                        <span class="stats-eyebrow">TỔNG QUAN</span>
                        <h2>Tình hình đánh giá</h2>
                        <p>
                            Theo dõi tiến độ chấm bài và kết quả học tập trong học phần.
                        </p>
                    </div>

                    <span class="stats-heading-icon">
                        <i class="fas fa-chart-line"></i>
                    </span>
                </div>

                <div class="stats-kpi-grid">

                    <article class="stats-kpi stats-kpi--purple">
                        <div class="stats-kpi__top">
                            <span class="stats-kpi__label">Tổng bài nộp</span>
                            <span class="stats-kpi__icon">
                                <i class="fas fa-file-arrow-up"></i>
                            </span>
                        </div>

                        <div class="stats-kpi__value">
                            <?= (int)$totalCount ?>
                        </div>

                        <div class="stats-kpi__hint">
                            Tổng số bài sinh viên đã nộp
                        </div>
                    </article>

                    <article class="stats-kpi stats-kpi--green">
                        <div class="stats-kpi__top">
                            <span class="stats-kpi__label">Đã chấm</span>
                            <span class="stats-kpi__icon">
                                <i class="fas fa-check-double"></i>
                            </span>
                        </div>

                        <div class="stats-kpi__value">
                            <?= (int)$gradedCount ?>
                        </div>

                        <div class="stats-kpi__hint">
                            Bài đã có kết quả đánh giá
                        </div>
                    </article>

                    <article class="stats-kpi stats-kpi--orange">
                        <div class="stats-kpi__top">
                            <span class="stats-kpi__label">Chờ chấm</span>
                            <span class="stats-kpi__icon">
                                <i class="fas fa-hourglass-half"></i>
                            </span>
                        </div>

                        <div class="stats-kpi__value">
                            <?= (int)$pendingCount ?>
                        </div>

                        <div class="stats-kpi__hint">
                            Bài đang chờ được đánh giá
                        </div>
                    </article>

                    <article class="stats-kpi stats-kpi--blue">
                        <div class="stats-kpi__top">
                            <span class="stats-kpi__label">Đã công bố</span>
                            <span class="stats-kpi__icon">
                                <i class="fas fa-bullhorn"></i>
                            </span>
                        </div>

                        <div class="stats-kpi__value">
                            <?= (int)$publishedCount ?>
                        </div>

                        <div class="stats-kpi__hint">
                            Kết quả sinh viên đã xem được
                        </div>
                    </article>

                    <article class="stats-kpi stats-kpi--pink">
                        <div class="stats-kpi__top">
                            <span class="stats-kpi__label">Điểm TB chính thức</span>
                            <span class="stats-kpi__icon">
                                <i class="fas fa-star"></i>
                            </span>
                        </div>

                        <div class="stats-kpi__value">
                            <?= $averageScore !== null
                                ? number_format((float)$averageScore, 2)
                                : '--' ?>
                        </div>

                        <div class="stats-kpi__hint">
                            Tính trên kết quả đã công bố
                        </div>
                    </article>

                </div>
            </section>

            <!-- BIỂU ĐỒ -->

            <section class="stats-charts-section">

                <div class="stats-section-heading">
                    <div>
                        <span class="stats-eyebrow">PHÂN TÍCH DỮ LIỆU</span>
                        <h2>Phân bố năng lực</h2>
                        <p>
                            Đối chiếu kết quả chính thức với dữ liệu đánh giá từ AI.
                        </p>
                    </div>
                </div>

                <div class="row g-4">

                    <!-- KẾT QUẢ CHÍNH THỨC -->

                    <div class="col-12 col-xxl-6">

                        <article class="stats-chart-card h-100">

                            <div class="stats-chart-card__header">

                                <div class="stats-chart-card__title-wrap">

                                    <span class="stats-chart-card__icon stats-chart-card__icon--official">
                                        <i class="fas fa-award"></i>
                                    </span>

                                    <div>
                                        <h3>Phân loại năng lực</h3>
                                        <span class="stats-chart-tag">
                                            KẾT QUẢ CHÍNH THỨC
                                        </span>
                                    </div>

                                </div>

                                <span class="stats-chart-card__index">01</span>

                            </div>

                            <p class="stats-chart-description">
                                Chỉ tính các bài đã được giảng viên công bố kết quả.
                            </p>

                            <?php if (empty($officialData)): ?>

                                <div class="stats-chart-empty">
                                    <span>
                                        <i class="fas fa-chart-pie"></i>
                                    </span>

                                    <strong>Chưa có kết quả chính thức</strong>

                                    <p>
                                        Khi có bài được công bố, biểu đồ sẽ hiển thị phân bố năng lực tại đây.
                                    </p>
                                </div>

                            <?php else: ?>

                                <div class="stats-chart-container">
                                    <canvas id="officialChart"></canvas>
                                </div>

                            <?php endif; ?>

                        </article>

                    </div>

                    <!-- PHÂN TÍCH AI -->

                    <div class="col-12 col-xxl-6">

                        <article class="stats-chart-card h-100">

                            <div class="stats-chart-card__header">

                                <div class="stats-chart-card__title-wrap">

                                    <span class="stats-chart-card__icon stats-chart-card__icon--ai">
                                        <i class="fas fa-wand-magic-sparkles"></i>
                                    </span>

                                    <div>
                                        <h3>Phân tích năng lực từ AI</h3>
                                        <span class="stats-chart-tag stats-chart-tag--ai">
                                            DỮ LIỆU AI
                                        </span>
                                    </div>

                                </div>

                                <span class="stats-chart-card__index">02</span>

                            </div>

                            <p class="stats-chart-description">
                                Bao gồm tất cả bài đã chấm, kể cả bài chưa được công bố.
                                Biểu đồ hỗ trợ giảng viên theo dõi và rà soát kết quả AI.
                            </p>

                            <?php if (empty($analysisData)): ?>

                                <div class="stats-chart-empty">
                                    <span>
                                        <i class="fas fa-robot"></i>
                                    </span>

                                    <strong>Chưa có dữ liệu đánh giá AI</strong>

                                    <p>
                                        Sau khi có bài được AI đánh giá, dữ liệu phân bố năng lực sẽ xuất hiện tại đây.
                                    </p>
                                </div>

                            <?php else: ?>

                                <div class="stats-chart-container">
                                    <canvas id="analysisChart"></canvas>
                                </div>

                            <?php endif; ?>

                        </article>

                    </div>

                </div>
            </section>

        <?php endif; ?>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/thong_ke_giao_vien.js"></script>

<?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>
