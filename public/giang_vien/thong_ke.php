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

$criteriaStats = $data['criteriaStats'];
$outcomeStats = $data['outcomeStats'];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Thống kê Năng lực - Edura AI</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        rel="stylesheet"
    >

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

 <link rel="stylesheet" href="../assets/css/thong_ke_giao_vien.css">
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div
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
        <?php require __DIR__ . '/../../src/View/components/thongke/BangTieuChi.php'; ?>
        <?php require __DIR__ . '/../../src/View/components/thongke/BangChuanDauRa.php'; ?>

        <?php if (!$canViewStats): ?>

            <div class="alert alert-warning shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Bạn chưa được phân công chủ đề chuyên môn hoặc chưa có chủ đề phù hợp để thống kê.
            </div>

        <?php else: ?>

            <h5 class="section-title mb-3">
                <i class="fas fa-chart-line me-2"></i>
                Tổng quan kết quả
            </h5>

            <div class="row g-3 mb-4">

                <div class="col-xl col-md-4 col-6">
                    <div class="card stat-card text-center p-3 h-100">
                        <div class="text-muted">Tổng bài nộp</div>
                        <div class="stat-number text-primary">
                            <?= $totalCount ?>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-4 col-6">
                    <div class="card stat-card text-center p-3 h-100">
                        <div class="text-muted">Đã chấm</div>
                        <div class="stat-number text-success">
                            <?= $gradedCount ?>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-4 col-6">
                    <div class="card stat-card text-center p-3 h-100">
                        <div class="text-muted">Chờ chấm</div>
                        <div class="stat-number text-warning">
                            <?= $pendingCount ?>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-6 col-6">
                    <div class="card stat-card text-center p-3 h-100">
                        <div class="text-muted">Đã công bố</div>
                        <div class="stat-number text-info">
                            <?= $publishedCount ?>
                        </div>
                    </div>
                </div>

                <div class="col-xl col-md-6 col-12">
                    <div class="card stat-card text-center p-3 h-100">
                        <div class="text-muted">Điểm TB chính thức</div>
                        <div class="stat-number text-dark">
                            <?= $averageScore !== null
                                ? number_format($averageScore, 2)
                                : '--' ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- BIỂU ĐỒ CHÍNH THỨC -->

            <div class="card stat-card p-4 mb-4">

                <h5 class="section-title mb-2">
                    <i class="fas fa-chart-pie me-2"></i>
                    Phân loại năng lực - Kết quả chính thức
                </h5>

                <p class="section-note">
                    Chỉ tính các bài đã được giảng viên công bố kết quả.
                </p>

                <?php if (empty($officialData)): ?>

                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-chart-pie fa-3x mb-3 opacity-50"></i>
                        <h6>Chưa có kết quả chính thức để thống kê.</h6>
                    </div>

                <?php else: ?>

                    <div class="chart-container">
                        <canvas id="officialChart"></canvas>
                    </div>

                <?php endif; ?>

            </div>

            <!-- BIỂU ĐỒ AI -->

            <div class="card stat-card p-4 mb-4">

                <h5 class="section-title mb-2">
                    <i class="fas fa-robot me-2"></i>
                    Phân tích năng lực từ AI
                </h5>

                <p class="section-note">
                    Bao gồm tất cả bài đã chấm, kể cả bài chưa được công bố.
                    Biểu đồ phục vụ giảng viên theo dõi và rà soát kết quả AI.
                </p>

                <?php if (empty($analysisData)): ?>

                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-chart-bar fa-3x mb-3 opacity-50"></i>
                        <h6>Chưa có dữ liệu đánh giá AI.</h6>
                    </div>

                <?php else: ?>

                    <div class="chart-container">
                        <canvas id="analysisChart"></canvas>
                    </div>

                <?php endif; ?>

            </div>

            <!-- THỐNG KÊ TIÊU CHÍ -->

            <div class="card stat-card p-4 mb-4">

                <h5 class="section-title mb-2">
                    <i class="fas fa-list-check me-2"></i>
                    Phân tích theo tiêu chí đánh giá
                </h5>

                <p class="section-note">
                    Danh sách hiển thị toàn bộ tiêu chí thuộc các học phần
                    được phép xem. Điểm trung bình chỉ được tính khi có
                    dữ liệu đánh giá chi tiết.
                </p>

                <?php if (empty($criteriaStats)): ?>

                    <div class="alert alert-light border mb-0">
                        Học phần chưa có tiêu chí đánh giá được thiết lập.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover">

                            <thead>
                                <tr>
                                    <th>Mã tiêu chí</th>
                                    <th>Tên tiêu chí</th>
                                    <th class="text-center">Số bài đánh giá</th>
                                    <th class="text-center">Điểm trung bình</th>
                                    <th class="text-center">Điểm tối đa</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($criteriaStats as $item): ?>

                                    <tr>
                                        <td class="fw-bold text-primary">
                                            <?= e($item['criteria_code']) ?>
                                        </td>

                                        <td>
                                            <?= e($item['criteria_name']) ?>
                                        </td>

                                        <td class="text-center">
                                            <?= (int)$item['evaluation_count'] ?>
                                        </td>

                                        <td class="text-center fw-bold">
                                            <?= $item['average_score'] !== null
                                                ? number_format((float)$item['average_score'], 2)
                                                : 'Chưa có dữ liệu' ?>
                                        </td>

                                        <td class="text-center">
                                            <?= number_format((float)$item['max_score'], 2) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

            <!-- THỐNG KÊ CLO -->

            <div class="card stat-card p-4 mb-4">

                <h5 class="section-title mb-2">
                    <i class="fas fa-graduation-cap me-2"></i>
                    Phân tích theo chuẩn đầu ra CLO
                </h5>

                <p class="section-note">
                    Tổng hợp các tiêu chí được liên kết với từng chuẩn đầu ra.
                    CLO vẫn được hiển thị khi học phần chưa có bài nộp hoặc
                    chưa có dữ liệu đánh giá.
                </p>

                <?php if (empty($outcomeStats)): ?>

                    <div class="alert alert-light border mb-0">
                        Học phần chưa có chuẩn đầu ra CLO được thiết lập.
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-bordered table-hover">

                            <thead>
                                <tr>
                                    <th>Mã CLO</th>
                                    <th>Tên chuẩn đầu ra</th>
                                    <th class="text-center">Số bài đánh giá</th>
                                    <th class="text-center">Số tiêu chí</th>
                                    <th class="text-center">Điểm trung bình</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($outcomeStats as $item): ?>

                                    <tr>
                                        <td class="fw-bold text-primary">
                                            <?= e($item['outcome_code']) ?>
                                        </td>

                                        <td>
                                            <?= e($item['outcome_name']) ?>
                                        </td>

                                        <td class="text-center">
                                            <?= (int)$item['evaluation_count'] ?>
                                        </td>

                                        <td class="text-center">
                                            <?= (int)$item['criteria_count'] ?>
                                        </td>

                                        <td class="text-center fw-bold">
                                            <?= $item['average_score'] !== null
                                                ? number_format((float)$item['average_score'], 2)
                                                : 'Chưa có dữ liệu' ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="../assets/js/thong_ke_giao_vien.js"></script>


    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
