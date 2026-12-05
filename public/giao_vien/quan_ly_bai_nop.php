
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();

// CHỈ GIÁO VIÊN ĐƯỢC TRUY CẬP
if (Auth::user()['role'] !== 'teacher') {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>
            <h2 style='color:#dc2626;'>Lỗi 403: Không có quyền truy cập</h2>
            <p>Trang Chấm điểm chỉ dành riêng cho Giảng viên.</p>
            <a href='/Edura/public/trang_chu.php' class='btn btn-primary'>Quay lại Trang chủ</a>
         </div>");
}

$user = Auth::user();
$csrfToken = Auth::csrfToken();
$message = $_GET['msg'] ?? '';


// ==========================================
// 1. LẤY BỘ MÔN CỦA GIẢNG VIÊN
// ==========================================
$stmtUser = getDB()->prepare(
    "SELECT department FROM users WHERE id = ?"
);
$stmtUser->execute([$user['id']]);

$teacherDept = trim((string)$stmtUser->fetchColumn());

$topics = array_filter(
    array_map('trim', preg_split('/[,;]/', $teacherDept))
);


// ==========================================
// 2. THỐNG KÊ KẾT QUẢ THEO BÀI KIỂM TRA
// ==========================================
$questions = [];

if (!empty($topics)) {

    $inQuery = implode(',', array_fill(0, count($topics), '?'));

    $sqlQuestions = "
        SELECT
            q.id AS question_id,
            q.content AS question_content,
            q.topic,

            SUM(
                CASE
                    WHEN s.id IS NOT NULL
                    AND (
                        s.answer_text IS NULL
                        OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
                    )
                    THEN 1 ELSE 0
                END
            ) AS total_valid,

            SUM(
                CASE
                    WHEN e.score IS NOT NULL
                    AND (
                        s.answer_text IS NULL
                        OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
                    )
                    THEN 1 ELSE 0
                END
            ) AS total_graded,

            SUM(
                CASE
                    WHEN e.score IS NOT NULL
                    AND e.is_published = 0
                    AND (
                        s.answer_text IS NULL
                        OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
                    )
                    THEN 1 ELSE 0
                END
            ) AS total_unpublished

        FROM questions q

        LEFT JOIN submissions s
            ON s.question_id = q.id

        LEFT JOIN evaluations e
            ON e.submission_id = s.id

        WHERE q.topic IN ($inQuery)

        GROUP BY q.id, q.content, q.topic

        ORDER BY q.id DESC
    ";

    $stmtQuestions = getDB()->prepare($sqlQuestions);
    $stmtQuestions->execute($topics);

    $questions = $stmtQuestions->fetchAll(PDO::FETCH_ASSOC);
}


// ==========================================
// 3. LẤY DANH SÁCH BÀI NỘP
// ==========================================
$submissions = [];

