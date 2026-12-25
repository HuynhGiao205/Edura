
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/SinhVien/Service/SinhVienAdminService.php';

Auth::require();

$user = Auth::user();

if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$service = new SinhVienAdminService();
$message = '';
$filter = $_GET['filter'] ?? 'all';

// Cập nhật lớp sinh viên
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'update_class'
) {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $newClassId = !empty($_POST['new_class_id'])
        ? (int)$_POST['new_class_id']
        : null;

    $service->capNhatLop($studentId, $newClassId);

    header('Location: quan_ly_sinh_vien_admin.php?filter=' . urlencode($filter) . '&msg=updated');
    exit;
}

// Khóa nhiều sinh viên
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'bulk_lock'
) {
    $count = $service->khoaNhieu($_POST['selected_ids'] ?? []);

    if ($count > 0) {
        $message = "Đã khóa thành công {$count} sinh viên.";
    } else {
        $message = "Vui lòng chọn ít nhất một sinh viên.";
    }
}

// Khóa / mở khóa từng sinh viên
if (isset($_GET['toggle_id'])) {
    $service->doiTrangThai((int)$_GET['toggle_id']);

    header('Location: quan_ly_sinh_vien_admin.php?filter=' . urlencode($filter));
    exit;
}

// Lấy danh sách dữ liệu
$data = $service->layDanhSach((string)$filter);

$filter = $data['filter'];
$classesList = $data['classes'];
$students = $data['students'];

if (($_GET['msg'] ?? '') === 'updated') {
    $message = 'Cập nhật lớp sinh viên thành công.';
}

