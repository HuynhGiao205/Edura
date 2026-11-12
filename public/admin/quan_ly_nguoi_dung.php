<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (Auth::user()['role'] !== 'admin') {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';
$error = '';

// Xử lý Thêm người dùng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $fullname = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? 'student';

    if (empty($username) || empty($password) || empty($fullname)) {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } else {
        try {
            $stmt = getDB()->prepare("INSERT INTO users (username, password_hash, role, full_name) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $fullname]);
            $message = 'Đã thêm tài khoản thành công!';
        } catch (PDOException $e) {
            $error = 'Tên đăng nhập đã tồn tại hoặc có lỗi xảy ra.';
        }
    }
}

// Xử lý Khóa / Mở khóa
if (isset($_GET['toggle_id'])) {
    $toggleId = (int)$_GET['toggle_id'];
    if ($toggleId !== Auth::user()['id']) {
        $stmt = getDB()->prepare("UPDATE users SET status = IF(status='active', 'locked', 'active') WHERE id = ?");
        $stmt->execute([$toggleId]);
        header('Location: quan_ly_nguoi_dung.php');
        exit;
    } else {
        $error = 'Bạn không thể tự khóa tài khoản của chính mình!';
    }
}

<<<<<<< HEAD
// Xử lý Bật/Tắt Bảo trì
if (isset($_GET['toggle_maintenance'])) {
    $current = Auth::isMaintenance() ? '1' : '0';
    $new = ($current === '1') ? '0' : '1';
    getDB()->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'maintenance_mode'")->execute([$new]);
    header('Location: quan_ly_nguoi_dung.php');
    exit;
}

$maintenance = Auth::isMaintenance() ? '1' : '0';
=======
// Lấy danh sách người dùng
>>>>>>> origin/main
$users = getDB()->query("SELECT * FROM users ORDER BY role ASC, id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Người dùng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
<<<<<<< HEAD
        <!-- KHUNG TRẠNG THÁI HỆ THỐNG -->
        <div class="alert <?= $maintenance === '1' ? 'alert-danger' : 'alert-success' ?> d-flex justify-content-between align-items-center shadow-sm">
            <div>
                <h5 class="mb-0 fw-bold">
                    Trạng thái hệ thống: 
                    <?= $maintenance === '1' ? '🔴 ĐANG BẢO TRÌ' : '🟢 HOẠT ĐỘNG BÌNH THƯỜNG' ?>
                </h5>
                <small><?= $maintenance === '1' ? 'Học viên và Giáo viên hiện không thể truy cập hệ thống.' : 'Mọi người có thể sử dụng hệ thống bình thường.' ?></small>
            </div>
            <a href="?toggle_maintenance=1" class="btn <?= $maintenance === '1' ? 'btn-success' : 'btn-danger' ?> fw-bold" onclick="return confirm('Bạn có chắc muốn thay đổi trạng thái hệ thống?');">
                <?= $maintenance === '1' ? 'Tắt Bảo trì (Mở lại)' : 'Bật Bảo trì (Đóng hệ thống)' ?>
            </a>
        </div>

=======
>>>>>>> origin/main
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="m-0">Quản lý Người dùng</h3>
                    <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        + Thêm tài khoản
                    </button>
                </div>

                <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Tên đăng nhập</th>
                            <th>Họ và Tên</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= $u['id'] ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($u['username']) ?></td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-danger">Admin</span>
                                    <?php elseif ($u['role'] === 'teacher'): ?>
                                        <span class="badge bg-primary">Giáo viên</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Học viên</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (($u['status'] ?? 'active') === 'active'): ?>
                                        <span class="badge bg-info text-dark">Hoạt động</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Đã khóa</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['id'] !== Auth::user()['id']): ?>
                                        <?php $isLocked = ($u['status'] ?? 'active') === 'locked'; ?>
                                        <a href="?toggle_id=<?= $u['id'] ?>" 
                                           class="btn btn-sm <?= $isLocked ? 'btn-outline-success' : 'btn-outline-danger' ?>"
                                           onclick="return confirm('Bạn có chắc muốn <?= $isLocked ? 'MỞ KHÓA' : 'KHÓA' ?> tài khoản này?');">
                                           <?= $isLocked ? 'Mở khóa' : 'Khóa' ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">(Bạn)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Thêm User -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header">
                        <h5 class="modal-title">Thêm tài khoản mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Tên đăng nhập</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Họ và Tên</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Vai trò</label>
                            <select name="role" class="form-select">
                                <option value="student">Học viên</option>
                                <option value="teacher">Giáo viên</option>
                                <option value="admin">Admin</option>
                            </select>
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
</body>
</html>