if (!empty($topics)) {

    $inQuery = implode(',', array_fill(0, count($topics), '?'));

    $sql = "
        SELECT
            s.*,
            q.content AS question_content,
            q.topic,
            u.full_name AS student_name,

            (
                SELECT score
                FROM evaluations
                WHERE submission_id = s.id
                ORDER BY id DESC
                LIMIT 1
            ) AS score,

            (
                SELECT is_manual_edited
                FROM evaluations
                WHERE submission_id = s.id
                ORDER BY id DESC
                LIMIT 1
            ) AS is_manual_edited,

            (
                SELECT is_published
                FROM evaluations
                WHERE submission_id = s.id
                ORDER BY id DESC
                LIMIT 1
            ) AS is_published

        FROM submissions s

        JOIN questions q
            ON q.id = s.question_id

        JOIN users u
            ON u.id = s.user_id

        WHERE q.topic IN ($inQuery)

        ORDER BY s.id DESC
    ";

    $stmt = getDB()->prepare($sql);
    $stmt->execute($topics);

    $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chấm điểm - Edura AI</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f5f7fb;
            color: #334155;
        }

        .main-content {
            padding: 28px;
        }

        /* TIÊU ĐỀ TRANG */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .page-title {
            font-size: 25px;
            font-weight: 800;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .page-description {
            color: #64748b;
            font-size: 13px;
            margin: 6px 0 0 36px;
        }

        /* NÚT CHẤM HÀNG LOẠT */
        .btn-ai {
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            color: white;
            font-weight: 700;
            border: none;
            border-radius: 9px;
            padding: 10px 17px;
            transition: 0.2s;
            white-space: nowrap;
        }

        .btn-ai:hover {
            background: linear-gradient(135deg, #ea580c, #c2410c);
            color: white;
            transform: translateY(-1px);
        }

        .btn-ai:disabled {
            background: #cbd5e1;
            color: #64748b;
            transform: none;
        }

        /* KHỐI NỘI DUNG */
        .content-card {
            background: #fff;
            border: 1px solid #e8edf4;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
            margin-bottom: 22px;
            overflow: hidden;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 19px 22px;
            border-bottom: 1px solid #edf0f5;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #1e293b;
            font-size: 16px;
            font-weight: 750;
            margin: 0;
        }

        .section-title i {
            font-size: 16px;
        }

        .section-subtitle {
            color: #94a3b8;
            font-size: 12px;
            margin: 4px 0 0 27px;
        }

        .section-body {
            padding: 0;
        }

        /* BẢNG */
        .table-responsive {
            width: 100%;
        }

        .table-custom {
            width: 100%;
            margin: 0;
            white-space: nowrap;
        }

        .table-custom thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.35px;
            padding: 13px 17px;
            border-bottom: 1px solid #e9eef5;
            vertical-align: middle;
        }

        .table-custom tbody td {
            padding: 13px 17px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f2f6;
            font-size: 13px;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        .table-custom tbody tr:hover {
            background: #fafcff;
        }

        /* MÃ BÀI */
        .code-label {
            color: #334155;
            font-weight: 750;
            background: #f1f5f9;
            border-radius: 6px;
            padding: 5px 9px;
            display: inline-block;
        }

        /* CHỦ ĐỀ */
        .topic-label {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #dbeafe;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 650;
        }

        /* TRẠNG THÁI */
        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 750;
        }

        .status-graded {
            background: #dcfce7;
            color: #166534;
        }

        .status-danger {
            background: #fee2e2;
            color: #b91c1c;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-published {
            background: #dcfce7;
            color: #166534;
        }

        .status-edited {
            background: #f1f5f9;
            color: #475569;
        }

        /* HỌC VIÊN */
        .student-avatar {
            width: 32px;
            height: 32px;
            min-width: 32px;
            background: #e0e7ff;
            color: #4338ca;
            border-radius: 50%;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            font-weight: 800;
            font-size: 13px;
        }

        .student-name {
            color: #334155;
            font-weight: 650;
        }

        /* ĐIỂM */
        .score-value {
            font-size: 13px;
            font-weight: 800;
        }

        /* NÚT THAO TÁC */
        .action-group {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        .btn-view {
            border: 1px solid #dbe2ea;
            color: #475569;
            background: white;
            font-size: 12px;
            font-weight: 650;
            border-radius: 7px;
            padding: 6px 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: 0.2s;
        }

        .btn-view:hover {
            background: #f1f5f9;
            color: #1e293b;
            border-color: #cbd5e1;
        }

        .btn-regrade {
            border: none;
            background: #fff7ed;
            color: #c2410c;
            font-size: 12px;
            font-weight: 750;
            border-radius: 7px;
            padding: 7px 10px;
            transition: 0.2s;
        }

        .btn-regrade:hover {
            background: #ffedd5;
            color: #9a3412;
        }

        .btn-regrade:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-publish {
            border: none;
            background: #16a34a;
            color: white;
            font-size: 12px;
            font-weight: 700;
            border-radius: 7px;
            padding: 7px 11px;
            transition: 0.2s;
        }

        .btn-publish:hover {
            background: #15803d;
            color: white;
        }

        /* TRẠNG THÁI CÔNG BỐ */
        .publish-note {
            font-size: 12px;
            font-weight: 600;
        }

        .publish-note.success {
            color: #15803d;
        }

        .publish-note.warning {
            color: #b45309;
        }

        .publish-note.danger {
            color: #dc2626;
        }

        /* TRẠNG THÁI TRỐNG */
        .empty-state {
            text-align: center;
            padding: 35px 15px !important;
            color: #94a3b8;
            white-space: normal;
        }

        .empty-state i {
            font-size: 30px;
            margin-bottom: 10px;
            color: #cbd5e1;
        }

        .empty-state strong {
            display: block;
            color: #475569;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .empty-state span {
            font-size: 12px;
        }

        /* THÔNG BÁO */
        .alert {
            border-radius: 9px;
            font-size: 13px;
        }

        /* =========================================
   BỐ CỤC CHÍNH EDURA AI
========================================= */

.wrapper {
    display: flex;
    align-items: stretch;
    width: 100%;
    min-height: calc(100vh - 72px);
    margin: 0;
    padding: 0;
}

.wrapper > .sidebar {
    width: 270px;
    min-width: 270px;
    flex: 0 0 270px;
}

.wrapper > .main-content {
    flex: 1 1 0;
    min-width: 0;
    width: auto;
    padding: 28px;
    margin: 0;
    box-sizing: border-box;
}

/* Không để bảng làm tràn nội dung */
.main-content .table-responsive {
    width: 100%;
    overflow-x: auto;
}

/* Responsive */
@media (max-width: 768px) {
    .wrapper {
        flex-direction: column;
    }

    .wrapper > .sidebar {
        width: 100%;
        min-width: 100%;
        flex: 0 0 auto;
        position: relative;
        top: 0;
        height: auto;
        max-height: 420px;
    }

    .wrapper > .main-content {
        width: 100%;
        padding: 15px;
    }
}
    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div class="main-content">

        <!-- TIÊU ĐỀ TRANG -->
        <div class="page-header">

            <div>
                <h3 class="page-title">
                    <i class="fas fa-clipboard-check text-primary"></i>
                    Danh sách bài nộp
                </h3>

                <p class="page-description">
                    Theo dõi kết quả chấm và quản lý bài nộp của học viên.
                </p>
            </div>

            <button
                id="btn-cham-hang-loat"
                class="btn btn-ai"
                onclick="chamHangLoat()"
                <?= empty($topics) ? 'disabled' : '' ?>
            >
                <i class="fas fa-bolt me-2"></i>
                Chấm tất cả bài chưa có điểm
            </button>

        </div>


        <!-- THÔNG BÁO -->
        <?php if ($message): ?>

            <div class="alert alert-success fw-bold border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <!-- CHƯA CẤU HÌNH CHUYÊN MÔN -->
        <?php if (empty($topics)): ?>

            <div class="alert alert-danger fw-bold border-0 shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Tài khoản của bạn chưa được cấu hình Bộ môn / Chuyên môn.
                Vui lòng liên hệ Admin.
            </div>

        <?php endif; ?>


        <!-- ==========================================
             4. CÔNG BỐ KẾT QUẢ THEO BÀI KIỂM TRA
        ========================================== -->

        <div class="content-card">

            <div class="section-heading">

                <div>
                    <h5 class="section-title">
                        <i class="fas fa-bullhorn text-success"></i>
                        Công bố kết quả theo bài kiểm tra
                    </h5>

                    <p class="section-subtitle">
                        Theo dõi tiến độ chấm và trạng thái công bố kết quả.
                    </p>
                </div>

            </div>

            <div class="section-body">

                <div class="table-responsive">

                    <table class="table table-custom">

                        <thead>
                            <tr>
                                <th>Mã bài kiểm tra</th>
                                <th>Chủ đề</th>
                                <th class="text-center">Tổng bài hợp lệ</th>
                                <th class="text-center">Đã chấm</th>
                                <th class="text-center">Chưa công bố</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($questions)): ?>

                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-clipboard-list d-block"></i>
                                    <strong>Chưa có bài kiểm tra nào</strong>
                                    <span>Hiện chưa có bài kiểm tra thuộc chuyên môn của bạn.</span>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($questions as $q): ?>

                                <?php
                                $totalValid = (int)$q['total_valid'];
                                $totalGraded = (int)$q['total_graded'];
                                $totalUnpublished = (int)$q['total_unpublished'];

                                $canPublish = (
                                    $totalValid > 0 &&
                                    $totalGraded === $totalValid &&
                                    $totalUnpublished > 0
                                );
                                ?>

                                <tr>

                                    <td>
                                        <span class="code-label">
                                            #<?= (int)$q['question_id'] ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="topic-label">
                                            <?= htmlspecialchars($q['topic']) ?>
                                        </span>
                                    </td>

                                    <td class="text-center fw-semibold">
                                        <?= $totalValid ?>
                                    </td>

                                    <td class="text-center">
                                        <span class="status-badge status-graded">
                                            <?= $totalGraded ?>/<?= $totalValid ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <?php if ($totalUnpublished > 0): ?>
                                            <span class="status-badge status-pending">
                                                <?= $totalUnpublished ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>

                                        <?php if ($canPublish): ?>

                                            <button
                                                type="button"
                                                class="btn-publish"
                                                onclick="congBoHangLoat(
                                                    <?= (int)$q['question_id'] ?>,
                                                    <?= $totalUnpublished ?>
                                                )"
                                            >
                                                <i class="fas fa-bullhorn me-1"></i>
                                                Công bố tất cả
                                            </button>

                                        <?php elseif ($totalValid === 0): ?>

                                            <span class="publish-note text-muted">
                                                Chưa có bài hợp lệ
                                            </span>

                                        <?php elseif ($totalGraded < $totalValid): ?>

                                            <span class="publish-note danger">
                                                <i class="fas fa-clock me-1"></i>
                                                Còn <?= $totalValid - $totalGraded ?> bài chưa chấm
                                            </span>

                                        <?php else: ?>

                                            <span class="publish-note success">
                                                <i class="fas fa-check-circle me-1"></i>
                                                Đã công bố hết
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- ==========================================
             5. DANH SÁCH BÀI NỘP
        ========================================== -->

        <div class="content-card">

            <div class="section-heading">

                <div>
                    <h5 class="section-title">
                        <i class="fas fa-file-alt text-primary"></i>
                        Danh sách bài nộp của học viên
                    </h5>

                    <p class="section-subtitle">
                        Xem điểm AI, kiểm tra bài làm và thực hiện chấm điểm.
                    </p>
                </div>

            </div>

            <div class="section-body">

                <div class="table-responsive">

                    <table class="table table-custom">

                        <thead>
                            <tr>
                                <th style="width: 10%;">Mã bài</th>
                                <th style="width: 22%;">Học viên</th>
                                <th style="width: 22%;">Chủ đề</th>
                                <th style="width: 13%;" class="text-center">Điểm AI</th>
                                <th style="width: 33%;">Hành động</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($submissions)): ?>

                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-inbox d-block"></i>
                                    <strong>Chưa có bài nộp nào</strong>
                                    <span>Chưa có học viên nào nộp bài thuộc chuyên môn của bạn.</span>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($submissions as $s): ?>

                                <?php
                                $hasScore = $s['score'] !== null;

                                $isManualEdited = (int)($s['is_manual_edited'] ?? 0) === 1;

                                $isPublished = (int)($s['is_published'] ?? 0) === 1;
                                ?>

                                <tr>

                                    <!-- MÃ BÀI -->
                                    <td>
                                        <span class="code-label">
                                            #<?= (int)$s['id'] ?>
                                        </span>
                                    </td>


                                    <!-- HỌC VIÊN -->
                                    <td>

                                        <div class="d-flex align-items-center gap-2">

                                            <div class="student-avatar">
                                                <?= htmlspecialchars(
                                                    mb_substr($s['student_name'] ?? 'H', 0, 1)
                                                ) ?>
                                            </div>

                                            <span class="student-name">
                                                <?= htmlspecialchars($s['student_name'] ?? 'N/A') ?>
                                            </span>

                                        </div>

                                    </td>


                                    <!-- CHỦ ĐỀ -->
                                    <td>
                                        <span class="topic-label">
                                            <?= htmlspecialchars($s['topic'] ?? 'N/A') ?>
                                        </span>
                                    </td>


                                    <!-- ĐIỂM AI -->
                                    <td class="text-center">

                                        <?php if ($hasScore): ?>

                                            <?php
                                            $scoreVal = (float)$s['score'];

                                            $badgeClass = ($scoreVal >= 5.0)
                                                ? 'status-graded'
                                                : 'status-danger';
                                            ?>

                                            <span class="status-badge <?= $badgeClass ?>">
                                                <?= number_format($scoreVal, 1) ?>/10
                                            </span>

                                        <?php else: ?>

                                            <span class="status-badge status-pending">
                                                <i class="fas fa-clock"></i>
                                                Chưa chấm
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- HÀNH ĐỘNG -->
                                    <td>

                                        <div class="action-group">

                                            <a
                                                href="../hoc_vien/ket_qua.php?id=<?= (int)$s['id'] ?>"
                                                class="btn-view"
                                            >
                                                <i class="fas fa-eye"></i>
                                                Xem chi tiết
                                            </a>


                                            <?php if ($isPublished): ?>

                                                <span class="status-badge status-published">
                                                    <i class="fas fa-check-circle"></i>
                                                    Đã công bố
                                                </span>

                                            <?php elseif ($isManualEdited): ?>

                                                <span class="status-badge status-edited">
                                                    <i class="fas fa-user-edit"></i>
                                                    Đã chỉnh sửa
                                                </span>

                                            <?php else: ?>

                                                <button
                                                    type="button"
                                                    class="btn-regrade"
                                                    onclick="chamLaiAI(<?= (int)$s['id'] ?>, this)"
                                                >
                                                    <i class="fas fa-rotate me-1"></i>
                                                    <?= $hasScore ? 'Chấm lại AI' : 'Chấm AI' ?>
                                                </button>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>


