
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    die("Bạn không có quyền truy cập trang này.");
}

$db = getDB();

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// =====================================================
// 1. PHÂN QUYỀN VÀ LẤY DANH SÁCH HỌC PHẦN
// =====================================================

$availableCourses = [];
$teacherTopics = [];

$isAdmin = $user['role'] === 'admin';

if ($isAdmin) {

    $stmt = $db->query("
        SELECT id, course_code, course_name
        FROM courses
        ORDER BY course_name
    ");

    $availableCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    $stmt = $db->prepare("
        SELECT department
        FROM users
        WHERE id = ?
    ");

    $stmt->execute([$user['id']]);

    $teacherDept = trim((string)$stmt->fetchColumn());

    $teacherTopics = array_values(array_filter(
        array_map('trim', preg_split('/[,;]/', $teacherDept))
    ));

    if (!empty($teacherTopics)) {

        $placeholders = implode(
            ',',
            array_fill(0, count($teacherTopics), '?')
        );

        // Học phần được phân công trực tiếp theo tên
        // hoặc có câu hỏi thuộc chủ đề được phân công.
        $stmt = $db->prepare("
            SELECT DISTINCT
                c.id,
                c.course_code,
                c.course_name
            FROM courses c
            WHERE
                c.course_name IN ($placeholders)

                OR EXISTS (
                    SELECT 1
                    FROM questions q
                    WHERE q.course_id = c.id
                      AND q.topic IN ($placeholders)
                )
            ORDER BY c.course_name
        ");

        $stmt->execute(array_merge(
            $teacherTopics,
            $teacherTopics
        ));

        $availableCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$canViewStats = $isAdmin || !empty($teacherTopics);

// =====================================================
// 2. LẤY BỘ LỌC HỌC PHẦN
// =====================================================

$selectedCourseId = isset($_GET['course_id'])
    ? (int)$_GET['course_id']
    : 0;

$validCourseIds = array_map(
    'intval',
    array_column($availableCourses, 'id')
);

if (
    $selectedCourseId !== 0 &&
    !in_array($selectedCourseId, $validCourseIds, true)
) {
    $selectedCourseId = 0;
}

// =====================================================
// 3. TẠO ĐIỀU KIỆN LỌC
// =====================================================

// Điều kiện cho thống kê bài nộp và biểu đồ
$scopeSql = '';
$scopeParams = [];

if (!$isAdmin) {

    if (!empty($teacherTopics)) {

        $placeholders = implode(
            ',',
            array_fill(0, count($teacherTopics), '?')
        );

        $scopeSql = " AND q.topic IN ($placeholders) ";
        $scopeParams = $teacherTopics;

    } else {

        $scopeSql = " AND 1 = 0 ";
    }
}

$filterSql = '';
$filterParams = [];

if ($selectedCourseId > 0) {
    $filterSql = " AND q.course_id = ? ";
    $filterParams[] = $selectedCourseId;
}

$queryParams = array_merge(
    $scopeParams,
    $filterParams
);

// Điều kiện riêng cho thống kê CLO và tiêu chí.
// Không phụ thuộc vào bảng submissions.
$criteriaScopeSql = '';
$criteriaScopeParams = [];

if (!$isAdmin) {

    if (!empty($validCourseIds)) {

        $coursePlaceholders = implode(
            ',',
            array_fill(0, count($validCourseIds), '?')
        );

        $criteriaScopeSql = "
            AND co.course_id IN ($coursePlaceholders)
        ";

        $criteriaScopeParams = $validCourseIds;

    } else {

        $criteriaScopeSql = " AND 1 = 0 ";
    }
}

if ($selectedCourseId > 0) {

    $criteriaScopeSql .= "
        AND co.course_id = ?
    ";

    $criteriaScopeParams[] = $selectedCourseId;
}

// Loại bài thi đã bị hủy
$validSubmissionCondition = "
    COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%'
";

// =====================================================
// 4. KHỞI TẠO DỮ LIỆU
// =====================================================

$totalCount = 0;
$gradedCount = 0;
$pendingCount = 0;
$publishedCount = 0;
$averageScore = null;

$officialLabels = [];
$officialData = [];
$officialColors = [];

$analysisLabels = [];
$analysisData = [];
$analysisColors = [];

$criteriaStats = [];
$outcomeStats = [];

$colorMap = [
    'Xuất sắc' => '#10b981',
    'Giỏi' => '#3b82f6',
    'Khá' => '#f59e0b',
    'Trung bình' => '#f97316',
    'Yếu' => '#ef4444',
    'Kém' => '#dc2626',
    'Chưa xếp loại' => '#64748b'
];

// =====================================================
// 5. TRUY VẤN THỐNG KÊ
// =====================================================

if ($canViewStats) {

    // -------------------------------------------------
    // 5.1. TỔNG QUAN SỐ LƯỢNG BÀI NỘP
    // -------------------------------------------------

    $stmt = $db->prepare("
        SELECT
            COUNT(s.id) AS total_count,

            SUM(
                CASE
                    WHEN e.id IS NOT NULL
                     AND e.score IS NOT NULL
                    THEN 1 ELSE 0
                END
            ) AS graded_count,

            SUM(
                CASE
                    WHEN e.id IS NULL
                      OR e.score IS NULL
                    THEN 1 ELSE 0
                END
            ) AS pending_count,

            SUM(
                CASE
                    WHEN e.is_published = 1
                     AND e.score IS NOT NULL
                    THEN 1 ELSE 0
                END
            ) AS published_count,

            AVG(
                CASE
                    WHEN e.is_published = 1
                     AND e.score IS NOT NULL
                    THEN e.score
                    ELSE NULL
                END
            ) AS average_score

        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        LEFT JOIN evaluations e ON e.submission_id = s.id

        WHERE 1 = 1
            $scopeSql
            $filterSql
            AND $validSubmissionCondition
    ");

    $stmt->execute($queryParams);
    $counts = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalCount = (int)($counts['total_count'] ?? 0);
    $gradedCount = (int)($counts['graded_count'] ?? 0);
    $pendingCount = (int)($counts['pending_count'] ?? 0);
    $publishedCount = (int)($counts['published_count'] ?? 0);

    $averageScore = $counts['average_score'] !== null
        ? (float)$counts['average_score']
        : null;

    // -------------------------------------------------
    // 5.2. KẾT QUẢ CHÍNH THỨC
    // -------------------------------------------------

    $stmt = $db->prepare("
        SELECT
            e.competency_level,
            COUNT(*) AS total

        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        JOIN evaluations e ON e.submission_id = s.id

        WHERE 1 = 1
            $scopeSql
            $filterSql
            AND e.is_published = 1
            AND e.score IS NOT NULL
            AND $validSubmissionCondition

        GROUP BY e.competency_level
        ORDER BY total DESC
    ");

    $stmt->execute($queryParams);
    $officialStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($officialStats as $stat) {

        $level = trim((string)$stat['competency_level']);

        if ($level === '') {
            $level = 'Chưa xếp loại';
        }

        $officialLabels[] = $level;
        $officialData[] = (int)$stat['total'];
        $officialColors[] = $colorMap[$level] ?? '#64748b';
    }

    // -------------------------------------------------
    // 5.3. PHÂN TÍCH AI
    // -------------------------------------------------

    $stmt = $db->prepare("
        SELECT
            e.competency_level,
            COUNT(*) AS total

        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        JOIN evaluations e ON e.submission_id = s.id

        WHERE 1 = 1
            $scopeSql
            $filterSql
            AND e.score IS NOT NULL
            AND $validSubmissionCondition

        GROUP BY e.competency_level
        ORDER BY total DESC
    ");

    $stmt->execute($queryParams);
    $analysisStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($analysisStats as $stat) {

        $level = trim((string)$stat['competency_level']);

        if ($level === '') {
            $level = 'Chưa xếp loại';
        }

        $analysisLabels[] = $level;
        $analysisData[] = (int)$stat['total'];
        $analysisColors[] = $colorMap[$level] ?? '#64748b';
    }

    // -------------------------------------------------
    // 5.4. THỐNG KÊ THEO TIÊU CHÍ ĐÁNH GIÁ
    // -------------------------------------------------
    // Bắt đầu từ assessment_criteria để luôn hiển thị
    // tiêu chí kể cả khi chưa có bài nộp.
    // -------------------------------------------------

    $stmt = $db->prepare("
        SELECT
            ac.id AS criteria_id,
            ac.criteria_code,
            ac.criteria_name,
            ac.max_score,

            COUNT(
                DISTINCT CASE
                    WHEN q.id IS NOT NULL THEN e.id
                    ELSE NULL
                END
            ) AS evaluation_count,

            ROUND(
                AVG(
                    CASE
                        WHEN q.id IS NOT NULL THEN ed.score
                        ELSE NULL
                    END
                ),
                2
            ) AS average_score

        FROM assessment_criteria ac

        JOIN course_outcomes co
            ON co.id = ac.outcome_id

        JOIN courses c
            ON c.id = co.course_id

        LEFT JOIN evaluation_details ed
            ON ed.criteria_id = ac.id

        LEFT JOIN evaluations e
            ON e.id = ed.evaluation_id
            AND e.score IS NOT NULL

        LEFT JOIN submissions s
            ON s.id = e.submission_id
            AND COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%'

        LEFT JOIN questions q
            ON q.id = s.question_id
            AND q.course_id = co.course_id

        WHERE 1 = 1
            $criteriaScopeSql

        GROUP BY
            ac.id,
            ac.criteria_code,
            ac.criteria_name,
            ac.max_score

        ORDER BY
            c.course_name,
            co.outcome_code,
            ac.criteria_code
    ");

    $stmt->execute($criteriaScopeParams);
    $criteriaStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // -------------------------------------------------
    // 5.5. THỐNG KÊ THEO CHUẨN ĐẦU RA CLO
    // -------------------------------------------------
    // Bắt đầu từ course_outcomes để luôn hiển thị CLO.
    // -------------------------------------------------

    $stmt = $db->prepare("
        SELECT
            co.id AS outcome_id,
            co.outcome_code,
            co.outcome_name,

            COUNT(
                DISTINCT CASE
                    WHEN q.id IS NOT NULL THEN e.id
                    ELSE NULL
                END
            ) AS evaluation_count,

            COUNT(DISTINCT ac.id) AS criteria_count,

            ROUND(
                AVG(
                    CASE
                        WHEN q.id IS NOT NULL
                        THEN (ed.score / NULLIF(ac.max_score, 0)) * 10
                        ELSE NULL
                    END
                ),
                2
            ) AS average_score

        FROM course_outcomes co

        JOIN courses c
            ON c.id = co.course_id

        LEFT JOIN assessment_criteria ac
            ON ac.outcome_id = co.id

        LEFT JOIN evaluation_details ed
            ON ed.criteria_id = ac.id

        LEFT JOIN evaluations e
            ON e.id = ed.evaluation_id
            AND e.score IS NOT NULL

        LEFT JOIN submissions s
            ON s.id = e.submission_id
            AND COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%'

        LEFT JOIN questions q
            ON q.id = s.question_id
            AND q.course_id = co.course_id

        WHERE 1 = 1
            $criteriaScopeSql

        GROUP BY
            co.id,
            co.outcome_code,
            co.outcome_name

        ORDER BY
            c.course_name,
            co.outcome_code
    ");

    $stmt->execute($criteriaScopeParams);
    $outcomeStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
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

    <style>
        body {
            background-color: #f3f6f9;
            font-family: 'Segoe UI', sans-serif;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            display: flex;
            width: 100%;
            min-height: calc(100vh - 64px);
        }

        .main-content {
            width: 100%;
            padding: 35px;
            overflow-x: auto;
        }

        .stat-card {
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
        }

        .section-title {
            font-weight: 700;
            color: #253858;
        }

        .chart-container {
            position: relative;
            height: 350px;
        }

        .table thead th {
            background: #f1f5f9;
            white-space: nowrap;
        }

        .table td {
            vertical-align: middle;
        }

        .section-note {
            font-size: 13px;
            color: #64748b;
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div class="main-content">

        <div class="card stat-card mb-4">
            <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3 p-4">

                <h4 class="m-0 fw-bold text-primary">
                    <i class="fas fa-chart-pie me-2"></i>
                    Thống kê Năng lực
                </h4>

                <form method="GET" class="d-flex flex-wrap align-items-center gap-2">

                    <label class="fw-bold text-nowrap mb-0">
                        Học phần:
                    </label>

                    <select
                        name="course_id"
                        class="form-select border-primary"
                        onchange="this.form.submit()"
                        style="min-width: 260px;"
                    >
                        <option value="0">Tất cả học phần</option>

                        <?php foreach ($availableCourses as $course): ?>
                            <option
                                value="<?= (int)$course['id'] ?>"
                                <?= $selectedCourseId === (int)$course['id'] ? 'selected' : '' ?>
                            >
                                <?= e($course['course_name']) ?>
                                (<?= e($course['course_code']) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>

                </form>

            </div>
        </div>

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

<script>
function createCompetencyChart(elementId, labels, values, colors) {

    const canvas = document.getElementById(elementId);

    if (!canvas) {
        return;
    }

    if (typeof Chart === 'undefined') {

        canvas.parentElement.innerHTML = `
            <div class="alert alert-warning">
                Không thể tải thư viện Chart.js.
                Vui lòng kiểm tra kết nối Internet hoặc CDN.
            </div>
        `;

        return;
    }

    if (!values || values.length === 0) {
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',

        data: {
            labels: labels,

            datasets: [{
                data: values,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 8
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'right',

                    labels: {
                        font: {
                            size: 13,
                            family: 'Segoe UI'
                        },

                        padding: 18
                    }
                },

                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw + ' bài';
                        }
                    }
                }
            },

            cutout: '60%'
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {

    createCompetencyChart(
        'officialChart',
        <?= json_encode($officialLabels, JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode($officialData) ?>,
        <?= json_encode($officialColors) ?>
    );

    createCompetencyChart(
        'analysisChart',
        <?= json_encode($analysisLabels, JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode($analysisData) ?>,
        <?= json_encode($analysisColors) ?>
    );

});
</script>

</body>
</html>
