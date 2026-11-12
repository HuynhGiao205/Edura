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

// Hàm đọc bảng từ file Word (.docx)
function readDocx($filePath) {
    $striped_content = '';
    $content = '';
    
    // Mở file docx dưới dạng file nén ZIP
    $zip = zip_open($filePath);
    if (!$zip || is_numeric($zip)) return false;

    while ($zip_entry = zip_read($zip)) {
        if (zip_entry_open($zip, $zip_entry) == FALSE) continue;
        // File chứa nội dung chính của Word là document.xml
        if (zip_entry_name($zip_entry) == "word/document.xml") {
            $content .= zip_entry_read($zip_entry, zip_entry_filesize($zip_entry));
        }
        zip_entry_close($zip_entry);
    }
    zip_close($zip);
    
    // Xử lý XML để tách các ô trong bảng
    $content = str_replace('</w:r></w:p></w:tc><w:tc>', " | ", $content);
    $content = str_replace('</w:r></w:p>', "\r\n", $content);
    $striped_content = strip_tags($content);
    return $striped_content;
}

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
        $check = getDB()->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$mssv]);
        if ($check->fetch()) return false;

        $dateObj = DateTime::createFromFormat('d/m/Y', $ngay_sinh) ?: DateTime::createFromFormat('Y-m-d', $ngay_sinh);
        $ngay_sinh_sql = $dateObj ? $dateObj->format('Y-m-d') : null;
        $class_id_sql = !empty($class_id) ? (int)$class_id : null;

        $stmt = getDB()->prepare("INSERT INTO users (username, password_hash, role, full_name, mssv, ngay_sinh, lop, class_id) VALUES (?, ?, 'student', ?, ?, ?, ?, ?)");
        $stmt->execute([$mssv, password_hash($password, PASSWORD_DEFAULT), $fullname, $mssv, $ngay_sinh_sql, $lop_text, $class_id_sql]);
        return true;
    } catch (Exception $e) { return false; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] !== 'update_class')) {
    $defaultPassword = $_POST['default_password'] ?? 'Student@123';
    $defaultClassId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $teacherId = Auth::user()['id'];
    $successCount = 0;
    $failCount = 0;

    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['excel_file']['tmp_name'];
        $fileName = $_FILES['excel_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension === 'csv') {
            $handle = fopen($fileTmpPath, "r");
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $mssv = trim($data[1] ?? ''); $fullname = trim($data[2] ?? '');
                $ngay_sinh = trim($data[3] ?? ''); $lop_text = trim($data[4] ?? '');
                if (!empty($mssv) && !empty($fullname)) {
                    $class_id = !empty($lop_text) ? getOrCreateClassId($lop_text, $teacherId) : $defaultClassId;
                    if (themHocVien($mssv, $fullname, $ngay_sinh, $lop_text, $class_id, $defaultPassword)) $successCount++; else $failCount++;
                }
            }
            fclose($handle);
        } 
        else if ($fileExtension === 'xlsx' || $fileExtension === 'xls') {
            if ($xlsx = SimpleXLSX::parse($fileTmpPath)) {
                foreach ($xlsx->rows() as $index => $row) {
                    if ($index === 0 && mb_strtolower(trim($row[0] ?? '')) === 'stt') continue;
                    $mssv = trim($row[1] ?? ''); $fullname = trim($row[2] ?? '');
                    $ngay_sinh = trim($row[3] ?? ''); $lop_text = trim($row[4] ?? '');
                    if (is_numeric($ngay_sinh) && $ngay_sinh > 40000) {
                        $unix_date = ($ngay_sinh - 25569) * 86400; $ngay_sinh = date("d/m/Y", $unix_date);
                    }
                    if (!empty($mssv) && !empty($fullname)) {
                        $class_id = !empty($lop_text) ? getOrCreateClassId($lop_text, $teacherId) : $defaultClassId;
                        if (themHocVien($mssv, $fullname, $ngay_sinh, $lop_text, $class_id, $defaultPassword)) $successCount++; else $failCount++;
                    }
                }
            } else { $message = "Lỗi đọc file Excel: " . SimpleXLSX::parseError(); }
        }
        else if ($fileExtension === 'docx') {
            $text = readDocx($fileTmpPath);
            if ($text) {
                $lines = explode("\r\n", $text);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    
                    // Tách cột bằng dấu " | " (được tạo ra từ hàm readDocx)
                    $parts = explode(" | ", $line);
                    if (count($parts) >= 5) {
                        $mssv = trim($parts[1] ?? ''); 
                        $fullname = trim($parts[2] ?? '');
                        $ngay_sinh = trim($parts[3] ?? ''); 
                        $lop_text = trim($parts[4] ?? '');
                        
                        if (!empty($mssv) && !empty($fullname)) {
                            $class_id = !empty($lop_text) ? getOrCreateClassId($lop_text, $teacherId) : $defaultClassId;
                            if (themHocVien($mssv, $fullname, $ngay_sinh, $lop_text, $class_id, $defaultPassword)) $successCount++;
                            else $failCount++;
                        }
                    }
                }
            } else { $message = "Không thể đọc file Word. Vui lòng kiểm tra lại định dạng."; }
        }
        else { $message = "Định dạng không hỗ trợ. Vui lòng chọn .xlsx, .xls, .csv hoặc .docx"; }
        
        if(empty($message)) { $message = "Đã import thành công $successCount học viên. Thất bại: $failCount."; }
    } 
    else if (!empty($_POST['student_list'])) {
        $lines = explode("\n", $_POST['student_list']);
        foreach ($lines as $line) {
            $line = trim($line); if (empty($line)) continue;
            $parts = preg_split('/[,\t]+/', $line);
            $mssv = trim($parts[1] ?? ''); $fullname = trim($parts[2] ?? '');
            $ngay_sinh = trim($parts[3] ?? ''); $lop_text = trim($parts[4] ?? '');
            if (!empty($mssv) && !empty($fullname)) {
                $class_id = !empty($lop_text) ? getOrCreateClassId($lop_text, $teacherId) : $defaultClassId;
                if (themHocVien($mssv, $fullname, $ngay_sinh, $lop_text, $class_id, $defaultPassword)) $successCount++; else $failCount++;
            }
        }
        $message = "Đã thêm thành công $successCount học viên. Thất bại: $failCount.";
    }
}

