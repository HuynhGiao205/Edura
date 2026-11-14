<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

require_once 'SimpleXLSX.php';
use Shuchkin\SimpleXLSX;

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) die("Không có quyền.");

$user = Auth::user();
$message = '';
$previewData = [];
$selectedCourseId = 0;

$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

if ($user['role'] === 'admin' || empty($topics)) {
    $courses = getDB()->query("SELECT * FROM courses ORDER BY course_name")->fetchAll();
} else {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmt = getDB()->prepare("SELECT * FROM courses WHERE course_name IN ($inQuery) ORDER BY course_name");
    $stmt->execute($topics);
    $courses = $stmt->fetchAll();
}

// Hàm đọc file Word (dùng ZipArchive)
function extractDocxTextForImport($filePath) {
    if (!class_exists('ZipArchive')) return false;
    $zip = new ZipArchive();
    if ($zip->open($filePath) === TRUE) {
        $content = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($content) {
            $content = str_replace('</w:r></w:p></w:tc><w:tc>', " | ", $content);
            $content = str_replace('</w:r></w:p>', "\r\n", $content);
            return strip_tags($content);
        }
    }
    return false;
}

// HÀM XỬ LÝ DÒNG: Tự động tìm MSSV, Tên, Ngày sinh VÀ LỚP (nếu có trong dòng)
function processRow($row) {
    $mssv = ''; $fullname = ''; $ngay_sinh = ''; $class_name = '';
    
    for ($i = 0; $i < count($row); $i++) {
        $val = trim((string)($row[$i] ?? ''));
        
        // Tìm MSSV (8-12 chữ số)
        if (preg_match('/^\d{8,12}$/', $val)) {
            $mssv = $val;
            
            // Tên thường nằm ngay sau MSSV (ghép 2 cột nếu bị tách)
            $fullname = trim((string)($row[$i+1] ?? '') . ' ' . (string)($row[$i+2] ?? ''));
            
            // Quét tiếp các cột phía sau để tìm Ngày sinh và Lớp
            for ($j = $i+1; $j < count($row); $j++) {
                $testVal = trim((string)($row[$j] ?? ''));
                
                // Nếu là ngày tháng
                if (preg_match('/\d{1,4}[\/\-]\d{1,2}[\/\-]\d{1,4}/', $testVal) || (is_numeric($testVal) && $testVal > 40000)) {
                    $ngay_sinh = $testVal;
                }
                
                // Nếu là tên lớp (VD: 24CNTT1, 24CNTT2, K20A...)
                if (preg_match('/^(K\d+|\d{2}[A-Za-z]+)/i', $testVal)) {
                    $class_name = $testVal;
                }
            }
            break;
        }
    }
    return [$mssv, $fullname, $ngay_sinh, $class_name];
}

