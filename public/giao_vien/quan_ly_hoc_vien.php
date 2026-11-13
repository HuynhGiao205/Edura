<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

require_once 'SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$classes = getDB()->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$message = '';
$previewData = []; 
$detectedClass = '';
$filter = $_GET['filter'] ?? 'all';

function getOrCreateClassId($className, $teacherId) {
    if (empty($className)) return null;
    $stmt = getDB()->prepare("SELECT id FROM classes WHERE class_name = ?");
    $stmt->execute([trim($className)]);
    $class = $stmt->fetch();
    if ($class) return $class['id']; 
    else {
        $insert = getDB()->prepare("INSERT INTO classes (class_name, teacher_id) VALUES (?, ?)");
        $insert->execute([trim($className), $teacherId]);
        return getDB()->lastInsertId();
    }
}

function themHocVien($mssv, $fullname, $ngay_sinh, $lop_text, $class_id, $password) {
    if (empty($mssv) || empty($fullname)) return false;
    try {
        $dateObj = DateTime::createFromFormat('Y-m-d H:i:s', $ngay_sinh) ?: DateTime::createFromFormat('d/m/Y', $ngay_sinh) ?: DateTime::createFromFormat('Y-m-d', $ngay_sinh);
        $ngay_sinh_sql = $dateObj ? $dateObj->format('Y-m-d') : null;
        
        $check = getDB()->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$mssv]);
        $existingUser = $check->fetch();

        $class_id_sql = !empty($class_id) ? (int)$class_id : null;

        if ($existingUser) {
            // Nếu đã tồn tại: Cập nhật lại Lớp
            $stmt = getDB()->prepare("UPDATE users SET class_id = ?, lop = ? WHERE id = ?");
            $stmt->execute([$class_id_sql, $lop_text, $existingUser['id']]);
            return true;
        } else {
            // Nếu chưa tồn tại: Thêm mới
            $stmt = getDB()->prepare("INSERT INTO users (username, password_hash, role, full_name, mssv, ngay_sinh, lop, class_id) VALUES (?, ?, 'student', ?, ?, ?, ?, ?)");
            $stmt->execute([$mssv, password_hash($password, PASSWORD_DEFAULT), $fullname, $mssv, $ngay_sinh_sql, $lop_text, $class_id_sql]);
            return true;
        }
    } catch (Exception $e) { return false; }
}

// 1. XỬ LÝ CẬP NHẬT LỚP NHANH
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_class') {
    $studentId = (int)$_POST['student_id'];
    $newClassId = !empty($_POST['new_class_id']) ? (int)$_POST['new_class_id'] : null;
    $stmt = getDB()->prepare("UPDATE users SET class_id = ? WHERE id = ? AND role = 'student'");
    $stmt->execute([$newClassId, $studentId]);
    header('Location: quan_ly_hoc_vien.php?filter=' . ($_GET['filter'] ?? 'all'));
    exit;
}

// 2. XỬ LÝ MỞ KHÓA / KHÓA ĐƠN LẺ
if (isset($_GET['toggle_id'])) {
    $toggleId = (int)$_GET['toggle_id'];
    $stmt = getDB()->prepare("UPDATE users SET status = IF(status='active', 'locked', 'active') WHERE id = ? AND role = 'student'");
    $stmt->execute([$toggleId]);
    header('Location: quan_ly_hoc_vien.php?filter=' . ($_GET['filter'] ?? 'all'));
    exit;
}

// 3. XỬ LÝ KHÓA HÀNG LOẠT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_lock') {
    if (!empty($_POST['selected_ids'])) {
        $ids = $_POST['selected_ids'];
        $inQuery = implode(',', array_fill(0, count($ids), '?'));
        $stmt = getDB()->prepare("UPDATE users SET status = 'locked' WHERE id IN ($inQuery) AND role = 'student'");
        $stmt->execute($ids);
        $message = "Đã khóa thành công " . count($ids) . " học viên.";
    } else {
        $message = "Vui lòng chọn ít nhất một học viên.";
    }
}

