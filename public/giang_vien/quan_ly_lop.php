<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Libraries/SimpleXLSX.php';
require_once __DIR__ . '/../../src/Modules/Lop/Service/LopService.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    http_response_code(403);
    die('Không có quyền truy cập.');
}

$service = new LopService();
$data = $service->layDuLieu($user);
extract($data);

$message = '';
$previewData = [];
$selectedCourseId = 0;

// Xem trước danh sách từ tệp.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'preview_file') {
    $selectedCourseId = (int) ($_POST['course_id'] ?? 0);
    $previewData = $service->xemTruocFile($_FILES['excel_file'] ?? []);
}

// Xem trước danh sách từ văn bản.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'preview_text') {
    $selectedCourseId = (int) ($_POST['course_id'] ?? 0);
    $previewData = $service->xemTruocVanBan($_POST['student_list'] ?? '');
}

// Tạo lớp và nhập sinh viên.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_and_import') {
    $courseId = (int) ($_POST['course_id'] ?? 0);
    $password = $_POST['default_password'] ?? 'Student@123';

    $students = json_decode($_POST['students_data'] ?? '[]', true);
    $students = is_array($students) ? $students : [];

    $message = $service->nhapSinhVien(
        $students,
        $courseId,
        $password,
        (int) $user['id']
    );

    $selectedCourseId = $courseId;
}
// Xóa lớp học phần.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete_class'
) {
    $classId = (int) ($_POST['class_id'] ?? 0);

    $result = $service->xoaLop($classId, $user);

    switch ($result) {
        case 'success':
            $message = 'Đã xóa lớp học phần thành công.';
            break;

        case 'has_students':
            $message = 'Không thể xóa lớp vì vẫn còn sinh viên tham gia. Hãy xử lý danh sách sinh viên trước.';
            break;

        case 'not_found':
            $message = 'Không tìm thấy lớp hoặc bạn không có quyền xóa lớp này.';
            break;

        default:
            $message = 'Không thể xóa lớp. Vui lòng kiểm tra lại dữ liệu.';
            break;
    }

    // Cập nhật lại danh sách lớp sau thao tác.
    $data = $service->layDuLieu($user);
    extract($data);
}

// Tính số liệu hiển thị.
$totalClasses = is_array($classes ?? null) ? count($classes) : 0;
$totalStudents = 0;