// XỬ LÝ XEM TRƯỚC FILE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_file') {
    $selectedCourseId = (int)($_POST['course_id'] ?? 0);
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['excel_file']['tmp_name'];
        $fileExtension = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));
        
        // 1. Dò tìm chữ "Lớp:" trong toàn bộ file (dành cho file không có cột Lớp)
        $detectedClass = '';
        
        if ($fileExtension === 'xlsx' || $fileExtension === 'xls') {
            if ($xlsx = SimpleXLSX::parse($fileTmpPath)) {
                $rows = $xlsx->rows();
                // Quét tìm chữ "Lớp:" ở bất kỳ đâu
                for ($i = 0; $i < count($rows); $i++) {
                    foreach ($rows[$i] as $cell) {
                        if (stripos((string)($cell ?? ''), 'Lớp:') !== false) {
                            $parts = explode(':', (string)($cell ?? ''));
                            $detectedClass = trim(end($parts));
                            break 2;
                        }
                    }
                }
                
                // Đọc dữ liệu sinh viên
                foreach ($rows as $row) {
                    list($mssv, $fullname, $ngay_sinh, $class_name) = processRow($row);
                    if ($mssv && $fullname) {
                        // Nếu dòng đó không có tên lớp, dùng tên lớp tìm được ở trên
                        $finalClass = !empty($class_name) ? $class_name : $detectedClass;
                        $previewData[] = ['mssv' => $mssv, 'fullname' => $fullname, 'ngay_sinh' => $ngay_sinh, 'class_name' => $finalClass];
                    }
                }
            }
        } else if ($fileExtension === 'csv') {
            if (($handle = fopen($fileTmpPath, "r")) !== FALSE) {
                $lines = [];
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    $lines[] = $data;
                }
                fclose($handle);
                
                // Quét tìm chữ "Lớp:"
                foreach ($lines as $row) {
                    foreach ($row as $cell) {
                        if (stripos((string)($cell ?? ''), 'Lớp:') !== false) {
                            $parts = explode(':', (string)($cell ?? ''));
                            $detectedClass = trim(end($parts));
                            break 2;
                        }
                    }
                }
                
                foreach ($lines as $row) {
                    list($mssv, $fullname, $ngay_sinh, $class_name) = processRow($row);
                    if ($mssv && $fullname) {
                        $finalClass = !empty($class_name) ? $class_name : $detectedClass;
                        $previewData[] = ['mssv' => $mssv, 'fullname' => $fullname, 'ngay_sinh' => $ngay_sinh, 'class_name' => $finalClass];
                    }
                }
            }
        } else if ($fileExtension === 'docx') {
            $text = extractDocxTextForImport($fileTmpPath);
            if ($text) {
                $lines = explode("\r\n", $text);
                
                // Quét tìm chữ "Lớp:"
                foreach ($lines as $line) {
                    if (stripos($line, 'Lớp:') !== false) {
                        $parts = explode(':', $line);
                        $detectedClass = trim(end($parts));
                        break;
                    }
                }
                
                foreach ($lines as $line) {
                    $parts = explode(" | ", $line);
                    if (count($parts) >= 3) {
                        list($mssv, $fullname, $ngay_sinh, $class_name) = processRow($parts);
                        if ($mssv && $fullname) {
                            $finalClass = !empty($class_name) ? $class_name : $detectedClass;
                            $previewData[] = ['mssv' => $mssv, 'fullname' => $fullname, 'ngay_sinh' => $ngay_sinh, 'class_name' => $finalClass];
                        }
                    }
                }
            }
        }
    }
}

// XỬ LÝ XEM TRƯỚC VĂN BẢN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_text') {
    $selectedCourseId = (int)($_POST['course_id'] ?? 0);
    $detectedClass = trim($_POST['class_name_text'] ?? '');
    $lines = explode("\n", $_POST['student_list'] ?? '');
    foreach ($lines as $line) {
        $line = trim($line); if (empty($line)) continue;
        $parts = preg_split('/[,\t]+/', $line);
        list($mssv, $fullname, $ngay_sinh, $class_name) = processRow($parts);
        if ($mssv && $fullname) {
            $finalClass = !empty($class_name) ? $class_name : $detectedClass;
            $previewData[] = ['mssv' => $mssv, 'fullname' => $fullname, 'ngay_sinh' => $ngay_sinh, 'class_name' => $finalClass];
        }
    }
}

// HÀM THÊM SINH VIÊN VÀ LỚP (Đã tích hợp gán teacher_id)
function saveStudent($mssv, $fullname, $ngay_sinh, $class_name, $course_code, $course_name, $password, $teacher_id = null) {
    if (empty($mssv) || empty($fullname)) return false;
    try {
        $finalClassName = !empty($class_name) ? $class_name : 'Chưa xác định';
        
        $checkClass = getDB()->prepare("SELECT id, teacher_id FROM classes WHERE class_name = ? AND course_code = ?");
        $checkClass->execute([$finalClassName, $course_code]);
        $classRow = $checkClass->fetch();
        
        if ($classRow) {
            $classId = $classRow['id'];
            // Nếu lớp đã tồn tại nhưng chưa có giáo viên phụ trách, cập nhật luôn
            if ($teacher_id && empty($classRow['teacher_id'])) {
                getDB()->prepare("UPDATE classes SET teacher_id = ? WHERE id = ?")->execute([$teacher_id, $classId]);
            }
        } else {
            // Thêm lớp mới kèm theo teacher_id
            $insertClass = getDB()->prepare("INSERT INTO classes (class_name, course_code, topic, teacher_id) VALUES (?, ?, ?, ?)");
            $insertClass->execute([$finalClassName, $course_code, $course_name, $teacher_id]);
            $classId = getDB()->lastInsertId();
        }

        $dateObj = DateTime::createFromFormat('Y-m-d H:i:s', (string)$ngay_sinh) 
            ?: DateTime::createFromFormat('d/m/Y', (string)$ngay_sinh) 
            ?: DateTime::createFromFormat('Y-m-d', (string)$ngay_sinh);
        $ngay_sinh_sql = $dateObj ? $dateObj->format('Y-m-d') : null;
        
        $check = getDB()->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$mssv]);
        $existingUser = $check->fetch();
        
        if ($existingUser) {
            getDB()->prepare("UPDATE users SET class_id = ? WHERE id = ?")->execute([$classId, $existingUser['id']]);
        } else {
            getDB()->prepare("INSERT INTO users (username, password_hash, role, full_name, mssv, ngay_sinh, class_id) VALUES (?, ?, 'student', ?, ?, ?, ?)")->execute([$mssv, password_hash($password, PASSWORD_DEFAULT), $fullname, $mssv, $ngay_sinh_sql, $classId]);
        }
        return true;
    } catch (Exception $e) { return false; }
}