<script>

const csrfToken = <?= json_encode($csrfToken) ?>;


// ==========================================
// 6. CHẤM AI / CHẤM LẠI AI THEO TỪNG BÀI
// ==========================================
async function chamLaiAI(submissionId, button) {

    const confirmed = confirm(
        `Bạn có chắc chắn muốn dùng AI chấm bài nộp #${submissionId} không?\n\n` +
        `Nếu bài đã có điểm, kết quả AI mới sẽ thay thế kết quả AI cũ.`
    );

    if (!confirmed) {
        return;
    }

    const oldContent = button.innerHTML;

    button.disabled = true;

    button.innerHTML = `
        <span class="spinner-border spinner-border-sm me-1"></span>
        AI đang chấm...
    `;

    const formData = new URLSearchParams();

    formData.append('submission_id', submissionId);

    try {

        const response = await fetch('../api/cham_diem_ai.php', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': csrfToken
            },

            body: formData.toString()

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.error || 'Không thể chấm bài bằng AI.'
            );

        }

        const score = Number(result.data.score);

        alert(
            'AI đã chấm bài thành công!\n\n' +
            'Mã bài nộp: #' + submissionId + '\n' +
            'Điểm: ' + score.toFixed(2) + '/10'
        );

        window.location.reload();

    } catch (error) {

        alert('Lỗi chấm AI: ' + error.message);

        button.disabled = false;

        button.innerHTML = oldContent;

    }

}