// 4. XỬ LÝ XEM TRƯỚC FILE EXCEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_file') {
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        if ($xlsx = SimpleXLSX::parse($_FILES['excel_file']['tmp_name'])) {
            $rows = $xlsx->rows();
            // Tìm tên lớp trong file
            for ($i = 0; $i < count($rows); $i++) {
                foreach ($rows[$i] as $cell) {
                    if (stripos((string)$cell, 'Lớp:') !== false) {
                        $detectedClass = trim(end(explode(':', (string)$cell)));
                        break 2;
                    }
                }
            }
            foreach ($rows as $row) {
                if (isset($row[0]) && mb_strtolower(trim((string)$row[0])) === 'stt') continue;
                if (!isset($row[1]) || !is_numeric(trim((string)$row[1]))) continue;
                $previewData[] = [
                    'mssv' => trim((string)($row[1] ?? '')),
                    'fullname' => trim((string)($row[2] ?? '') . ' ' . (string)($row[3] ?? '')),
                    'ngay_sinh' => trim((string)($row[5] ?? ''))
                ];
            }
        }
    }
}

// 5. XỬ LÝ XEM TRƯỚC VĂN BẢN DÁN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_text') {
    $detectedClass = trim($_POST['detected_class_text'] ?? '');
    $lines = explode("\n", $_POST['student_list'] ?? '');
    foreach ($lines as $line) {
        $line = trim($line); if (empty($line)) continue;
        $parts = preg_split('/[,\t]+/', $line);
        if (count($parts) >= 3) {
            $previewData[] = ['mssv' => trim($parts[1]), 'fullname' => trim($parts[2]), 'ngay_sinh' => trim($parts[3])];
        }
    }
}

// 6. LƯU DỮ LIỆU SAU KHI XEM TRƯỚC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_import') {
    $defaultPassword = $_POST['default_password'] ?? 'Student@123';
    $classId = getOrCreateClassId($_POST['detected_class'] ?? '', Auth::user()['id']);
    $students = json_decode($_POST['students_data'] ?? '[]', true);
    $successCount = 0; $failCount = 0;
    foreach ($students as $s) {
        if (themHocVien($s['mssv'], $s['fullname'], $s['ngay_sinh'], $_POST['detected_class'] ?? '', $classId, $defaultPassword)) $successCount++;
        else $failCount++;
    }
    $message = "Đã xử lý thành công $successCount học viên. Thất bại: $failCount.";
}

// 7. LẤY DỮ LIỆU HIỂN THỊ
$whereStatus = '';
if ($filter === 'active') $whereStatus = "AND u.status = 'active'";
if ($filter === 'locked') $whereStatus = "AND u.status = 'locked'";

