<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Libraries/SimpleXLSX.php';
require_once __DIR__ . '/../../src/Modules/Lop/Service/LopService.php';

Auth::require();
$user = Auth::user();

if (!in_array($user['role'], ['teacher', 'admin'])) die("Không có quyền.");

$service = new LopService();
$data = $service->layDuLieu($user);
extract($data);

$message = '';
$previewData = [];
$selectedCourseId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'preview_file') {
    $selectedCourseId = (int)($_POST['course_id'] ?? 0);
    $previewData = $service->xemTruocFile($_FILES['excel_file'] ?? []);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'preview_text') {
    $selectedCourseId = (int)($_POST['course_id'] ?? 0);
    $previewData = $service->xemTruocVanBan($_POST['student_list'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_and_import') {
    $courseId = (int)($_POST['course_id'] ?? 0);
    $password = $_POST['default_password'] ?? 'Student@123';
    $students = json_decode($_POST['students_data'] ?? '[]', true);
    $students = is_array($students) ? $students : [];

    $message = $service->nhapSinhVien($students, $courseId, $password, (int)$user['id']);
    $selectedCourseId = $courseId;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Lớp Học Phần - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/quan_ly_lop.css">
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <div class="main-content">
            <?php if ($message): ?><div class="alert alert-info fw-bold"><?= $message ?></div><?php endif; ?>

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
                                        <small class="text-muted d-block mb-2">Hệ thống sẽ tự động gộp tất cả sinh viên vào chung 1 lớp của Học Phần này.</small>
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

                <div class="col-md-7">
                    <div class="card shadow-sm border-0 p-4">
                        <h4 class="mb-3">Danh sách Lớp đã mở</h4>
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr><th>Mã HP</th><th>Môn Học</th><th>Giảng viên</th><th>Sĩ số</th></tr>
                            </thead>
                            <tbody>
                                <?php if (empty($classes)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">Chưa có lớp học phần nào.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($classes as $c): ?>
                                        <tr>
                                            <td class="fw-bold text-danger"><?= htmlspecialchars($c['course_code'] ?? 'N/A') ?></td>
                                            <td><span class="badge bg-info text-dark"><?= htmlspecialchars($c['topic'] ?? 'N/A') ?></span></td>
                                            <td><?= htmlspecialchars($c['teacher_name'] ?? 'Chưa phân công') ?></td>
                                            <td><span class="badge bg-secondary"><?= $c['student_count'] ?> SV</span></td>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
