<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

<<<<<<< HEAD
=======
// 1. Nhúng thư viện đọc Excel siêu nhẹ SimpleXLSX
>>>>>>> origin/main
require_once 'SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

<<<<<<< HEAD
$classes = getDB()->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$message = '';
$previewData = []; 
$detectedClass = '';

function getOrCreateClassId($className, $teacherId) {
    if (empty($className)) return null;
    $className = trim($className);
    $stmt = getDB()->prepare("SELECT id FROM classes WHERE class_name = ?");
    $stmt->execute([$className]);
    $class = $stmt->fetch();
    if ($class) return $class['id']; 
    else {
        $insert = getDB()->prepare("INSERT INTO classes (class_name, teacher_id) VALUES (?, ?)");
        $insert->execute([$className, $teacherId]);
        return getDB()->lastInsertId();
    }
}

function themHocVien($mssv, $fullname, $ngay_sinh, $lop_text, $class_id, $password) {
    if (empty($mssv) || empty($fullname)) return false;
    try {
        $dateObj = DateTime::createFromFormat('Y-m-d H:i:s', $ngay_sinh) ?: DateTime::createFromFormat('d/m/Y', $ngay_sinh) ?: DateTime::createFromFormat('Y-m-d', $ngay_sinh);
        $ngay_sinh_sql = $dateObj ? $dateObj->format('Y-m-d') : null;
        
=======
$message = '';

// Hàm xử lý thêm 1 học viên
function themHocVien($mssv, $fullname, $ngay_sinh, $lop, $password) {
    if (empty($mssv) || empty($fullname)) return false;
    try {
>>>>>>> origin/main
        $check = getDB()->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$mssv]);
        if ($check->fetch()) return false;

<<<<<<< HEAD
        $class_id_sql = !empty($class_id) ? (int)$class_id : null;

        $stmt = getDB()->prepare("INSERT INTO users (username, password_hash, role, full_name, mssv, ngay_sinh, lop, class_id) VALUES (?, ?, 'student', ?, ?, ?, ?, ?)");
        $stmt->execute([$mssv, password_hash($password, PASSWORD_DEFAULT), $fullname, $mssv, $ngay_sinh_sql, $lop_text, $class_id_sql]);
        return true;
    } catch (Exception $e) { return false; }
}

// 1. XỬ LÝ XEM TRƯỚC TỪ FILE EXCEL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_file') {
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['excel_file']['tmp_name'];
        if ($xlsx = SimpleXLSX::parse($fileTmpPath)) {
            $rows = $xlsx->rows();
            
            // Tìm tên lớp
            for ($i = 0; $i < min(10, count($rows)); $i++) {
                foreach ($rows[$i] as $cell) {
                    if (stripos($cell, 'Lớp:') !== false) {
                        $parts = explode(':', $cell);
                        $detectedClass = trim(end($parts));
                        break 2;
                    }
                }
            }

            // Lấy dữ liệu
            foreach ($rows as $row) {
                if (isset($row[0]) && mb_strtolower(trim($row[0])) === 'stt') continue;
                if (!isset($row[1]) || !is_numeric(trim($row[1]))) continue;

                $previewData[] = [
                    'mssv' => trim($row[1] ?? ''),
                    'fullname' => trim(($row[2] ?? '') . ' ' . ($row[3] ?? '')),
                    'ngay_sinh' => trim($row[5] ?? '')
                ];
            }
        }
    }
}

// 2. XỬ LÝ XEM TRƯỚC TỪ VĂN BẢN DÁN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_text') {
    $detectedClass = trim($_POST['detected_class_text'] ?? '');
    $lines = explode("\n", $_POST['student_list'] ?? '');
    foreach ($lines as $line) {
        $line = trim($line); if (empty($line)) continue;
        $parts = preg_split('/[,\t]+/', $line);
        if (count($parts) >= 3) {
            $previewData[] = [
                'mssv' => trim($parts[1] ?? ''),
                'fullname' => trim($parts[2] ?? ''),
                'ngay_sinh' => trim($parts[3] ?? '')
            ];
        }
    }
}