function e($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

$totalStudents = count($students);
$activeStudents = 0;
$lockedStudents = 0;

foreach ($students as $student) {
    if (($student['status'] ?? 'active') === 'active') {
        $activeStudents++;
    } else {
        $lockedStudents++;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý sinh viên - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/quan_ly_sinh_vien_admin.css?v=2">
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="main-content student-admin-page">

        <div class="student-admin-heading">
            <div>
                <div class="student-admin-eyebrow">
                    <i class="fas fa-graduation-cap"></i>
                    QUẢN TRỊ HỆ THỐNG
                </div>

                <h2>Quản lý sinh viên</h2>

                <p>Quản lý thông tin, lớp học và trạng thái tài khoản sinh viên.</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-info student-admin-alert">
                <i class="fas fa-info-circle me-2"></i>
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <!-- THỐNG KÊ -->
        <div class="student-admin-stats">

            <div class="student-admin-stat">
                <div class="student-admin-stat-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <div>
                    <span>Tổng sinh viên</span>
                    <strong><?= $totalStudents ?></strong>
                </div>
            </div>

            <div class="student-admin-stat">
                <div class="student-admin-stat-icon green">
                    <i class="fas fa-user-check"></i>
                </div>
                <div>
                    <span>Đang hoạt động</span>
                    <strong><?= $activeStudents ?></strong>
                </div>
            </div>

            <div class="student-admin-stat">
                <div class="student-admin-stat-icon orange">
                    <i class="fas fa-user-lock"></i>
                </div>
                <div>
                    <span>Đã khóa</span>
                    <strong><?= $lockedStudents ?></strong>
                </div>
            </div>

        </div>

        <!-- DANH SÁCH SINH VIÊN -->
        <section class="student-admin-card">

            <div class="student-admin-card-header">

                <div>
                    <h4>
                        <i class="fas fa-list-ul"></i>
                        Danh sách sinh viên
                    </h4>

                    <p>Thông tin và trạng thái tài khoản sinh viên trong hệ thống.</p>
                </div>

                <form method="GET" class="student-admin-filter">
                    <label for="filter">Trạng thái:</label>

                    <select
                        name="filter"
                        id="filter"
                        class="form-select"
                        onchange="this.form.submit()"
                    >
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>
                            Tất cả sinh viên
                        </option>

                        <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>
                            Đang hoạt động
                        </option>

                        <option value="locked" <?= $filter === 'locked' ? 'selected' : '' ?>>
                            Đã khóa
                        </option>
                    </select>
                </form>

            </div>

            <form method="POST" id="bulkForm">

                <input type="hidden" name="action" value="bulk_lock">

                <div class="student-admin-toolbar">

                    <div class="student-admin-search">
                        <i class="fas fa-search"></i>

                        <input
                            type="text"
                            id="studentSearch"
                            placeholder="Tìm theo MSSV hoặc họ tên..."
                        >
                    </div>

                    <button
                        type="submit"
                        class="student-admin-bulk-btn"
                        onclick="return confirm('Bạn có chắc muốn khóa tất cả sinh viên đã chọn?');"
                    >
                        <i class="fas fa-lock"></i>
                        Khóa mục đã chọn
                    </button>

                </div>

                <div class="table-responsive student-admin-table-wrap">

                    <table class="table student-admin-table align-middle">

                        <thead>
                            <tr>
                                <th class="text-center">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="selectAll"
                                    >
                                </th>

                                <th>MSSV</th>
                                <th>Họ và tên</th>
                                <th>Lớp học</th>
                                <th>Trạng thái</th>
                                <th class="text-center">Hành động</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($students)): ?>

                            <tr>
                                <td colspan="6">
                                    <div class="student-admin-empty">
                                        <i class="fas fa-user-graduate"></i>
                                        <h5>Chưa có sinh viên</h5>
                                        <p>Không tìm thấy sinh viên phù hợp với bộ lọc hiện tại.</p>
                                    </div>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($students as $s): ?>

                                <?php
                                $studentId = (int)$s['id'];
                                $isLocked = ($s['status'] ?? 'active') === 'locked';
                                $studentCode = $s['mssv'] ?? $s['username'] ?? '';
                                ?>

                                <tr
                                    class="student-admin-row"
                                    data-search="<?= e(mb_strtolower(
                                        $studentCode . ' ' . ($s['full_name'] ?? ''),
                                        'UTF-8'
                                    )) ?>"
                                >

                                    <td class="text-center">
                                        <input
                                            class="form-check-input student-checkbox"
                                            type="checkbox"
                                            name="selected_ids[]"
                                            value="<?= $studentId ?>"
                                        >
                                    </td>

                                    <td>
                                        <span class="student-admin-code">
                                            <?= e($studentCode) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="student-admin-name">
                                            <div class="student-admin-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>

                                            <strong><?= e($s['full_name']) ?></strong>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="student-admin-class">

                                            <?php if (!empty($s['class_name'])): ?>

                                                <span class="student-admin-class-badge">
                                                    <?= e($s['class_name']) ?>
                                                </span>

                                            <?php else: ?>

                                                <span class="student-admin-no-class">
                                                    Chưa phân lớp
                                                </span>

                                            <?php endif; ?>

                                            <div class="student-admin-class-form">

                                                <select
                                                    class="form-select form-select-sm"
                                                    name="new_class_id"
                                                    id="class-<?= $studentId ?>"
                                                >
                                                    <option value="">-- Chọn lớp --</option>

                                                    <?php foreach ($classesList as $c): ?>

                                                        <option
                                                            value="<?= (int)$c['id'] ?>"
                                                            <?= (int)($s['class_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>
                                                        >
                                                            <?= e($c['class_name']) ?>
                                                        </option>

                                                    <?php endforeach; ?>

                                                </select>

                                                <button
                                                    type="button"
                                                    class="student-admin-save-class"
                                                    onclick="capNhatLopSinhVien(<?= $studentId ?>)"
                                                    title="Lưu lớp"
                                                >
                                                    <i class="fas fa-save"></i>
                                                </button>

                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <?php if (!$isLocked): ?>

                                            <span class="student-admin-status active">
                                                <i class="fas fa-check-circle"></i>
                                                Hoạt động
                                            </span>

                                        <?php else: ?>

                                            <span class="student-admin-status locked">
                                                <i class="fas fa-lock"></i>
                                                Đã khóa
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <td class="text-center">

                                        <a
                                            href="?toggle_id=<?= $studentId ?>&filter=<?= e($filter) ?>"
                                            class="student-admin-toggle <?= $isLocked ? 'unlock' : 'lock' ?>"
                                            onclick="return confirm('Bạn có chắc muốn <?= $isLocked ? 'mở khóa' : 'khóa' ?> tài khoản sinh viên này?');"
                                        >
                                            <i class="fas <?= $isLocked ? 'fa-unlock' : 'fa-lock' ?>"></i>

                                            <?= $isLocked ? 'Mở khóa' : 'Khóa' ?>
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </form>

        </section>

    </main>
</div>

<!-- FORM ĐỔI LỚP RIÊNG, KHÔNG LỒNG FORM -->
<form method="POST" id="updateClassForm" class="d-none">
    <input type="hidden" name="action" value="update_class">
    <input type="hidden" name="student_id" id="updateStudentId">
    <input type="hidden" name="new_class_id" id="updateClassId">
</form>

<script src="../assets/js/quan_ly_sinh_vien_admin.js"></script>

<script>
function capNhatLopSinhVien(studentId) {
    const select = document.getElementById('class-' + studentId);

    if (!select) return;

    document.getElementById('updateStudentId').value = studentId;
    document.getElementById('updateClassId').value = select.value;

    document.getElementById('updateClassForm').submit();
}

// Tìm kiếm sinh viên
document.getElementById('studentSearch')?.addEventListener('input', function () {
    const keyword = this.value.trim().toLowerCase();

    document.querySelectorAll('.student-admin-row').forEach(row => {
        const content = row.dataset.search || '';
        row.style.display = content.includes(keyword) ? '' : 'none';
    });
});

// Chọn tất cả
document.getElementById('selectAll')?.addEventListener('change', function () {
    document.querySelectorAll('.student-checkbox').forEach(checkbox => {
        checkbox.checked = this.checked;
    });
});
</script>

<?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>