// ==========================================
// 7. CHẤM TẤT CẢ BÀI CHƯA CÓ ĐIỂM
// ==========================================
async function chamHangLoat() {

    if (!confirm(
        "Hệ thống sẽ dùng AI để chấm tất cả bài nộp chưa có điểm thuộc chuyên môn của bạn. Bạn có chắc chắn muốn tiếp tục?"
    )) {
        return;
    }

    const btn = document.getElementById('btn-cham-hang-loat');

    btn.disabled = true;

    btn.innerHTML = `
        <span class="spinner-border spinner-border-sm me-2"></span>
        AI đang chấm, vui lòng đợi...
    `;

    try {

        const response = await fetch('../api/cham_diem_hang_loat.php', {

            method: 'POST',

            headers: {
                'X-CSRF-Token': csrfToken
            }

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.error || 'Không thể chấm hàng loạt.'
            );

        }

        alert(result.message);

        window.location.href =
            window.location.pathname +
            '?msg=' +
            encodeURIComponent(result.message);

    } catch (error) {

        alert('Lỗi chấm hàng loạt: ' + error.message);

        btn.disabled = false;

        btn.innerHTML = `
            <i class="fas fa-bolt me-2"></i>
            Chấm tất cả bài chưa có điểm
        `;

    }

}


