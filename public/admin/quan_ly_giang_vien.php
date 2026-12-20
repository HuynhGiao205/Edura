<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/GiangVien/Service/GiangVienAdminService.php';

Auth::require();

if (Auth::user()['role'] !== 'admin') {
    die("Bạn không có quyền truy cập trang này.");
}

$service = new GiangVienAdminService();
$error = '';

if (isset($_GET['toggle_id'])) {
    $service->doiTrangThai((int) $_GET['toggle_id']);
    header('Location: quan_ly_giang_vien.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $service->themGiangVien(
    (string) ($_POST['username'] ?? ''),
    (string) ($_POST['full_name'] ?? ''),
    (string) ($_POST['department'] ?? '')
);

            header('Location: quan_ly_giang_vien.php?added=1');
            exit;
        }

        if ($action === 'update_dept') {
            $service->capNhatChuyenMon(
                (int) ($_POST['user_id'] ?? 0),
                (string) ($_POST['department'] ?? '')
            );

            header('Location: quan_ly_giang_vien.php');
            exit;
        }
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        $error = 'Không thể lưu tài khoản. Vui lòng kiểm tra lại thông tin.';
    }
}

$teachers = $service->layDanhSach();

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Giảng viên - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/quan_ly_giang_vien.css">
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="m-0 fw-bold">Danh sách Giảng viên</h3>
                        <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                            <i class="fas fa-plus"></i> Thêm Giảng viên
                        </button>
                                        </div>

                    <?php if (isset($_GET['added'])): ?>
                        <div class="alert alert-success">
                            Thêm giảng viên thành công!
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Tên đăng nhập</th>
                                    <th>Họ và Tên</th>
                                    <th>Chuyên môn</th>
                                    <th>Trạng thái</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($teachers as $t): ?>
                                    <tr>
                                        <td>#<?= $t['id'] ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($t['username']) ?></td>
                                        <td><?= htmlspecialchars($t['full_name']) ?></td>
                                        <td>
                                            <?php if (!empty($t['department'])): ?>
                                                <span class="badge bg-info text-dark"><?= htmlspecialchars($t['department']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic">Chưa cập nhật</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (($t['status'] ?? 'active') === 'active'): ?>
                                                <span class="badge bg-success">Hoạt động</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Đã khóa</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editDeptModal<?= $t['id'] ?>" title="Sửa chuyên môn">
                                                <i class="fas fa-edit"></i> Sửa
                                            </button>

                                            <?php $isLocked = ($t['status'] ?? 'active') === 'locked'; ?>
                                            <a href="?toggle_id=<?= $t['id'] ?>" 
                                               class="btn btn-sm <?= $isLocked ? 'btn-outline-success' : 'btn-outline-danger' ?>"
                                               onclick="return confirm('Bạn có chắc muốn <?= $isLocked ? 'MỞ KHÓA' : 'KHÓA' ?> tài khoản này?');">
                                               <?= $isLocked ? 'Mở khóa' : 'Khóa' ?>
                                            </a>
                                        </td>
                                    </tr>

                                    <!-- Modal Sửa Chuyên môn -->
                                    <div class="modal fade" id="editDeptModal<?= $t['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST">
                                                    <input type="hidden" name="action" value="update_dept">
                                                    <input type="hidden" name="user_id" value="<?= $t['id'] ?>">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Cập nhật chuyên môn: <?= htmlspecialchars($t['full_name']) ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Chuyên môn (Các môn dạy)</label>
                                                            <textarea name="department" class="form-control" rows="3" required><?= htmlspecialchars($t['department']) ?></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Thêm Giảng viên -->
    <div class="modal fade" id="addTeacherModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="role" value="teacher">
                    <div class="modal-header">
                        <h5 class="modal-title">Thêm Giảng viên mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Tên đăng nhập</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="alert alert-info">
    <i class="fas fa-info-circle me-1"></i>
    Mật khẩu mặc định: <strong>Teacher@123</strong>.
    Giảng viên phải đổi mật khẩu khi đăng nhập lần đầu.
</div>
                        <div class="mb-3">
                            <label class="form-label">Họ và Tên</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
    <label class="form-label">Chuyên môn</label>
    <textarea name="department" class="form-control" rows="2"></textarea>
</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Lưu tài khoản</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