// Xử lý Cập nhật Lớp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_class') {
    $studentId = (int)$_POST['student_id'];
    $newClassId = !empty($_POST['new_class_id']) ? (int)$_POST['new_class_id'] : null;
    $stmt = getDB()->prepare("UPDATE users SET class_id = ? WHERE id = ? AND role = 'student'");
    $stmt->execute([$newClassId, $studentId]);
    header('Location: quan_ly_hoc_vien.php');
    exit;
}

$students = getDB()->query("SELECT u.*, c.class_name FROM users u LEFT JOIN classes c ON c.id = u.class_id WHERE u.role = 'student' ORDER BY u.id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Học viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        <div class="row">
            <div class="col-md-5">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-3">Thêm Học viên</h4>
                        <?php if ($message): ?><div class="alert alert-info fw-bold"><?= htmlspecialchars($message) ?></div><?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Mật khẩu mặc định</label>
                                <input type="text" name="default_password" class="form-control" value="Student@123" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Lớp mặc định (Nếu file không có cột Lớp)</label>
                                <select name="class_id" class="form-select">
                                    <option value="">-- Không gán --</option>
                                    <?php foreach ($classes as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- THÊM WORD VÀO ACCEPT -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Cách 1: Tải lên file (Excel, CSV, Word)</label>
                                <input type="file" name="excel_file" class="form-control" accept=".csv, .xlsx, .xls, .docx">
                                <small class="text-muted">Hỗ trợ file: <b>.xlsx, .xls, .csv, .docx</b> (File Word phải kẻ bảng).</small>
                            </div>

                            <div class="text-center mb-2 text-muted fw-bold">--- HOẶC ---</div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Cách 2: Copy & Dán</label>
                                <textarea name="student_list" class="form-control" rows="6" placeholder="1, 20230001, Nguyễn Văn A, 15/08/2005, CNTT1"></textarea>
                            </div>

                            <button type="submit" class="btn btn-success w-100 fw-bold py-2">Thêm danh sách</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- DANH SÁCH HỌC VIÊN GIỮ NGUYÊN -->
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
                                        <th>Lớp</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($students)): ?>
                                        <tr><td colspan="4" class="text-center">Chưa có học viên nào.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($students as $s): ?>
                                            <tr>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($s['mssv'] ?? $s['username']) ?></td>
                                                <td><?= htmlspecialchars($s['full_name']) ?></td>
                                                <td>
                                                    <div class="mb-1">
                                                        <?php if (!empty($s['class_name'])): ?>
                                                            <span class="badge bg-primary"><?= htmlspecialchars($s['class_name']) ?></span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Chưa vào lớp</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <form method="POST" class="d-flex gap-1">
                                                        <input type="hidden" name="action" value="update_class">
                                                        <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                                                        <select name="new_class_id" class="form-select form-select-sm" style="min-width: 120px;">
                                                            <option value="">-- Đổi lớp --</option>
                                                            <?php foreach ($classes as $c): ?>
                                                                <option value="<?= $c['id'] ?>" <?= $s['class_id'] == $c['id'] ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($c['class_name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Lưu</button>
                                                    </form>
                                                </td>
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>