// XỬ LÝ LƯU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_and_import') {
    $courseId = (int)$_POST['course_id'];
    $defaultPassword = $_POST['default_password'] ?? 'Student@123';
    
    if ($courseId <= 0) {
        $message = "Lỗi: Vui lòng chọn Học Phần!";
    } else {
        $stmtCourse = getDB()->prepare("SELECT * FROM courses WHERE id = ?");
        $stmtCourse->execute([$courseId]);
        $course = $stmtCourse->fetch();

        if ($course) {
            $students = json_decode($_POST['students_data'] ?? '[]', true);
            $successCount = 0; $failCount = 0;
            
            // Lấy ID giáo viên đang thao tác để gán cho lớp
            $currentTeacherId = $user['id'];
            
            foreach ($students as $s) {
                if (saveStudent($s['mssv'], $s['fullname'], $s['ngay_sinh'], $s['class_name'] ?? '', $course['course_code'], $course['course_name'], $defaultPassword, $currentTeacherId)) {
                    $successCount++;
                } else {
                    $failCount++;
                }
            }
            $message = "Đã xử lý thành công $successCount sinh viên. Thất bại: $failCount.";
        }
    }
}

// LẤY DANH SÁCH LỚP ĐÃ MỞ
if ($user['role'] === 'admin' || empty($topics)) {
    $classes = getDB()->query("
        SELECT c.*, u.full_name AS teacher_name,
        (SELECT COUNT(*) FROM users WHERE class_id = c.id) AS student_count
        FROM classes c LEFT JOIN users u ON u.id = c.teacher_id
        ORDER BY c.id DESC
    ")->fetchAll();
} else {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmt = getDB()->prepare("
        SELECT c.*, u.full_name AS teacher_name,
        (SELECT COUNT(*) FROM users WHERE class_id = c.id) AS student_count
        FROM classes c LEFT JOIN users u ON u.id = c.teacher_id
        WHERE c.topic IN ($inQuery) ORDER BY c.id DESC
    ");
    $stmt->execute($topics);
    $classes = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Lớp Học Phần - Edura AI</title>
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
            <?php if ($message): ?><div class="alert alert-success fw-bold"><?= $message ?></div><?php endif; ?>

            <div class="row">
                <div class="col-md-5">
                    <div class="card shadow-sm border-0 p-4 mb-4">
                        <h4 class="mb-3">Mở Lớp & Thêm Sinh viên</h4>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-primary">1. Chọn Học Phần</label>
                            <select name="course_id" id="courseSelect" class="form-select" required>
                                <option value="">-- Chọn Mã HP / Môn Học --</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $selectedCourseId == $c['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['course_code'] ?? '') ?> - <?= htmlspecialchars($c['course_name'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">2. Thêm danh sách Sinh viên</label>
                            <ul class="nav nav-tabs" id="myTab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="file-tab" data-bs-toggle="tab" data-bs-target="#file" type="button">Tải File</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="text-tab" data-bs-toggle="tab" data-bs-target="#text" type="button">Dán văn bản</button>
                                </li>
                            </ul>
                            <div class="tab-content pt-3" id="myTabContent">
                                <div class="tab-pane fade show active" id="file" role="tabpanel">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="preview_file">
                                        <input type="hidden" name="course_id" id="previewCourseIdFile" value="<?= $selectedCourseId ?>">
                                        <input type="file" name="excel_file" class="form-control form-control-sm mb-2" accept=".xlsx, .xls, .csv, .docx" required>
                                        <small class="text-muted d-block mb-2">Hệ thống sẽ tự tìm chữ "Lớp" (VD: 24CNTT1, 24CNTT2...) trong file.</small>
                                        <button type="submit" class="btn btn-secondary btn-sm w-100" onclick="document.getElementById('previewCourseIdFile').value = document.getElementById('courseSelect').value;">
                                            <i class="fas fa-eye"></i> Xem Trước File
                                        </button>
                                    </form>
                                </div>
                                <div class="tab-pane fade" id="text" role="tabpanel">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="preview_text">
                                        <input type="hidden" name="course_id" id="previewCourseIdText" value="<?= $selectedCourseId ?>">
                                        <textarea name="student_list" class="form-control form-control-sm mb-2" rows="3" placeholder="1, 20230001, Nguyễn Văn A, 15/08/2005, 24CNTT3" required></textarea>
                                        <button type="submit" class="btn btn-secondary btn-sm w-100" onclick="document.getElementById('previewCourseIdText').value = document.getElementById('courseSelect').value;">
                                            <i class="fas fa-eye"></i> Xem Trước Văn Bản
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($previewData)): ?>
                            <hr>
                            <div class="alert alert-info py-2">
                                <strong>Số lượng:</strong> <?= count($previewData) ?> sinh viên.<br>
                                <strong>Học phần:</strong> 
                                <?php 
                                    foreach ($courses as $c) {
                                        if ($c['id'] == $selectedCourseId) { 
                                            echo htmlspecialchars($c['course_code'] ?? '') . ' - ' . htmlspecialchars($c['course_name'] ?? ''); 
                                            break; 
                                        }
                                    }
                                ?>
                            </div>
                            <form method="POST">
                                <input type="hidden" name="action" value="create_and_import">
                                <input type="hidden" name="students_data" value="<?= htmlspecialchars(json_encode($previewData) ?? '') ?>">
                                <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Mật khẩu mặc định</label>
                                    <input type="text" name="default_password" class="form-control" value="Student@123" required>
                                </div>
                                <button type="submit" class="btn btn-success w-100 fw-bold">
                                    <i class="fas fa-save"></i> Lưu Lớp & Sinh Viên
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!empty($previewData)): ?>
                <div class="col-md-7 mb-4">
                    <div class="card shadow-sm border-0 p-4">
                        <h4 class="mb-3 text-primary"><i class="fas fa-list"></i> Danh sách xem trước (<?= count($previewData) ?>)</h4>
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-bordered table-striped table-hover">
                                <thead class="table-dark sticky-top">
                                    <tr><th>STT</th><th>MSSV</th><th>Họ và Tên</th><th>Ngày sinh</th><th>Lớp</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($previewData as $index => $p): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($p['mssv'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($p['fullname'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($p['ngay_sinh'] ?? '') ?></td>
                                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($p['class_name'] ?? 'N/A') ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="col-md-7">
                    <div class="card shadow-sm border-0 p-4">
                        <h4 class="mb-3">Danh sách Lớp đã mở</h4>
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr><th>Mã HP</th><th>Môn Học</th><th>Lớp</th><th>Giáo viên</th><th>Sĩ số</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($classes)): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Chưa có lớp học phần nào.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($classes as $c): ?>
                                        <tr>
                                            <td class="fw-bold text-danger"><?= htmlspecialchars($c['course_code'] ?? 'N/A') ?></td>
                                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($c['topic'] ?? 'N/A') ?></span></td>
                                            <td class="fw-bold text-primary"><?= htmlspecialchars($c['class_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($c['teacher_name'] ?? 'Chưa phân công') ?></td>
                                            <td><span class="badge bg-secondary"><?= $c['student_count'] ?> SV</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>