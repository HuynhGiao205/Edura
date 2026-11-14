<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$user = Auth::user();
$message = '';
$filter = $_GET['filter'] ?? 'all';

// Lấy chuyên môn của giáo viên
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

// XỬ LÝ CẬP NHẬT LỚP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_class') {
    $studentId = (int)$_POST['student_id'];
    $newClassId = !empty($_POST['new_class_id']) ? (int)$_POST['new_class_id'] : null;
    
    if ($studentId > 0) {
        $stmt = getDB()->prepare("UPDATE users SET class_id = ? WHERE id = ? AND role = 'student'");
        $stmt->execute([$newClassId, $studentId]);
        
        header('Location: quan_ly_hoc_vien.php?filter=' . urlencode($filter) . '&msg=updated');
        exit;
    }
}

// XỬ LÝ MỞ KHÓA / KHÓA
if (isset($_GET['toggle_id'])) {
    $stmt = getDB()->prepare("UPDATE users SET status = IF(status='active', 'locked', 'active') WHERE id = ? AND role = 'student'");
    $stmt->execute([(int)$_GET['toggle_id']]);
    header('Location: quan_ly_hoc_vien.php?filter=' . urlencode($filter));
    exit;
}

// XỬ LÝ KHÓA HÀNG LOẠT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_lock') {
    if (!empty($_POST['selected_ids'])) {
        $ids = $_POST['selected_ids'];
        $inQuery = implode(',', array_fill(0, count($ids), '?'));
        $stmt = getDB()->prepare("UPDATE users SET status = 'locked' WHERE id IN ($inQuery) AND role = 'student'");
        $stmt->execute($ids);
        $message = "Đã khóa thành công " . count($ids) . " học viên.";
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'updated') {
    $message = "Đã cập nhật lớp cho học viên thành công!";
}

// LẤY DANH SÁCH HỌC VIÊN
$whereStatus = ($filter === 'active') ? "AND u.status = 'active'" : (($filter === 'locked') ? "AND u.status = 'locked'" : "");

if ($user['role'] === 'admin' || empty($topics)) {
    $studentsRaw = getDB()->query("
        SELECT u.*, c.course_code, c.class_name, c.topic 
        FROM users u 
        LEFT JOIN classes c ON c.id = u.class_id 
        WHERE u.role = 'student' $whereStatus
        ORDER BY c.course_code ASC, c.class_name ASC, u.full_name ASC
    ")->fetchAll();
    $classesList = getDB()->query("SELECT id, course_code, class_name, topic FROM classes ORDER BY class_name")->fetchAll();
} else {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmt = getDB()->prepare("
        SELECT u.*, c.course_code, c.class_name, c.topic 
        FROM users u 
        JOIN classes c ON c.id = u.class_id 
        WHERE u.role = 'student' AND c.topic IN ($inQuery) $whereStatus
        ORDER BY c.course_code ASC, c.class_name ASC, u.full_name ASC
    ");
    $stmt->execute($topics);
    $studentsRaw = $stmt->fetchAll();

    $stmtClass = getDB()->prepare("SELECT id, course_code, class_name, topic FROM classes WHERE topic IN ($inQuery) ORDER BY class_name");
    $stmtClass->execute($topics);
    $classesList = $stmtClass->fetchAll();
}

// Gom nhóm hiển thị
$groupedStudents = [];
foreach ($studentsRaw as $s) {
    if (!empty($s['course_code'])) {
        $groupName = "Mã HP: {$s['course_code']} - {$s['topic']}";
    } else {
        $groupName = 'Chưa phân lớp';
    }
    $groupedStudents[$groupName][] = $s;
}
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
        .accordion-button:not(.collapsed) { background-color: #e7f1ff; color: #0c63e4; }
        .table td { vertical-align: middle; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <?php if ($message): ?><div class="alert alert-success fw-bold shadow-sm"><?= $message ?></div><?php endif; ?>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title m-0 fw-bold text-primary">Danh sách Học viên</h4>
                        <div class="d-flex gap-2">
                            <form method="GET" class="d-flex align-items-center">
                                <label class="me-2 fw-bold">Lọc:</label>
                                <select name="filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                    <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                    <option value="locked" <?= $filter === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
                                </select>
                            </form>
                            <button type="submit" form="bulkForm" class="btn btn-danger fw-bold btn-sm" onclick="return confirm('Bạn có chắc muốn khóa tất cả học viên đã chọn?');">
                                <i class="fas fa-lock"></i> Khóa mục đã chọn
                            </button>
                        </div>
                    </div>
                    
                    <!-- Form Khóa Hàng Loạt -->
                    <form method="POST" id="bulkForm">
                        <input type="hidden" name="action" value="bulk_lock">
                    </form>

                    <div class="accordion" id="accordionClasses">
                        <?php $index = 0; foreach ($groupedStudents as $groupName => $students): $index++; ?>
                            <div class="accordion-item mb-2 border rounded">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $index ?>">
                                        <i class="fas fa-users me-2 text-primary"></i> <?= htmlspecialchars($groupName) ?> 
                                        <span class="badge bg-primary ms-2 rounded-pill"><?= count($students) ?></span>
                                    </button>
                                </h2>
                                <div id="collapse<?= $index ?>" class="accordion-collapse collapse" data-bs-parent="#accordionClasses">
                                    <div class="accordion-body p-0">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th style="width: 40px;"><input class="form-check-input select-all-group" type="checkbox"></th>
                                                    <th>MSSV</th>
                                                    <th>Họ và Tên</th>
                                                    <th style="width: 250px;">Lớp</th>
                                                    <th>Trạng thái</th>
                                                    <th>Hành động</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($students as $s): ?>
                                                    <tr>
                                                        <td><input form="bulkForm" class="form-check-input student-checkbox" type="checkbox" name="selected_ids[]" value="<?= $s['id'] ?>"></td>
                                                        <td class="fw-bold text-primary"><?= htmlspecialchars($s['mssv'] ?? $s['username']) ?></td>
                                                        <td><?= htmlspecialchars($s['full_name']) ?></td>
                                                        <td>
                                                            <!-- Form Cập nhật lớp -->
                                                            <form method="POST" class="d-flex gap-1">
                                                                <input type="hidden" name="action" value="update_class">
                                                                <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                                                <select name="new_class_id" class="form-select form-select-sm">
                                                                    <option value="">-- Chọn Lớp --</option>
                                                                    <?php foreach ($classesList as $c): ?>
                                                                        <!-- Đã bỏ (course_code) ở đây -->
                                                                        <option value="<?= $c['id'] ?>" <?= $s['class_id'] == $c['id'] ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars($c['class_name'] ?? 'N/A') ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                                <button type="submit" class="btn btn-sm btn-outline-primary fw-bold px-3">Lưu</button>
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
                                                            <a href="?toggle_id=<?= $s['id'] ?>&filter=<?= $filter ?>" class="btn btn-sm <?= $isLocked ? 'btn-outline-success' : 'btn-outline-danger' ?>" onclick="return confirm('Khóa/Mở khóa tài khoản này?');">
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
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.querySelectorAll('.select-all-group').forEach(function(masterCheckbox) {
            masterCheckbox.addEventListener('change', function() {
                const container = this.closest('table');
                const checkboxes = container.querySelectorAll('.student-checkbox');
                checkboxes.forEach(cb => cb.checked = this.checked);
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>