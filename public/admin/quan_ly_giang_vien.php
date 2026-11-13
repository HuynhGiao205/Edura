<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (Auth::user()['role'] !== 'admin') {
    die("Bạn không có quyền truy cập trang này.");
}

// 1. Xử lý Khóa / Mở khóa
if (isset($_GET['toggle_id'])) {
    $toggleId = (int)$_GET['toggle_id'];
    $stmt = getDB()->prepare("UPDATE users SET status = IF(status='active', 'locked', 'active') WHERE id = ? AND role = 'teacher'");
    $stmt->execute([$toggleId]);
    header('Location: quan_ly_giang_vien.php');
    exit;
}

// 2. Xử lý cập nhật chuyên môn
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_dept') {
    $userId = (int)$_POST['user_id'];
    $dept = trim($_POST['department']);
    $stmt = getDB()->prepare("UPDATE users SET department = ? WHERE id = ?");
    $stmt->execute([$dept, $userId]);
    header('Location: quan_ly_giang_vien.php');
    exit;
}

$teachers = getDB()->query("SELECT * FROM users WHERE role = 'teacher' ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Giảng viên - Edura AI</title>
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
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="m-0 fw-bold">Danh sách Giảng viên</h3>
                        <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
                            <i class="fas fa-plus"></i> Thêm Giảng viên
                        </button>
                    </div>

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
                <form method="POST" action="quan_ly_nguoi_dung.php">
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
                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Họ và Tên</label>
                            <input type="text" name="full_name" class="form-control" required>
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