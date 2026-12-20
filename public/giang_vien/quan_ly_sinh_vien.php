<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/HocVien/Service/HocVienService.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';
$filter = $_GET['filter'] ?? 'all';
$service = new HocVienService();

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

        header('Location: quan_ly_sinh_vien.php?filter=' . urlencode($filter) . '&msg=updated');
        exit;
    }
}

// Khóa hoặc mở khóa sinh viên
if (isset($_GET['toggle_id'])) {
    $service->doiTrangThai((int)$_GET['toggle_id']);

    header('Location: quan_ly_sinh_vien.php?filter=' . urlencode($filter));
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
    }
}

if (($_GET['msg'] ?? '') === 'updated') {
    $message = "Đã cập nhật lớp cho sinh viên thành công!";
}

// Lấy danh sách và nhóm sinh viên
$result = $service->layDanhSach($user, $filter);
$groupedStudents = $result['groupedStudents'];
$classesList = $result['classesList'];
?><!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Sinh viên - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/quan_ly_hoc_vien.css">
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
                        <h4 class="card-title m-0 fw-bold text-primary">Danh sách Sinh viên</h4>
                        <div class="d-flex gap-2">
                            <form method="GET" class="d-flex align-items-center">
                                <label class="me-2 fw-bold">Lọc:</label>
                                <select name="filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tất cả</option>
                                    <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                    <option value="locked" <?= $filter === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
                                </select>
                            </form>
                            <button type="submit" form="bulkForm" class="btn btn-danger fw-bold btn-sm" onclick="return confirm('Bạn có chắc muốn khóa tất cả sinh viên đã chọn?');">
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
    
    <script src="../assets/js/quan_ly_hoc_vien.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