$studentsRaw = getDB()->query("
    SELECT u.*, c.class_name 
    FROM users u 
    LEFT JOIN classes c ON c.id = u.class_id 
    WHERE u.role = 'student' $whereStatus
    ORDER BY c.class_name ASC, u.full_name ASC
")->fetchAll();

$groupedStudents = [];
foreach ($studentsRaw as $s) {
    $groupedStudents[!empty($s['class_name']) ? $s['class_name'] : 'Chưa phân lớp'][] = $s;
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
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <?php if ($message): ?><div class="alert alert-info fw-bold"><?= $message ?></div><?php endif; ?>

            <div class="row">
                <!-- FORM IMPORT -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body p-4">
                            <h4 class="card-title mb-3">Import Học viên</h4>
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="preview_file">
                                <div class="mb-2">
                                    <label class="form-label fw-bold">Cách 1: Tải file Excel</label>
                                    <input type="file" name="excel_file" class="form-control form-control-sm" accept=".xlsx, .xls" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold mb-3"><i class="fas fa-eye"></i> Xem Trước File</button>
                            </form>

                            <div class="text-center text-muted fw-bold mb-2">--- HOẶC ---</div>

                            <form method="POST">
                                <input type="hidden" name="action" value="preview_text">
                                <div class="mb-2">
                                    <label class="form-label fw-bold">Cách 2: Dán danh sách</label>
                                    <input type="text" name="detected_class_text" class="form-control form-control-sm mb-2" placeholder="Nhập tên Lớp (VD: CNTT1)">
                                    <textarea name="student_list" class="form-control form-control-sm" rows="4" placeholder="1, 20230001, Nguyễn Văn A, 15/08/2005" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-secondary btn-sm w-100 fw-bold"><i class="fas fa-eye"></i> Xem Trước Văn Bản</button>
                            </form>

                            <?php if (!empty($previewData)): ?>
                                <hr class="my-4">
                                <div class="alert alert-info py-2">
                                    <strong>Lớp:</strong> <?= htmlspecialchars($detectedClass ?: 'Chưa xác định') ?><br>
                                    <strong>Số lượng:</strong> <?= count($previewData) ?> học viên.
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="action" value="save_import">
                                    <input type="hidden" name="detected_class" value="<?= htmlspecialchars($detectedClass) ?>">
                                    <input type="hidden" name="students_data" value="<?= htmlspecialchars(json_encode($previewData)) ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Mật khẩu mặc định</label>
                                        <input type="text" name="default_password" class="form-control" value="Student@123" required>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100 fw-bold"><i class="fas fa-save"></i> Lưu Vào Hệ Thống</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- DANH SÁCH HỌC VIÊN -->
                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <?php if (!empty($previewData)): ?>
                                <h4 class="text-primary fw-bold mb-3">Bảng xem trước dữ liệu</h4>
                                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                    <table class="table table-bordered table-striped">
                                        <thead class="table-dark sticky-top">
                                            <tr><th>MSSV</th><th>Họ và Tên</th><th>Ngày sinh</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($previewData as $p): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($p['mssv']) ?></td>
                                                    <td><?= htmlspecialchars($p['fullname']) ?></td>
                                                    <td><?= htmlspecialchars($p['ngay_sinh']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <h4 class="card-title m-0">Danh sách Học viên</h4>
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
                                
                                <form method="POST" id="bulkForm">
                                    <input type="hidden" name="action" value="bulk_lock">
                                    <div class="accordion" id="accordionClasses">
                                        <?php $index = 0; foreach ($groupedStudents as $className => $students): $index++; ?>
                                            <div class="accordion-item mb-2 border rounded">
                                                <h2 class="accordion-header">
                                                    <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= $index ?>">
                                                        <i class="fas fa-users me-2 text-primary"></i> Lớp: <?= htmlspecialchars($className) ?> 
                                                        <span class="badge bg-primary ms-2 rounded-pill"><?= count($students) ?></span>
                                                    </button>
                                                </h2>
                                                <div id="collapse<?= $index ?>" class="accordion-collapse collapse" data-bs-parent="#accordionClasses">
                                                    <div class="accordion-body p-0">
                                                        <table class="table table-hover align-middle mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th style="width: 40px;">
                                                                        <input class="form-check-input select-all-group" type="checkbox">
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
                                                                            <div class="mb-1">
                                                                                <?php if (!empty($s['class_name'])): ?>
                                                                                    <span class="badge bg-primary"><?= htmlspecialchars($s['class_name']) ?></span>
                                                                                <?php else: ?>
                                                                                    <span class="badge bg-secondary">Chưa phân lớp</span>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                            <!-- Form đổi lớp nhanh -->
                                                                            <form method="POST" class="d-flex gap-1" style="max-width: 200px;">
                                                                                <input type="hidden" name="action" value="update_class">
                                                                                <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                                                                <select name="new_class_id" class="form-select form-select-sm">
                                                                                    <option value="">-- Chọn lớp --</option>
                                                                                    <?php foreach ($classes as $c): ?>
                                                                                        <option value="<?= $c['id'] ?>" <?= $s['class_id'] == $c['id'] ? 'selected' : '' ?>>
                                                                                            <?= htmlspecialchars($c['class_name']) ?>
                                                                                        </option>
                                                                                    <?php endforeach; ?>
                                                                                </select>
                                                                                <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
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
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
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