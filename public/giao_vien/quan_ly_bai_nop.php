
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
            background-color: #f4f7f6;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-title {
            font-weight: 800;
            color: #1e293b;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-custom {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.03);
            margin-bottom: 0;
        }

        .table-custom thead {
            background-color: #f8fafc;
        }

        .table-custom th {
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            padding: 15px 20px;
            border-bottom: 2px solid #e2e8f0;
        }

        .table-custom td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-custom tbody tr {
            transition: all 0.2s ease;
        }

        .table-custom tbody tr:hover {
            background-color: #f8fafc;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-graded {
            background-color: #dcfce7;
            color: #166534;
        }

        .status-danger {
            background-color: #fee2e2;
            color: #dc2626;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #d97706;
        }

        .btn-ai {
            background: linear-gradient(135deg, #f59e0b, #f97316);
            color: white;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            box-shadow: 0 4px 15px rgba(249, 115, 22, 0.3);
            transition: all 0.3s;
        }

        .btn-ai:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(249, 115, 22, 0.4);
            color: white;
        }

        .btn-ai:disabled {
            background: #cbd5e1;
            box-shadow: none;
            transform: none;
            color: #64748b;
        }

        .btn-view {
            border: 1px solid #cbd5e1;
            color: #475569;
            font-weight: 600;
            border-radius: 8px;
            padding: 6px 15px;
            transition: 0.2s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view:hover {
            background: #f1f5f9;
            color: #1e293b;
            border-color: #94a3b8;
        }

        .btn-regrade {
            font-weight: 700;
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div class="main-content">

        <!-- TIÊU ĐỀ -->
        <div class="page-header">

            <h3 class="page-title">
                <i class="fas fa-clipboard-check text-primary"></i>
                Danh sách bài nộp
            </h3>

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

            <div class="alert alert-success fw-bold rounded-3 border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <!-- CHƯA CẤU HÌNH CHUYÊN MÔN -->
        <?php if (empty($topics)): ?>

            <div class="alert alert-danger fw-bold rounded-3 border-0 shadow-sm">

                <i class="fas fa-exclamation-triangle me-2"></i>

                Tài khoản của bạn chưa được cấu hình Bộ môn / Chuyên môn.
                Vui lòng liên hệ Admin.

            </div>

        <?php endif; ?>


        <!-- ==========================================
             4. CÔNG BỐ KẾT QUẢ THEO BÀI KIỂM TRA
        ========================================== -->

        <div class="card shadow-sm border-0 rounded-4 mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">

                    <i class="fas fa-bullhorn text-success me-2"></i>

                    Công bố kết quả theo bài kiểm tra

                </h5>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>Mã bài kiểm tra</th>
                                <th>Chủ đề</th>
                                <th>Tổng bài hợp lệ</th>
                                <th>Đã chấm</th>
                                <th>Chưa công bố</th>
                                <th>Hành động</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (empty($questions)): ?>

                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Chưa có bài kiểm tra nào.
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

                                    <td class="fw-bold">
                                        #<?= (int)$q['question_id'] ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($q['topic']) ?>
                                    </td>

                                    <td>
                                        <?= $totalValid ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            <?= $totalGraded ?>/<?= $totalValid ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge bg-warning text-dark">
                                            <?= $totalUnpublished ?>
                                        </span>
                                    </td>

                                    <td>

                                        <?php if ($canPublish): ?>

                                            <button
                                                type="button"
                                                class="btn btn-success btn-sm fw-bold"
                                                onclick="congBoHangLoat(
                                                    <?= (int)$q['question_id'] ?>,
                                                    <?= $totalUnpublished ?>
                                                )"
                                            >

                                                <i class="fas fa-bullhorn me-1"></i>

                                                Công bố tất cả

                                            </button>

                                        <?php elseif ($totalValid === 0): ?>

                                            <span class="text-muted small">
                                                Chưa có bài hợp lệ
                                            </span>

                                        <?php elseif ($totalGraded < $totalValid): ?>

                                            <span class="text-danger small">
                                                Còn <?= $totalValid - $totalGraded ?> bài chưa chấm
                                            </span>

                                        <?php else: ?>

                                            <span class="text-success small">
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

        <div class="table-responsive">

            <table class="table table-custom">

                <thead>

                    <tr>
                        <th style="width: 10%;">Mã bài</th>
                        <th style="width: 20%;">Học viên</th>
                        <th style="width: 20%;">Chủ đề</th>
                        <th style="width: 12%;">Điểm AI</th>
                        <th style="width: 38%;">Hành động</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (empty($submissions)): ?>

                    <tr>

                        <td colspan="5" class="text-center py-5 text-muted">

                            <i class="fas fa-inbox fa-3x mb-3 text-secondary opacity-50"></i>

                            <h5 class="fw-bold">
                                Chưa có bài nộp nào
                            </h5>

                            <p class="mb-0">
                                Chưa có học viên nào nộp bài thuộc chuyên môn của bạn.
                            </p>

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
                                <span class="fw-bold text-secondary">
                                    #<?= (int)$s['id'] ?>
                                </span>
                            </td>


                            <!-- HỌC VIÊN -->
                            <td>

                                <div class="d-flex align-items-center gap-2">

                                    <div
                                        class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center"
                                        style="width:35px;height:35px;font-weight:bold;"
                                    >
                                        <?= htmlspecialchars(
                                            mb_substr($s['student_name'] ?? 'H', 0, 1)
                                        ) ?>
                                    </div>

                                    <span class="fw-bold text-dark">
                                        <?= htmlspecialchars($s['student_name'] ?? 'N/A') ?>
                                    </span>

                                </div>

                            </td>


                            <!-- CHỦ ĐỀ -->
                            <td>

                                <span
                                    class="badge bg-light text-dark border px-2 py-1"
                                    style="font-size:0.85rem;"
                                >
                                    <?= htmlspecialchars($s['topic'] ?? 'N/A') ?>
                                </span>

                            </td>


                            <!-- ĐIỂM -->
                            <td>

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

                                <a
                                    href="../hoc_vien/ket_qua.php?id=<?= (int)$s['id'] ?>"
                                    class="btn btn-view"
                                >

                                    <i class="fas fa-eye me-1"></i>

                                    Xem chi tiết

                                </a>


                                <?php if ($isPublished): ?>

                                    <span class="badge bg-success ms-1">
                                        <i class="fas fa-check-circle me-1"></i>
                                        Đã công bố
                                    </span>

                                <?php elseif ($isManualEdited): ?>

                                    <span class="badge bg-secondary ms-1">
                                        <i class="fas fa-user-edit me-1"></i>
                                        Đã chỉnh sửa
                                    </span>

                                <?php else: ?>

                                    <button
                                        type="button"
                                        class="btn btn-warning btn-sm fw-bold ms-1 btn-regrade"
                                        onclick="chamLaiAI(<?= (int)$s['id'] ?>, this)"
                                    >

                                        <i class="fas fa-rotate me-1"></i>

                                        <?= $hasScore ? 'Chấm lại AI' : 'Chấm AI' ?>

                                    </button>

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