// 3. LƯU DỮ LIỆU SAU KHI XEM TRƯỚC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_import') {
    $defaultPassword = $_POST['default_password'] ?? 'Student@123';
    $classId = getOrCreateClassId($_POST['detected_class'] ?? '', Auth::user()['id']);
    $studentsJson = $_POST['students_data'] ?? '[]';
    $students = json_decode($studentsJson, true);
    
    $successCount = 0; $failCount = 0;
    foreach ($students as $s) {
        if (themHocVien($s['mssv'], $s['fullname'], $s['ngay_sinh'], $_POST['detected_class'] ?? '', $classId, $defaultPassword)) $successCount++;
        else $failCount++;
    }
    $message = "Đã lưu thành công $successCount học viên vào lớp " . htmlspecialchars($_POST['detected_class'] ?: 'Không xác định') . ". Thất bại: $failCount.";
}

// 4. XÓA HỌC VIÊN
if (isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    $stmt = getDB()->prepare("UPDATE users SET status = 'locked' WHERE id = ? AND role = 'student'");
    $stmt->execute([$deleteId]);
    header('Location: quan_ly_hoc_vien.php');
    exit;
}

// 5. CẬP NHẬT LỚP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_class') {
    $studentId = (int)$_POST['student_id'];
    $newClassId = !empty($_POST['new_class_id']) ? (int)$_POST['new_class_id'] : null;
    $stmt = getDB()->prepare("UPDATE users SET class_id = ? WHERE id = ? AND role = 'student'");
    $stmt->execute([$newClassId, $studentId]);
    header('Location: quan_ly_hoc_vien.php');
    exit;
}

// LẤY DANH SÁCH SINH VIÊN VÀ GOM NHÓM THEO LỚP
$studentsRaw = getDB()->query("
    SELECT u.*, c.class_name 
    FROM users u 
    LEFT JOIN classes c ON c.id = u.class_id 
    WHERE u.role = 'student' AND u.status = 'active'
    ORDER BY c.class_name ASC, u.full_name ASC
")->fetchAll();

$groupedStudents = [];
foreach ($studentsRaw as $s) {
    $className = !empty($s['class_name']) ? $s['class_name'] : 'Chưa phân lớp';
    $groupedStudents[$className][] = $s;
}
=======
        $dateObj = DateTime::createFromFormat('d/m/Y', $ngay_sinh) ?: DateTime::createFromFormat('Y-m-d', $ngay_sinh);
        $ngay_sinh_sql = $dateObj ? $dateObj->format('Y-m-d') : null;

        $stmt = getDB()->prepare("INSERT INTO users (username, password_hash, role, full_name, mssv, ngay_sinh, lop) VALUES (?, ?, 'student', ?, ?, ?, ?)");
        $stmt->execute([$mssv, password_hash($password, PASSWORD_DEFAULT), $fullname, $mssv, $ngay_sinh_sql, $lop]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $defaultPassword = $_POST['default_password'] ?? 'Student@123';
    $successCount = 0;
    $failCount = 0;

    // XỬ LÝ FILE TẢI LÊN
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['excel_file']['tmp_name'];
        $fileName = $_FILES['excel_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension === 'csv') {
            $handle = fopen($fileTmpPath, "r");
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $mssv = trim($data[1] ?? '');
                $fullname = trim($data[2] ?? '');
                $ngay_sinh = trim($data[3] ?? '');
                $lop = trim($data[4] ?? '');
                if (!empty($mssv) && !empty($fullname)) {
                    if (themHocVien($mssv, $fullname, $ngay_sinh, $lop, $defaultPassword)) $successCount++;
                    else $failCount++;
                }
            }
            fclose($handle);
        } 
        else if ($fileExtension === 'xlsx' || $fileExtension === 'xls') {
            // 2. Xử lý file Excel bằng SimpleXLSX
            if ($xlsx = SimpleXLSX::parse($fileTmpPath)) {
                foreach ($xlsx->rows() as $index => $row) {
                    // Bỏ qua dòng tiêu đề
                    if ($index === 0 && mb_strtolower(trim($row[0] ?? '')) === 'stt') continue;

                    $mssv = trim($row[1] ?? '');
                    $fullname = trim($row[2] ?? '');
                    $ngay_sinh = trim($row[3] ?? '');
                    $lop = trim($row[4] ?? '');

                    // Chuyển đổi số serial của Excel sang ngày tháng
                    if (is_numeric($ngay_sinh) && $ngay_sinh > 40000) {
                        $unix_date = ($ngay_sinh - 25569) * 86400;
                        $ngay_sinh = date("d/m/Y", $unix_date);
                    }

                    if (!empty($mssv) && !empty($fullname)) {
                        if (themHocVien($mssv, $fullname, $ngay_sinh, $lop, $defaultPassword)) $successCount++;
                        else $failCount++;
                    }
                }
            } else {
                $message = "Lỗi đọc file Excel: " . SimpleXLSX::parseError();
            }
        } else {
            $message = "Định dạng file không hỗ trợ. Vui lòng chọn file .xlsx, .xls hoặc .csv";
        }
        
        if(empty($message)) {
            $message = "Đã import thành công $successCount học viên. Thất bại: $failCount (do trùng MSSV).";
        }
    } 
    // XỬ LÝ DÁN VĂN BẢN
    else if (!empty($_POST['student_list'])) {
        $lines = explode("\n", $_POST['student_list']);
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) continue;
            
            $parts = preg_split('/[,\t]+/', $line);
            $mssv = trim($parts[1] ?? '');
            $fullname = trim($parts[2] ?? '');
            $ngay_sinh = trim($parts[3] ?? '');
            $lop = trim($parts[4] ?? '');
            
            if (!empty($mssv) && !empty($fullname)) {
                if (themHocVien($mssv, $fullname, $ngay_sinh, $lop, $defaultPassword)) $successCount++;
                else $failCount++;
            }
        }
        $message = "Đã thêm thành công $successCount học viên. Thất bại: $failCount.";
    }
}

