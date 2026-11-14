<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$user = Auth::user();

// 1. Lấy danh sách chuyên môn của giảng viên
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

// 2. Lấy danh sách các môn học thực sự có câu hỏi (để làm dropdown)
$availableTopics = [];
if ($user['role'] === 'admin' || empty($topics)) {
    $stmtT = getDB()->query("SELECT DISTINCT topic FROM questions WHERE topic IS NOT NULL AND topic != ''");
    $availableTopics = $stmtT->fetchAll(PDO::FETCH_COLUMN);
} else {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmtT = getDB()->prepare("SELECT DISTINCT topic FROM questions WHERE topic IN ($inQuery)");
    $stmtT->execute($topics);
    $availableTopics = $stmtT->fetchAll(PDO::FETCH_COLUMN);
}

// 3. Xác định môn học đang được chọn để xem thống kê
$selectedTopic = $_GET['topic'] ?? ($availableTopics[0] ?? '');
if (!in_array($selectedTopic, $availableTopics)) {
    $selectedTopic = $availableTopics[0] ?? '';
}

// 4. Lấy dữ liệu thống kê của môn học được chọn
$gradedCount = 0;
$pendingCount = 0;
$chartLabels = [];
$chartData = [];
$chartColors = [];

if (!empty($selectedTopic)) {
    // Đếm số bài đã chấm và chờ chấm
    $stmtCount = getDB()->prepare("
        SELECT 
            SUM(CASE WHEN e.id IS NOT NULL THEN 1 ELSE 0 END) as graded,
            SUM(CASE WHEN e.id IS NULL THEN 1 ELSE 0 END) as pending
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        LEFT JOIN evaluations e ON e.submission_id = s.id
        WHERE q.topic = ?
    ");
    $stmtCount->execute([$selectedTopic]);
    $counts = $stmtCount->fetch();
    $gradedCount = $counts['graded'] ?? 0;
    $pendingCount = $counts['pending'] ?? 0;

    // Lấy dữ liệu phân loại năng lực
    $stmtStats = getDB()->prepare("
        SELECT e.competency_level, COUNT(*) as count
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        JOIN evaluations e ON e.submission_id = s.id
        WHERE q.topic = ?
        GROUP BY e.competency_level
    ");
    $stmtStats->execute([$selectedTopic]);
    $stats = $stmtStats->fetchAll();

    // Bảng màu cho biểu đồ
    $colorMap = [
        'Xuất sắc' => '#10b981', // Xanh lá
        'Tốt' => '#3b82f6',      // Xanh dương
        'Khá' => '#f59e0b',      // Vàng cam
        'Trung bình' => '#f97316', // Cam
        'Yếu' => '#ef4444',      // Đỏ
        'Kém' => '#dc2626'       // Đỏ đậm
    ];

    foreach ($stats as $stat) {
        $level = $stat['competency_level'] ?: 'Chưa xếp loại';
        $chartLabels[] = $level;
        $chartData[] = $stat['count'];
        $chartColors[] = $colorMap[$level] ?? '#64748b'; // Màu xám nếu không khớp
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống kê Năng lực - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
        .stat-card { border-radius: 12px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            
            <!-- Bộ lọc môn học -->
            <div class="card stat-card mb-4">
                <div class="card-body d-flex align-items-center justify-content-between p-4">
                    <h4 class="m-0 fw-bold text-primary"><i class="fas fa-chart-pie me-2"></i> Thống kê Năng lực</h4>
                    <form method="GET" class="d-flex align-items-center gap-2">
                        <label class="fw-bold text-nowrap mb-0">Chọn Môn học:</label>
                        <select name="topic" class="form-select border-primary fw-bold text-primary" onchange="this.form.submit()" style="min-width: 250px;">
                            <?php if (empty($availableTopics)): ?>
                                <option value="">-- Chưa có môn học nào --</option>
                            <?php else: ?>
                                <?php foreach ($availableTopics as $t): ?>
                                    <option value="<?= htmlspecialchars($t) ?>" <?= $selectedTopic === $t ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (empty($selectedTopic)): ?>
                <div class="alert alert-warning shadow-sm">
                    <i class="fas fa-exclamation-triangle"></i> Chưa có dữ liệu môn học nào để thống kê.
                </div>
            <?php else: ?>
                
                <!-- Thẻ đếm số liệu -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card stat-card text-center p-4">
                            <h5 class="text-muted mb-2">Bài đã chấm</h5>
                            <h1 class="display-4 fw-bold text-success m-0"><?= $gradedCount ?></h1>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card stat-card text-center p-4">
                            <h5 class="text-muted mb-2">Bài chờ chấm</h5>
                            <h1 class="display-4 fw-bold text-warning m-0"><?= $pendingCount ?></h1>
                        </div>
                    </div>
                </div>

                <!-- Biểu đồ -->
                <div class="card stat-card p-4">
                    <h5 class="fw-bold text-dark mb-4">Biểu đồ phân loại năng lực (Môn: <?= htmlspecialchars($selectedTopic) ?>)</h5>
                    
                    <?php if (empty($chartData)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="fas fa-chart-pie fa-3x mb-3 text-secondary opacity-50"></i>
                            <h5>Chưa có dữ liệu điểm để vẽ biểu đồ.</h5>
                        </div>
                    <?php else: ?>
                        <div style="position: relative; height: 400px; display: flex; justify-content: center;">
                            <canvas id="competencyChart"></canvas>
                        </div>
                        
                        <script>
                            const ctx = document.getElementById('competencyChart').getContext('2d');
                            new Chart(ctx, {
                                type: 'doughnut', // Biểu đồ tròn rỗng
                                data: {
                                    labels: <?= json_encode($chartLabels) ?>,
                                    datasets: [{
                                        data: <?= json_encode($chartData) ?>,
                                        backgroundColor: <?= json_encode($chartColors) ?>,
                                        borderWidth: 2,
                                        borderColor: '#ffffff',
                                        hoverOffset: 10
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            position: 'right',
                                            labels: { font: { size: 14, family: 'Segoe UI' }, padding: 20 }
                                        }
                                    },
                                    cutout: '60%' // Độ dày của vòng tròn
                                }
                            });
                        </script>
                    <?php endif; ?>
                </div>

            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>