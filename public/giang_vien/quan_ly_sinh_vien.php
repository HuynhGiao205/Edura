<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/SinhVien/Service/SinhVienService.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';
$filter = $_GET['filter'] ?? 'all';

if (!in_array($filter, ['all', 'active', 'locked'], true)) {
    $filter = 'all';
}

$service = new SinhVienService();

// Cập nhật lớp sinh viên
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'update_class'
) {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $newClassId = !empty($_POST['new_class_id'])
        ? (int)$_POST['new_class_id']
        : null;

    if ($studentId > 0) {
        $service->capNhatLop($studentId, $newClassId);

        header(
            'Location: quan_ly_sinh_vien.php?filter='
            . urlencode($filter)
            . '&msg=updated'
        );
        exit;
    }
}

// Khóa hoặc mở khóa sinh viên
if (isset($_GET['toggle_id'])) {
    $service->doiTrangThai((int)$_GET['toggle_id']);

    header(
        'Location: quan_ly_sinh_vien.php?filter='
        . urlencode($filter)
    );
    exit;
}

// Khóa hàng loạt
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'bulk_lock'
) {
    $count = $service->khoaNhieu($_POST['selected_ids'] ?? []);

    if ($count > 0) {
        $message = "Đã khóa thành công " . $count . " sinh viên.";
    } else {
        $message = "Không có sinh viên nào được khóa.";
    }
}

if (($_GET['msg'] ?? '') === 'updated') {
    $message = "Đã cập nhật lớp cho sinh viên thành công!";
}

// Lấy danh sách và nhóm sinh viên
$result = $service->layDanhSach($user, $filter);

$groupedStudents = $result['groupedStudents'] ?? [];
$classesList = $result['classesList'] ?? [];

// Thống kê
$totalStudents = 0;
$activeStudents = 0;
$lockedStudents = 0;

foreach ($groupedStudents as $students) {
    foreach ($students as $student) {
        $totalStudents++;

        if (($student['status'] ?? 'active') === 'active') {
            $activeStudents++;
        } else {
            $lockedStudents++;
        }
    }
}

