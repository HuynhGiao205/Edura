<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (Auth::user()['role'] !== 'admin') {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';

// 1. Xử lý Cập nhật Lớp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_class') {
    $studentId = (int)$_POST['student_id'];
    $newClassId = !empty($_POST['new_class_id']) ? (int)$_POST['new_class_id'] : null;
    $stmt = getDB()->prepare("UPDATE users SET class_id = ? WHERE id = ? AND role = 'student'");
    $stmt->execute([$newClassId, $studentId]);
    header('Location: quan_ly_hoc_vien_admin.php?filter=' . ($_GET['filter'] ?? 'all'));
    exit;
}

// 2. Xử lý KHÓA HÀNG LOẠT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_lock') {
    if (!empty($_POST['selected_ids'])) {
        $ids = $_POST['selected_ids'];
        $inQuery = implode(',', array_fill(0, count($ids), '?'));
        $stmt = getDB()->prepare("UPDATE users SET status = 'locked' WHERE id IN ($inQuery) AND role = 'student'");
        $stmt->execute($ids);
        $message = "Đã khóa thành công " . count($ids) . " học viên.";
    }
}

// 3. Xử lý KHÓA ĐƠN LẺ / MỞ KHÓA
if (isset($_GET['toggle_id'])) {
    $toggleId = (int)$_GET['toggle_id'];
    $stmt = getDB()->prepare("UPDATE users SET status = IF(status='active', 'locked', 'active') WHERE id = ? AND role = 'student'");
    $stmt->execute([$toggleId]);
    header('Location: quan_ly_hoc_vien_admin.php?filter=' . ($_GET['filter'] ?? 'all'));
    exit;
}

// Lấy danh sách Lớp để hiển thị Dropdown
$classesList = getDB()->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();

// Lọc theo trạng thái
$filter = $_GET['filter'] ?? 'all';
$whereStatus = '';
if ($filter === 'active') $whereStatus = "AND u.status = 'active'";
if ($filter === 'locked') $whereStatus = "AND u.status = 'locked'";

$students = getDB()->query("
    SELECT u.*, c.class_name 
    FROM users u 
    LEFT JOIN classes c ON c.id = u.class_id 
    WHERE u.role = 'student' $whereStatus
    ORDER BY u.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Học viên - Edura AI</title>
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
            <?php if ($message): ?><div class="alert alert-warning fw-bold"><?= htmlspecialchars($message) ?></div><?php endif; ?>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="m-0 fw-bold">Danh sách Học viên</h3>
                        <div class="d-flex gap-2">
                            <form method="GET" class="d-flex align-items-center">
                                <label class="me-2 fw-bold">Lọc:</label>
                                <select name="filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                    <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                    <option value="locked" <?= $filter === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
                                </select>
                            </form>
                            <button type="submit" form="bulkForm" class="btn btn-danger fw-bold" onclick="return confirm('Bạn có chắc muốn khóa tất cả học viên đã chọn?');">
                                <i class="fas fa-lock"></i> Khóa mục đã chọn
                            </button>
                        </div>
                    </div>

                    <form method="POST" id="bulkForm">
                        <input type="hidden" name="action" value="bulk_lock">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 40px;">
                                            <input class="form-check-input" type="checkbox" id="selectAll">
                                        </th>
                                        <th>MSSV</th>
                                        <th>Họ và Tên</th>
                                        <th>Lớp (Có thể đổi)</th>
                                        <th>Trạng thái</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $s): ?>
                                        <tr>
                                            <td>
                                                <input class="form-check-input student-checkbox" type="checkbox" name="selected_ids[]" value="<?= $s['id'] ?>">
                                            </td>
                                            <td class="fw-bold text-primary"><?= htmlspecialchars($s['mssv'] ?? $s['username']) ?></td>
                                            <td><?= htmlspecialchars($s['full_name']) ?></td>
                                            <td>
                                                <!-- Hiển thị Lớp + Dropdown đổi lớp -->
                                                <div class="mb-1">
                                                    <?php if (!empty($s['class_name'])): ?>
                                                        <span class="badge bg-primary"><?= htmlspecialchars($s['class_name']) ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Chưa phân lớp</span>
                                                    <?php endif; ?>
                                                </div>
                                                <form method="POST" class="d-flex gap-1" style="max-width: 200px;">
                                                    <input type="hidden" name="action" value="update_class">
                                                    <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                                    <select name="new_class_id" class="form-select form-select-sm">
                                                        <option value="">-- Chọn lớp --</option>
                                                        <?php foreach ($classesList as $c): ?>
                                                            <option value="<?= $c['id'] ?>" <?= $s['class_id'] == $c['id'] ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($c['class_name']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Lưu lớp">Lưu</button>
                                                </form>
                                            </td>
                                            <td>
                                                <?php if (($s['status'] ?? 'active') === 'active'): ?>
                                                    <span class="badge bg-success">Hoạt động</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Đã khóa</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php $isLocked = ($s['status'] ?? 'active') === 'locked'; ?>
                                                <a href="?toggle_id=<?= $s['id'] ?>&filter=<?= $filter ?>" 
                                                   class="btn btn-sm <?= $isLocked ? 'btn-outline-success' : 'btn-outline-danger' ?>"
                                                   onclick="return confirm('Bạn có chắc muốn <?= $isLocked ? 'MỞ KHÓA' : 'KHÓA' ?> tài khoản này?');">
                                                   <?= $isLocked ? 'Mở khóa' : 'Khóa' ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.getElementById('selectAll')?.addEventListener('change', function() {
            document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = this.checked);
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>