$students = getDB()->query("SELECT * FROM users WHERE role = 'student' ORDER BY id DESC")->fetchAll();
>>>>>>> origin/main
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Học viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<<<<<<< HEAD
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .accordion-button:not(.collapsed) { background-color: #e7f1ff; color: #0c63e4; }
    </style>
=======
>>>>>>> origin/main
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
<<<<<<< HEAD
        <?php if ($message): ?>
            <div class="alert alert-success fw-bold"><?= $message ?></div>
        <?php endif; ?>

        <div class="row">
            <!-- FORM TẢI LÊN VÀ DÁN -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-3">Import Học viên</h4>
                        
                        <!-- CÁCH 1: UPLOAD FILE -->
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="preview_file">
                            <div class="mb-2">
                                <label class="form-label fw-bold">Cách 1: Tải file Excel</label>
                                <input type="file" name="excel_file" class="form-control form-control-sm" accept=".xlsx, .xls" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold mb-3"><i class="fas fa-eye"></i> Xem Trước File</button>
                        </form>

                        <div class="text-center text-muted fw-bold mb-2">--- HOẶC ---</div>

                        <!-- CÁCH 2: DÁN VĂN BẢN -->
                        <form method="POST">
                            <input type="hidden" name="action" value="preview_text">
                            <div class="mb-2">
                                <label class="form-label fw-bold">Cách 2: Dán danh sách</label>
                                <input type="text" name="detected_class_text" class="form-control form-control-sm mb-2" placeholder="Nhập tên Lớp (VD: CNTT1)">
                                <textarea name="student_list" class="form-control form-control-sm" rows="4" placeholder="1, 20230001, Nguyễn Văn A, 15/08/2005&#10;2, 20230002, Trần Thị B, 20/10/2005" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-secondary btn-sm w-100 fw-bold"><i class="fas fa-eye"></i> Xem Trước Văn Bản</button>
                        </form>

                        <!-- FORM LƯU SAU KHI XEM TRƯỚC -->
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
=======
        <div class="row">
            <!-- FORM THÊM HÀNG LOẠT -->
            <div class="col-md-5">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-3">Thêm Học viên</h4>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-info fw-bold"><?= htmlspecialchars($message) ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Mật khẩu mặc định</label>
                                <input type="text" name="default_password" class="form-control" value="Student@123" required>
                                <small class="text-muted">Tài khoản sẽ dùng MSSV làm tên đăng nhập.</small>
                            </div>

                            <!-- UPLOAD EXCEL HOẶC CSV -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Cách 1: Tải lên file Excel / CSV</label>
                                <input type="file" name="excel_file" class="form-control" accept=".csv, .xlsx, .xls" required>
                                <small class="text-muted">File cần 5 cột: <b>STT, MSSV, Họ tên, Ngày sinh, Lớp</b>.</small>
                            </div>

                            <div class="text-center mb-2 text-muted fw-bold">--- HOẶC ---</div>

                            <!-- PASTE DANH SÁCH -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Cách 2: Copy & Dán</label>
                                <textarea name="student_list" class="form-control" rows="6" placeholder="1, 20230001, Nguyễn Văn A, 15/08/2005, CNTT1&#10;2, 20230002, Trần Thị B, 20/10/2005, CNTT1"></textarea>
                                <small class="text-muted">Mỗi dòng: <b>STT, MSSV, Họ tên, Ngày sinh, Lớp</b></small>
                            </div>

                            <button type="submit" class="btn btn-success w-100 fw-bold py-2">Thêm danh sách</button>
                        </form>
>>>>>>> origin/main
                    </div>
                </div>
            </div>

            <!-- DANH SÁCH HỌC VIÊN -->
<<<<<<< HEAD
            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        
                        <?php if (!empty($previewData)): ?>
                            <!-- HIỂN THỊ BẢNG XEM TRƯỚC NẾU CÓ -->
                            <h4 class="text-primary fw-bold mb-3">Bảng xem trước dữ liệu</h4>
                            <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                                <table class="table table-bordered table-striped">
                                    <thead class="table-dark sticky-top">
                                        <tr>
                                            <th>MSSV</th>
                                            <th>Họ và Tên</th>
                                            <th>Ngày sinh</th>
                                        </tr>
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
                            <!-- HIỂN THỊ DANH SÁCH GOM NHÓM THEO LỚP -->
                            <h4 class="card-title mb-4">Danh sách Học viên (<?= count($studentsRaw) ?>)</h4>
                            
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
                                                            <th>MSSV</th>
                                                            <th>Họ và Tên</th>
                                                            <th>Hành động</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($students as $s): ?>
                                                            <tr>
                                                                <td class="fw-bold text-primary"><?= htmlspecialchars($s['mssv'] ?? $s['username']) ?></td>
                                                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                                                <td>
                                                                    <a href="?delete_id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Bạn có chắc muốn xóa (khóa) học viên này?');">
                                                                        <i class="fas fa-trash"></i> Xóa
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
                            
                        <?php endif; ?>
=======
            <div class="col-md-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-4">Danh sách Học viên (<?= count($students) ?>)</h4>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>MSSV</th>
                                        <th>Họ và Tên</th>
                                        <th>Ngày sinh</th>
                                        <th>Lớp</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($students)): ?>
                                        <tr><td colspan="5" class="text-center">Chưa có học viên nào.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($students as $s): ?>
                                            <tr>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($s['mssv'] ?? $s['username']) ?></td>
                                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                                <td><?= $s['ngay_sinh'] ? date('d/m/Y', strtotime($s['ngay_sinh'])) : '' ?></td>
                                                <td><?= htmlspecialchars($s['lop'] ?? '') ?></td>
                                                <td>
                                                    <?php if (($s['status'] ?? 'active') === 'active'): ?>
                                                        <span class="badge bg-success">Hoạt động</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Đã khóa</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
>>>>>>> origin/main
                    </div>
                </div>
            </div>
        </div>
    </div>
<<<<<<< HEAD
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
=======
>>>>>>> origin/main
</body>
</html>