foreach (($classes ?? []) as $class) {
    $totalStudents += (int) ($class['student_count'] ?? 0);
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Quản lý lớp học - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/quan_ly_lop.css?v=2">
</head>

<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <main class="main-content class-page">

            <!-- TIÊU ĐỀ -->
            <section class="class-heading">

                <div class="class-heading-info">

                    <div class="class-heading-icon">
                        <i class="fas fa-chalkboard"></i>
                    </div>

                    <div>
                        <div class="class-eyebrow">QUẢN LÝ ĐÀO TẠO</div>

                        <h1>Quản lý lớp học</h1>

                        <p>
                            Mở lớp học phần và quản lý danh sách sinh viên tham gia.
                        </p>
                    </div>

                </div>

            </section>

            <!-- THÔNG BÁO -->
            <?php if ($message !== ''): ?>
                <div class="class-alert">
                    <i class="fas fa-info-circle"></i>
                    <span><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- THỐNG KÊ -->
            <section class="class-stats">

                <div class="class-stat-card">

                    <div class="class-stat-icon class-stat-purple">
                        <i class="fas fa-door-open"></i>
                    </div>

                    <div class="class-stat-info">
                        <span>Lớp học phần đã mở</span>
                        <strong><?= $totalClasses ?></strong>
                    </div>

                </div>

                <div class="class-stat-card">

                    <div class="class-stat-icon class-stat-blue">
                        <i class="fas fa-user-graduate"></i>
                    </div>

                    <div class="class-stat-info">
                        <span>Tổng sĩ số</span>
                        <strong><?= $totalStudents ?></strong>
                    </div>

                </div>

                <div class="class-stat-card">

                    <div class="class-stat-icon class-stat-orange">
                        <i class="fas fa-book"></i>
                    </div>

                    <div class="class-stat-info">
                        <span>Học phần được phân công</span>
                        <strong><?= is_array($courses ?? null) ? count($courses) : 0 ?></strong>
                    </div>

                </div>

            </section>

            <!-- NỘI DUNG CHÍNH -->
            <div class="class-layout">

                <!-- KHU VỰC MỞ LỚP -->
                <section class="class-panel class-create-panel">

                    <div class="class-panel-heading">

                        <div class="class-panel-heading-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>

                        <div>
                            <h2>Mở lớp và thêm sinh viên</h2>
                            <p>Nhập danh sách sinh viên vào học phần.</p>
                        </div>

                    </div>

                    <div class="class-panel-body">

                        <!-- CHỌN HỌC PHẦN -->
                        <div class="class-form-group">

                            <label for="courseSelect" class="class-form-label">
                                <span class="class-step-number">1</span>
                                Chọn học phần
                            </label>

                            <select
                                name="course_id"
                                id="courseSelect"
                                class="form-select class-select"
                                required
                            >

                                <option value="">-- Chọn mã học phần / môn học --</option>

                                <?php foreach ($courses as $c): ?>

                                    <option
                                        value="<?= (int) $c['id'] ?>"
                                        <?= $selectedCourseId == $c['id'] ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($c['course_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        -
                                        <?= htmlspecialchars($c['course_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <small class="class-form-hint">
                                <i class="fas fa-info-circle"></i>
                                Chọn học phần mà sinh viên sẽ tham gia.
                            </small>

                        </div>

                        <div class="class-section-divider"></div>

                        <!-- NHẬP DANH SÁCH -->
                        <div class="class-form-group">

                            <label class="class-form-label">
                                <span class="class-step-number">2</span>
                                Thêm danh sách sinh viên
                            </label>

                            <ul class="nav nav-tabs class-import-tabs" id="myTab" role="tablist">

                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link active"
                                        id="file-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#file"
                                        type="button"
                                        role="tab"
                                    >
                                        <i class="fas fa-file-excel"></i>
                                        Tải tệp
                                    </button>
                                </li>

                                <li class="nav-item" role="presentation">
                                    <button
                                        class="nav-link"
                                        id="text-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#text"
                                        type="button"
                                        role="tab"
                                    >
                                        <i class="fas fa-paste"></i>
                                        Dán văn bản
                                    </button>
                                </li>

                            </ul>

                            <div class="tab-content class-import-content" id="myTabContent">

                                <!-- NHẬP TỪ FILE -->
                                <div
                                    class="tab-pane fade show active"
                                    id="file"
                                    role="tabpanel"
                                >

                                    <form method="POST" enctype="multipart/form-data">

                                        <input type="hidden" name="action" value="preview_file">

                                        <input
                                            type="hidden"
                                            name="course_id"
                                            id="previewCourseIdFile"
                                            value="<?= $selectedCourseId ?>"
                                        >

                                        <div class="class-upload-box">

                                            <div class="class-upload-icon">
                                                <i class="fas fa-cloud-arrow-up"></i>
                                            </div>

                                            <div class="class-upload-text">
                                                <strong>Chọn tệp danh sách sinh viên</strong>
                                                <span>Hỗ trợ XLSX, XLS, CSV, DOCX</span>
                                            </div>

                                            <input
                                                type="file"
                                                name="excel_file"
                                                class="form-control class-file-input"
                                                accept=".xlsx,.xls,.csv,.docx"
                                                required
                                            >

                                        </div>

                                        <div class="class-import-note">
                                            <i class="fas fa-lightbulb"></i>
                                            Hệ thống sẽ tự động gộp sinh viên vào chung một lớp của học phần đã chọn.
                                        </div>

                                        <button
                                            type="submit"
                                            class="class-btn class-btn-primary w-100"
                                            onclick="document.getElementById('previewCourseIdFile').value = document.getElementById('courseSelect').value;"
                                        >
                                            <i class="fas fa-eye"></i>
                                            Xem trước danh sách
                                        </button>

                                    </form>

                                </div>

                                <!-- NHẬP TỪ VĂN BẢN -->
                                <div
                                    class="tab-pane fade"
                                    id="text"
                                    role="tabpanel"
                                >

                                    <form method="POST">

                                        <input type="hidden" name="action" value="preview_text">

                                        <input
                                            type="hidden"
                                            name="course_id"
                                            id="previewCourseIdText"
                                            value="<?= $selectedCourseId ?>"
                                        >

                                        <label class="class-form-label" for="studentList">
                                            Danh sách sinh viên
                                        </label>

                                        <textarea
                                            name="student_list"
                                            id="studentList"
                                            class="form-control class-textarea"
                                            rows="5"
                                            placeholder="1, 20230001, Nguyễn Văn A, 15/08/2005, 24CNTT3"
                                            required
                                        ></textarea>

                                        <div class="class-import-note">
                                            <i class="fas fa-info-circle"></i>
                                            Dán danh sách theo định dạng mà hệ thống hỗ trợ.
                                        </div>

                                        <button
                                            type="submit"
                                            class="class-btn class-btn-primary w-100"
                                            onclick="document.getElementById('previewCourseIdText').value = document.getElementById('courseSelect').value;"
                                        >
                                            <i class="fas fa-eye"></i>
                                            Xem trước danh sách
                                        </button>

                                    </form>

                                </div>

                            </div>

                        </div>

                        <!-- KẾT QUẢ XEM TRƯỚC -->
                        <?php if (!empty($previewData)): ?>

                            <div class="class-preview-section">

                                <div class="class-section-divider"></div>

                                <div class="class-preview-heading">
                                    <i class="fas fa-clipboard-check"></i>
                                    Kết quả xem trước
                                </div>

                                <div class="class-preview-summary">

                                    <div>
                                        <span>Số lượng sinh viên</span>
                                        <strong><?= count($previewData) ?></strong>
                                    </div>

                                    <div>
                                        <span>Học phần</span>

                                        <strong class="class-preview-course">
                                            <?php
                                            foreach ($courses as $c) {
                                                if ($c['id'] == $selectedCourseId) {
                                                    echo htmlspecialchars(
                                                        ($c['course_code'] ?? '') . ' - ' . ($c['course_name'] ?? ''),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    );
                                                    break;
                                                }
                                            }
                                            ?>
                                        </strong>
                                    </div>

                                </div>

                                <form method="POST">

                                    <input type="hidden" name="action" value="create_and_import">

                                    <input
                                        type="hidden"
                                        name="students_data"
                                        value="<?= htmlspecialchars(
                                            json_encode($previewData) ?: '[]',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="course_id"
                                        value="<?= $selectedCourseId ?>"
                                    >

                                    <div class="class-form-group">

                                        <label class="class-form-label" for="defaultPassword">
                                            Mật khẩu mặc định cho sinh viên
                                        </label>

                                        <input
                                            type="text"
                                            name="default_password"
                                            id="defaultPassword"
                                            class="form-control class-select"
                                            value="Student@123"
                                            required
                                        >

                                        <small class="class-form-hint">
                                            <i class="fas fa-key"></i>
                                            Sinh viên sử dụng mật khẩu này khi đăng nhập lần đầu.
                                        </small>

                                    </div>

                                    <button
                                        type="submit"
                                        class="class-btn class-btn-success w-100"
                                    >
                                        <i class="fas fa-save"></i>
                                        Lưu lớp và sinh viên
                                    </button>

                                </form>

                            </div>

                        <?php endif; ?>

                    </div>

                </section>

                <!-- DANH SÁCH LỚP -->
                <section class="class-panel class-list-panel">

                    <div class="class-panel-heading">

                        <div class="class-panel-heading-icon class-panel-icon-blue">
                            <i class="fas fa-list-alt"></i>
                        </div>

                        <div>
                            <h2>Danh sách lớp đã mở</h2>
                            <p>Các lớp học phần hiện có trong hệ thống.</p>
                        </div>

                    </div>

                    <div class="class-panel-body class-list-body">

                        <?php if (empty($classes)): ?>

                            <div class="class-empty">

                                <div class="class-empty-icon">
                                    <i class="fas fa-folder-open"></i>
                                </div>

                                <h3>Chưa có lớp học phần</h3>

                                <p>
                                    Danh sách lớp học phần sẽ xuất hiện tại đây sau khi được tạo.
                                </p>

                            </div>

                        <?php else: ?>

                            <div class="class-table-responsive">

                                <table class="table class-table align-middle">

                                    <thead>
                                        <tr>
                                            <th>Mã học phần</th>
                                            <th>Môn học</th>
                                            <th>Giảng viên</th>
                                            <th class="text-center">Sĩ số</th>
<th class="text-center">Thao tác</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                        <?php foreach ($classes as $c): ?>

                                            <tr>

                                                <td>
                                                    <span class="class-course-code">
                                                        <?= htmlspecialchars($c['course_code'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <span class="class-topic">
                                                        <?= htmlspecialchars($c['topic'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <span class="class-teacher-name">
                                                        <?= htmlspecialchars($c['teacher_name'] ?? 'Chưa phân công', ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </td>

                                                <td class="text-center">
                                                    <span class="class-student-count">
                                                        <i class="fas fa-users"></i>
                                                        <?= (int) ($c['student_count'] ?? 0) ?> SV
                                                    </span>
                                                </td>

<td class="text-center">
    <?php
    $canDeleteClass =
        ($user['role'] ?? '') === 'admin'
        || (int)($c['teacher_id'] ?? 0) === (int)($user['id'] ?? 0);
    ?>

    <?php if ($canDeleteClass): ?>
        <form method="POST"
              onsubmit="return confirm('Bạn có chắc chắn muốn xóa lớp học phần này không? Nếu lớp còn sinh viên, hệ thống sẽ từ chối xóa.');">

            <input type="hidden" name="action" value="delete_class">
            <input type="hidden" name="class_id" value="<?= (int)$c['id'] ?>">

            <button type="submit"
                    class="btn btn-sm btn-outline-danger">
                <i class="fas fa-trash-alt"></i>
                Xóa lớp
            </button>
        </form>
    <?php else: ?>
        <span class="text-muted">—</span>
    <?php endif; ?>
</td>
</tr>
<?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        <?php endif; ?>

                    </div>

                </section>

            </div>

        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const courseSelect = document.getElementById('courseSelect');

            const fileCourseId = document.getElementById('previewCourseIdFile');
            const textCourseId = document.getElementById('previewCourseIdText');

            function syncCourseId() {
                if (!courseSelect) return;

                if (fileCourseId) {
                    fileCourseId.value = courseSelect.value;
                }

                if (textCourseId) {
                    textCourseId.value = courseSelect.value;
                }
            }

            if (courseSelect) {
                courseSelect.addEventListener('change', syncCourseId);
                syncCourseId();
            }
        });
    </script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>