// ==========================================
// 8. CÔNG BỐ KẾT QUẢ HÀNG LOẠT
// ==========================================
async function congBoHangLoat(questionId, totalUnpublished) {

    const confirmed = confirm(
        `Bạn có chắc chắn muốn công bố ${totalUnpublished} kết quả của bài kiểm tra #${questionId} không?`
    );

    if (!confirmed) {
        return;
    }

    const buttons = document.querySelectorAll(
        `button[onclick^="congBoHangLoat(${questionId},"]`
    );

    buttons.forEach(btn => {

        btn.disabled = true;

        btn.innerHTML = `
            <span class="spinner-border spinner-border-sm me-1"></span>
            Đang công bố...
        `;

    });

    const formData = new URLSearchParams();

    formData.append('question_id', questionId);

    try {

        const response = await fetch('../api/cong_bo_ket_qua.php', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-Token': csrfToken
            },

            body: formData.toString()

        });

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.error || 'Không thể công bố kết quả.'
            );

        }

        alert(result.message);

        window.location.reload();

    } catch (error) {

        alert('Lỗi công bố kết quả: ' + error.message);

        buttons.forEach(btn => {

            btn.disabled = false;

            btn.innerHTML = `
                <i class="fas fa-bullhorn me-1"></i>
                Công bố tất cả
            `;

        });

    }

}

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>