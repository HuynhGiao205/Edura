<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

// Thống kê số lượng theo xếp loại năng lực
$stmt = getDB()->query("
    SELECT competency_level, COUNT(*) as total 
    FROM evaluations 
    GROUP BY competency_level
");
$data = $stmt->fetchAll();

// Khởi tạo mảng mặc định
$stats = ['yếu' => 0, 'trung bình' => 0, 'khá' => 0, 'giỏi' => 0];
foreach ($data as $row) {
    $level = mb_strtolower($row['competency_level']);
    if (isset($stats[$level])) {
        $stats[$level] = $row['total'];
    }
}

// Đếm tổng số bài đã chấm và chưa chấm
$totalEvaluated = array_sum($stats);
$totalPending = getDB()->query("
    SELECT COUNT(*) FROM submissions s 
    LEFT JOIN evaluations e ON e.submission_id = s.id 
    WHERE e.id IS NULL
")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống kê Năng lực - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 text-center p-4">
                        <h5 class="text-muted">Bài đã chấm</h5>
                        <h1 class="display-4 fw-bold text-success"><?= $totalEvaluated ?></h1>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 text-center p-4">
                        <h5 class="text-muted">Bài chờ chấm</h5>
                        <h1 class="display-4 fw-bold text-warning"><?= $totalPending ?></h1>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="mb-4">Biểu đồ phân loại năng lực</h4>
                    <div style="max-width: 500px; margin: 0 auto;">
                        <canvas id="chartNangLuc"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Nhúng thư viện Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const ctx = document.getElementById('chartNangLuc').getContext('2d');
        const myChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Giỏi', 'Khá', 'Trung bình', 'Yếu'],
                datasets: [{
                    data: [
                        <?= $stats['giỏi'] ?>, 
                        <?= $stats['khá'] ?>, 
                        <?= $stats['trung bình'] ?>, 
                        <?= $stats['yếu'] ?>
                    ],
                    backgroundColor: [
                        '#48bb78', '#4299e1', '#ecc94b', '#f56565'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>