<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

// 1. Nhúng thư viện đọc Excel siêu nhẹ SimpleXLSX
require_once 'SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';

// Hàm xử lý thêm 1 học viên
function themHocVien($mssv, $fullname, $ngay_sinh, $lop, $password) {
    if (empty($mssv) || empty($fullname)) return false;
    try {
        $check = getDB()->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$mssv]);
        if ($check->fetch()) return false;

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
                    </div>
                </div>
            </div>

            <!-- DANH SÁCH HỌC VIÊN -->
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
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>