$totalGroups = count($groupedStudents);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý sinh viên - Edura AI</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="/Edura/public/assets/css/quan_ly_sinh_vien.css?v=10">
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="main-content student-page">

        <!-- TIÊU ĐỀ -->
        <div class="student-heading">
            <div class="student-heading-info">
                <div class="student-heading-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>

                <div>
                    <div class="student-eyebrow">EDURA AI / QUẢN LÝ ĐÀO TẠO</div>

                    <h1>Quản lý sinh viên</h1>

                    <p>
                        Theo dõi danh sách, trạng thái tài khoản
                        và phân lớp sinh viên.
                    </p>
                </div>
            </div>
        </div>

        <!-- THÔNG BÁO -->
        <?php if ($message): ?>
            <div class="student-alert">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <!-- THỐNG KÊ -->
        <section class="student-stats">

            <div class="student-stat-card">
                <div class="student-stat-icon student-stat-purple">
                    <i class="fas fa-users"></i>
                </div>

                <div class="student-stat-info">
                    <span>Tổng sinh viên</span>
                    <strong><?= number_format($totalStudents) ?></strong>
                </div>
            </div>

            <div class="student-stat-card">
                <div class="student-stat-icon student-stat-green">
                    <i class="fas fa-user-check"></i>
                </div>

                <div class="student-stat-info">
                    <span>Đang hoạt động</span>
                    <strong><?= number_format($activeStudents) ?></strong>
                </div>
            </div>

            <div class="student-stat-card">
                <div class="student-stat-icon student-stat-orange">
                    <i class="fas fa-user-lock"></i>
                </div>

                <div class="student-stat-info">
                    <span>Đã khóa</span>
                    <strong><?= number_format($lockedStudents) ?></strong>
                </div>
            </div>

            <div class="student-stat-card">
                <div class="student-stat-icon student-stat-blue">
                    <i class="fas fa-layer-group"></i>
                </div>

                <div class="student-stat-info">
                    <span>Nhóm sinh viên</span>
                    <strong><?= number_format($totalGroups) ?></strong>
                </div>
            </div>

        </section>

        <!-- DANH SÁCH SINH VIÊN -->
        <section class="student-panel">

            <div class="student-panel-heading">

                <div class="student-panel-title">
                    <div class="student-panel-icon">
                        <i class="fas fa-list-ul"></i>
                    </div>

                    <div>
                        <h2>Danh sách sinh viên</h2>
                        <p>Danh sách được phân nhóm theo lớp học.</p>
                    </div>
                </div>

                <div class="student-toolbar">

                    <!-- LỌC TRẠNG THÁI -->
                    <form
                        method="GET"
                        class="student-filter-form"
                    >
                        <label for="studentFilter">
                            <i class="fas fa-filter"></i>
                            Trạng thái
                        </label>

                        <select
                            name="filter"
                            id="studentFilter"
                            class="student-filter-select"
                            onchange="this.form.submit()"
                        >
                            <option
                                value="all"
                                <?= $filter === 'all' ? 'selected' : '' ?>
                            >
                                Tất cả
                            </option>

                            <option
                                value="active"
                                <?= $filter === 'active' ? 'selected' : '' ?>
                            >
                                Hoạt động
                            </option>

                            <option
                                value="locked"
                                <?= $filter === 'locked' ? 'selected' : '' ?>
                            >
                                Đã khóa
                            </option>
                        </select>
                    </form>

                    <!-- KHÓA HÀNG LOẠT -->
                    <button
                        type="submit"
                        form="bulkForm"
                        class="student-btn student-btn-danger"
                        onclick="return confirm('Bạn có chắc muốn khóa tất cả sinh viên đã chọn?');"
                    >
                        <i class="fas fa-lock"></i>
                        Khóa mục đã chọn
                    </button>

                </div>
            </div>

            <!-- FORM KHÓA HÀNG LOẠT -->
            <form method="POST" id="bulkForm">
                <input
                    type="hidden"
                    name="action"
                    value="bulk_lock"
                >
            </form>

            <!-- TÌM KIẾM -->
            <div class="student-search-area">
                <div class="student-search-box">
                    <i class="fas fa-search"></i>

                    <input
                        type="text"
                        id="studentSearch"
                        placeholder="Tìm theo MSSV, họ tên hoặc lớp..."
                        autocomplete="off"
                    >

                    <button
                        type="button"
                        id="clearStudentSearch"
                        title="Xóa tìm kiếm"
                    >
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <span class="student-search-hint">
                    <i class="fas fa-info-circle"></i>
                    Có thể tìm kiếm trong toàn bộ danh sách.
                </span>
            </div>

            <!-- CÁC NHÓM SINH VIÊN -->
            <div class="student-groups" id="accordionClasses">

                <?php if (empty($groupedStudents)): ?>

                    <div class="student-empty">
                        <div class="student-empty-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>

                        <h3>Chưa có sinh viên</h3>

                        <p>
                            Không tìm thấy sinh viên phù hợp
                            với trạng thái đang chọn.
                        </p>
                    </div>

                <?php else: ?>

                    <?php
                    $index = 0;

                    foreach ($groupedStudents as $groupName => $students):
                        $index++;

                        $collapseId = 'collapseStudent' . $index;
                        $headingId = 'headingStudent' . $index;
                    ?>

                        <div
                            class="student-group"
                            data-student-group
                        >

                            <!-- HEADER NHÓM -->
                            <h3
                                class="student-group-header"
                                id="<?= $headingId ?>"
                            >
                                <button
                                    class="student-group-toggle collapsed"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#<?= $collapseId ?>"
                                    aria-expanded="false"
                                    aria-controls="<?= $collapseId ?>"
                                >
                                    <span class="student-group-left">

                                        <span class="student-group-icon">
                                            <i class="fas fa-users"></i>
                                        </span>

                                        <span class="student-group-name">
                                            <?= htmlspecialchars($groupName) ?>
                                        </span>

                                        <span class="student-group-count">
                                            <?= count($students) ?> sinh viên
                                        </span>

                                    </span>

                                    <i class="fas fa-chevron-down student-group-arrow"></i>
                                </button>
                            </h3>

                            <!-- NỘI DUNG NHÓM -->
                            <div
                                id="<?= $collapseId ?>"
                                class="accordion-collapse collapse"
                                aria-labelledby="<?= $headingId ?>"
                                data-bs-parent="#accordionClasses"
                            >

                                <div class="student-table-wrap">

                                    <table class="student-table">

                                        <thead>
                                            <tr>
                                                <th class="student-checkbox-col">
                                                    <input
                                                        class="form-check-input select-all-group"
                                                        type="checkbox"
                                                        title="Chọn tất cả trong nhóm"
                                                    >
                                                </th>

                                                <th>MSSV</th>

                                                <th>Họ và tên</th>

                                                <th class="student-class-col">
                                                    Lớp
                                                </th>

                                                <th>Trạng thái</th>

                                                <th class="student-action-col">
                                                    Hành động
                                                </th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($students as $s): ?>

                                                <?php
                                                $studentId = (int)$s['id'];
                                                $studentCode = $s['mssv'] ?? $s['username'] ?? '';
                                                $studentName = $s['full_name'] ?? '';
                                                $studentClass = '';

                                                foreach ($classesList as $class) {
                                                    if (
                                                        (int)($s['class_id'] ?? 0)
                                                        === (int)$class['id']
                                                    ) {
                                                        $studentClass = $class['class_name'] ?? '';
                                                        break;
                                                    }
                                                }

                                                $isLocked = ($s['status'] ?? 'active') === 'locked';

                                                $searchValue = mb_strtolower(
                                                    $studentCode . ' '
                                                    . $studentName . ' '
                                                    . $groupName . ' '
                                                    . $studentClass,
                                                    'UTF-8'
                                                );
                                                ?>

                                                <tr
                                                    class="student-row"
                                                    data-student-row
                                                    data-search="<?= htmlspecialchars($searchValue, ENT_QUOTES, 'UTF-8') ?>"
                                                >

                                                    <!-- CHỌN SINH VIÊN -->
                                                    <td>
                                                        <input
                                                            form="bulkForm"
                                                            class="form-check-input student-checkbox"
                                                            type="checkbox"
                                                            name="selected_ids[]"
                                                            value="<?= $studentId ?>"
                                                        >
                                                    </td>

                                                    <!-- MSSV -->
                                                    <td>
                                                        <span class="student-code">
                                                            <?= htmlspecialchars($studentCode) ?>
                                                        </span>
                                                    </td>

                                                    <!-- HỌ TÊN -->
                                                    <td>
                                                        <div class="student-name">
                                                            <span class="student-avatar">
                                                                <i class="fas fa-user"></i>
                                                            </span>

                                                            <span>
                                                                <?= htmlspecialchars($studentName) ?>
                                                            </span>
                                                        </div>
                                                    </td>

                                                    <!-- CẬP NHẬT LỚP -->
                                                    <td>
                                                        <form
                                                            method="POST"
                                                            class="student-class-form"
                                                        >
                                                            <input
                                                                type="hidden"
                                                                name="action"
                                                                value="update_class"
                                                            >

                                                            <input
                                                                type="hidden"
                                                                name="student_id"
                                                                value="<?= $studentId ?>"
                                                            >

                                                            <select
                                                                name="new_class_id"
                                                                class="student-class-select"
                                                            >
                                                                <option value="">
                                                                    -- Chọn lớp --
                                                                </option>

                                                                <?php foreach ($classesList as $c): ?>

                                                                    <option
                                                                        value="<?= (int)$c['id'] ?>"
                                                                        <?= (int)($s['class_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>
                                                                    >
                                                                        <?= htmlspecialchars($c['class_name'] ?? 'N/A') ?>
                                                                    </option>

                                                                <?php endforeach; ?>

                                                            </select>

                                                            <button
                                                                type="submit"
                                                                class="student-save-btn"
                                                                title="Lưu lớp"
                                                            >
                                                                <i class="fas fa-save"></i>
                                                            </button>
                                                        </form>
                                                    </td>

                                                    <!-- TRẠNG THÁI -->
                                                    <td>
                                                        <?php if (!$isLocked): ?>

                                                            <span class="student-status student-status-active">
                                                                <span></span>
                                                                Hoạt động
                                                            </span>

                                                        <?php else: ?>

                                                            <span class="student-status student-status-locked">
                                                                <span></span>
                                                                Đã khóa
                                                            </span>

                                                        <?php endif; ?>
                                                    </td>

                                                    <!-- HÀNH ĐỘNG -->
                                                    <td>
                                                        <a
                                                            href="?toggle_id=<?= $studentId ?>&filter=<?= urlencode($filter) ?>"
                                                            class="student-toggle-btn <?= $isLocked ? 'student-unlock-btn' : 'student-lock-btn' ?>"
                                                            onclick="return confirm('Khóa/Mở khóa tài khoản này?');"
                                                        >
                                                            <i class="fas <?= $isLocked ? 'fa-unlock' : 'fa-lock' ?>"></i>

                                                            <?= $isLocked ? 'Mở khóa' : 'Khóa' ?>
                                                        </a>
                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>
                                    </table>

                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>

                    <div
                        class="student-search-empty"
                        id="studentSearchEmpty"
                        style="display: none;"
                    >
                        <i class="fas fa-search"></i>
                        <strong>Không tìm thấy sinh viên</strong>
                        <span>Thử tìm bằng MSSV hoặc họ tên khác.</span>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </main>
</div>

<script src="../assets/js/quan_ly_sinh_vien.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('studentSearch');
    const clearButton = document.getElementById('clearStudentSearch');
    const searchEmpty = document.getElementById('studentSearchEmpty');

    if (!searchInput) return;

    const groups = document.querySelectorAll('[data-student-group]');

    function normalizeText(value) {
        return (value || '')
            .toLocaleLowerCase('vi')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function filterStudents() {
        const keyword = normalizeText(searchInput.value.trim());

        let totalVisible = 0;

        groups.forEach(function (group) {
            const rows = group.querySelectorAll('[data-student-row]');
            let visibleInGroup = 0;

            rows.forEach(function (row) {
                const searchText = normalizeText(row.dataset.search);

                const matched = searchText.includes(keyword);

                row.style.display = matched ? '' : 'none';

                if (matched) {
                    visibleInGroup++;
                    totalVisible++;
                }
            });

            group.style.display = visibleInGroup > 0 ? '' : 'none';

            if (keyword && visibleInGroup > 0) {
                const collapse = group.querySelector('.accordion-collapse');

                if (collapse) {
                    bootstrap.Collapse
                        .getOrCreateInstance(collapse, { toggle: false })
                        .show();
                }
            }
        });

        if (searchEmpty) {
            searchEmpty.style.display =
                keyword && totalVisible === 0 ? 'flex' : 'none';
        }

        if (clearButton) {
            clearButton.style.visibility =
                searchInput.value ? 'visible' : 'hidden';
        }
    }

    searchInput.addEventListener('input', filterStudents);

    if (clearButton) {
        clearButton.addEventListener('click', function () {
            searchInput.value = '';
            filterStudents();
            searchInput.focus();
        });
    }
});
</script>

<?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>
