
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/GiangVien/Service/GiangVienAdminService.php';

Auth::require();

$user = Auth::user();

if (($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    die('Bạn không có quyền truy cập trang này.');
}

$service = new GiangVienAdminService();
$error = '';

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Khóa / mở khóa tài khoản
if (isset($_GET['toggle_id'])) {
    try {
        $service->doiTrangThai((int)$_GET['toggle_id']);
        header('Location: quan_ly_giang_vien.php');
        exit;
    } catch (Throwable $e) {
        $error = 'Không thể thay đổi trạng thái tài khoản.';
    }
}

// Xử lý thêm giảng viên và cập nhật chuyên môn
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $service->themGiangVien(
                (string)($_POST['username'] ?? ''),
                (string)($_POST['full_name'] ?? ''),
                (string)($_POST['department'] ?? '')
            );

            header('Location: quan_ly_giang_vien.php?added=1');
            exit;
        }

        if ($action === 'update_dept') {
            $service->capNhatChuyenMon(
                (int)($_POST['user_id'] ?? 0),
                (string)($_POST['department'] ?? '')
            );

            header('Location: quan_ly_giang_vien.php?updated=1');
            exit;
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $error = 'Không thể lưu tài khoản. Vui lòng kiểm tra lại thông tin.';
    } catch (Throwable $e) {
        $error = 'Đã xảy ra lỗi. Vui lòng thử lại.';
    }
}

$teachers = $service->layDanhSach();

$totalTeachers = count($teachers);
$activeTeachers = 0;
$lockedTeachers = 0;

foreach ($teachers as $teacher) {
    if (($teacher['status'] ?? 'active') === 'active') {
        $activeTeachers++;
    } else {
        $lockedTeachers++;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Giảng viên - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/quan_ly_giang_vien.css?v=2">
</head>

<body>
<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">
    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="main-content teacher-admin-page">
        <div class="teacher-page-container">

            <div class="page-heading">
                <div>
                    <div class="page-eyebrow">
                        <i class="fas fa-users-gear"></i>
                        QUẢN TRỊ HỆ THỐNG
                    </div>
                    <h1>Quản lý giảng viên</h1>
                    <p>Quản lý tài khoản, chuyên môn và trạng thái hoạt động của giảng viên.</p>
                </div>

                <button type="button"
                        class="btn-add-teacher"
                        data-bs-toggle="modal"
                        data-bs-target="#addTeacherModal">
                    <i class="fas fa-plus"></i>
                    <span>Thêm giảng viên</span>
                </button>
            </div>

            <?php if (isset($_GET['added'])): ?>
                <div class="alert alert-success page-alert">
                    <i class="fas fa-circle-check me-2"></i>
                    Thêm giảng viên thành công!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success page-alert">
                    <i class="fas fa-circle-check me-2"></i>
                    Cập nhật chuyên môn thành công!
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger page-alert">
                    <i class="fas fa-circle-exclamation me-2"></i>
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <!-- Thống kê -->
            <section class="teacher-stats">
                <div class="teacher-stat-card">
                    <div class="stat-icon stat-icon-purple">
                        <i class="fas fa-chalkboard-user"></i>
                    </div>
                    <div class="stat-info">
                        <span>Tổng giảng viên</span>
                        <strong><?= $totalTeachers ?></strong>
                        <small>Toàn hệ thống</small>
                    </div>
                </div>

                <div class="teacher-stat-card">
                    <div class="stat-icon stat-icon-green">
                        <i class="fas fa-user-check"></i>
                    </div>
                    <div class="stat-info">
                        <span>Đang hoạt động</span>
                        <strong><?= $activeTeachers ?></strong>
                        <small>Tài khoản hoạt động</small>
                    </div>
                </div>

                <div class="teacher-stat-card">
                    <div class="stat-icon stat-icon-orange">
                        <i class="fas fa-user-lock"></i>
                    </div>
                    <div class="stat-info">
                        <span>Đã khóa</span>
                        <strong><?= $lockedTeachers ?></strong>
                        <small>Tài khoản bị khóa</small>
                    </div>
                </div>
            </section>

            <!-- Danh sách giảng viên -->
            <section class="teacher-list-card">
                <div class="list-card-header">
                    <div>
                        <h2>Danh sách giảng viên</h2>
                        <p>Thông tin các tài khoản giảng viên trong hệ thống.</p>
                    </div>

                    <div class="teacher-search">
                        <i class="fas fa-search"></i>
                        <input type="text"
                               id="teacherSearch"
                               placeholder="Tìm tên, tài khoản, chuyên môn...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table teacher-table align-middle" id="teacherTable">
                        <thead>
                            <tr>
                                <th class="col-id">ID</th>
                                <th>Tên đăng nhập</th>
                                <th>Họ và tên</th>
                                <th>Chuyên môn</th>
                                <th>Trạng thái</th>
                                <th class="text-center col-action">Hành động</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <strong>Chưa có giảng viên</strong>
                                    <span>Danh sách giảng viên hiện đang trống.</span>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $t): ?>
                                <?php
                                    $teacherId = (int)($t['id'] ?? 0);
                                    $isActive = ($t['status'] ?? 'active') === 'active';
                                    $department = trim((string)($t['department'] ?? ''));
                                ?>
                                <tr class="teacher-row">
                                    <td>
                                        <span class="teacher-id">#<?= $teacherId ?></span>
                                    </td>

                                    <td>
                                        <span class="username-text"><?= e($t['username'] ?? '') ?></span>
                                    </td>

                                    <td>
                                        <div class="teacher-name">
                                            <span class="teacher-avatar">
                                                <i class="fas fa-user-tie"></i>
                                            </span>
                                            <span><?= e($t['full_name'] ?? '') ?></span>
                                        </div>
                                    </td>

                                    <td>
                                        <?php if ($department !== ''): ?>
                                            <span class="department-badge"><?= e($department) ?></span>
                                        <?php else: ?>
                                            <span class="not-updated">Chưa cập nhật</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($isActive): ?>
                                            <span class="status-badge status-active">
                                                <span></span> Hoạt động
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge status-locked">
                                                <span></span> Đã khóa
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <div class="teacher-actions">
                                            <button type="button"
                                                    class="btn-edit-teacher"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editDeptModal<?= $teacherId ?>"
                                                    title="Sửa chuyên môn">
                                                <i class="fas fa-pen"></i>
                                                Sửa
                                            </button>

                                            <a href="?toggle_id=<?= $teacherId ?>"
                                               class="btn-toggle-teacher <?= $isActive ? 'btn-lock' : 'btn-unlock' ?>"
                                               onclick="return confirm('Bạn có chắc muốn <?= $isActive ? 'KHÓA' : 'MỞ KHÓA' ?> tài khoản này?');">
                                                <i class="fas <?= $isActive ? 'fa-lock' : 'fa-lock-open' ?>"></i>
                                                <?= $isActive ? 'Khóa' : 'Mở khóa' ?>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="search-empty d-none" id="teacherSearchEmpty">
                        <i class="fas fa-magnifying-glass"></i>
                        <strong>Không tìm thấy giảng viên</strong>
                        <span>Thử tìm kiếm bằng tên hoặc chuyên môn khác.</span>
                    </div>
                </div>

                <div class="table-footer">
                    <span>
                        Tổng số: <strong><?= $totalTeachers ?></strong> giảng viên
                    </span>
                </div>
            </section>
        </div>
    </main>
</div>

<!-- Modal thêm giảng viên -->
<div class="modal fade teacher-modal" id="addTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Thêm giảng viên mới</h5>
                        <p>Tạo tài khoản giảng viên cho hệ thống Edura.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="form-field">
                        <label for="teacherUsername">Tên đăng nhập</label>
                        <input type="text"
                               id="teacherUsername"
                               name="username"
                               class="form-control"
                               placeholder="Nhập tên đăng nhập"
                               required>
                    </div>

                    <div class="default-password-note">
                        <i class="fas fa-circle-info"></i>
                        <span>
                            Mật khẩu mặc định: <strong>Teacher@123</strong>.
                            Giảng viên cần đổi mật khẩu khi đăng nhập lần đầu.
                        </span>
                    </div>

                    <div class="form-field">
                        <label for="teacherFullName">Họ và tên</label>
                        <input type="text"
                               id="teacherFullName"
                               name="full_name"
                               class="form-control"
                               placeholder="Nhập họ và tên giảng viên"
                               required>
                    </div>

                    <div class="form-field">
                        <label for="teacherDepartment">Chuyên môn</label>
                        <textarea id="teacherDepartment"
                                  name="department"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Nhập chuyên môn hoặc các môn giảng dạy"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">
                        Hủy
                    </button>
                    <button type="submit" class="btn-modal-submit">
                        <i class="fas fa-floppy-disk"></i>
                        Lưu tài khoản
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Các modal sửa chuyên môn: đặt ngoài bảng -->
<?php foreach ($teachers as $t): ?>
    <?php $teacherId = (int)($t['id'] ?? 0); ?>
    <div class="modal fade teacher-modal"
         id="editDeptModal<?= $teacherId ?>"
         tabindex="-1"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="update_dept">
                    <input type="hidden" name="user_id" value="<?= $teacherId ?>">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">Cập nhật chuyên môn</h5>
                            <p><?= e($t['full_name'] ?? '') ?></p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="form-field">
                            <label for="department<?= $teacherId ?>">Chuyên môn (các môn dạy)</label>
                            <textarea name="department"
                                      id="department<?= $teacherId ?>"
                                      class="form-control"
                                      rows="4"
                                      required><?= e($t['department'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">
                            Hủy
                        </button>
                        <button type="submit" class="btn-modal-submit">
                            <i class="fas fa-floppy-disk"></i>
                            Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('teacherSearch');
    const rows = document.querySelectorAll('#teacherTable tbody .teacher-row');
    const emptyMessage = document.getElementById('teacherSearchEmpty');

    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        const keyword = this.value.trim().toLocaleLowerCase('vi');
        let visibleCount = 0;

        rows.forEach(function (row) {
            const content = row.textContent.toLocaleLowerCase('vi');
            const matched = content.includes(keyword);

            row.style.display = matched ? '' : 'none';

            if (matched) visibleCount++;
        });

        if (emptyMessage) {
            emptyMessage.classList.toggle(
                'd-none',
                visibleCount > 0 || rows.length === 0
            );
        }
    });
});
</script>

<?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
