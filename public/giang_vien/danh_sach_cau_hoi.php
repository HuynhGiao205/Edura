<?php

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';

Auth::require();

$user = Auth::user();
$csrfToken = Auth::csrfToken();

if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$service = new CauHoiController();

// Xử lý ẩn câu hỏi bằng POST và CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $questionId = (int)$_POST['delete_id'];
    $question = $service->timTheoId($questionId);

    if (!$question) {
        http_response_code(404);
        exit('Không tìm thấy câu hỏi.');
    }

    // Giảng viên chỉ được ẩn câu hỏi thuộc chuyên môn của mình.
    if ($user['role'] === 'teacher') {
        $topics = $service->layChuyenMonNguoiDung((int)$user['id']);

        if (!in_array(trim((string)$question['topic']), $topics, true)) {
            http_response_code(403);
            exit('Bạn không có quyền ẩn câu hỏi này.');
        }
    }

    $service->anCauHoi($questionId, $user);

    header('Location: danh_sach_cau_hoi.php?status=deleted');
    exit;
}

// Lấy danh sách câu hỏi theo quyền người dùng.
$message = '';

if ($user['role'] === 'admin') {
    $questions = $service->layTatCa();
} else {
    $topics = $service->layChuyenMonNguoiDung((int)$user['id']);

    if (empty($topics)) {
        $questions = [];
        $message = "Tài khoản của bạn chưa được cập nhật chuyên môn. Vui lòng liên hệ Admin!";
    } else {
        $questions = $service->layTheoChuDe($topics);
    }
}

// Gom nhóm câu hỏi theo chủ đề.
$groupedQuestions = [];

foreach ($questions as $q) {
    $topic = !empty($q['topic']) ? $q['topic'] : 'Chưa phân loại';
    $groupedQuestions[$topic][] = $q;
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Quản lý Câu hỏi - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/danh_sach_cau_hoi.css">
</head>

<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <div class="main-content">

            <div class="card shadow-sm border-0">

                <div class="card-body p-4">

                    <!-- TIÊU ĐỀ VÀ CÁC NÚT CHỨC NĂNG -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">

                        <h3 class="m-0 fw-bold">
                            <i class="fas fa-database text-primary"></i>
                            Bộ câu hỏi
                        </h3>

                        <div class="d-flex flex-wrap gap-2">

                            <!-- NHẬP CÂU HỎI TỪ TỆP -->
                            <a href="nhap_cau_hoi_tu_file.php"
                               class="btn btn-primary fw-bold">

                                <i class="fas fa-file-import"></i>
                                Nhập câu hỏi từ tệp

                            </a>

                            <!-- THÊM CÂU HỎI THỦ CÔNG -->
                            <a href="them_cau_hoi.php"
                               class="btn btn-success fw-bold">

                                <i class="fas fa-plus"></i>
                                Thêm Câu hỏi mới

                            </a>

                        </div>

                    </div>

                    <!-- THÔNG BÁO -->
                    <?php if ($message !== ''): ?>
                        <div class="alert alert-warning">
                            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>

                        <div class="alert alert-warning alert-dismissible fade show">
                            <i class="fas fa-check-circle"></i>
                            Đã ẩn/xóa câu hỏi thành công!

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert"></button>
                        </div>

                    <?php elseif (isset($_GET['status']) && $_GET['status'] === 'imported'): ?>

    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i>
        Đã nhập thành công
        <strong><?= max(0, (int)($_GET['count'] ?? 0)) ?></strong>
        câu hỏi.

        <?php if ((int)($_GET['rejected'] ?? 0) > 0): ?>
            <br>
            <span class="text-danger">
                Đã từ chối
                <strong><?= max(0, (int)$_GET['rejected']) ?></strong>
                câu hỏi không hợp lệ hoặc không thuộc chuyên môn.
            </span>
        <?php endif; ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"></button>
    </div>

                    <?php endif; ?>

                    <!-- DANH SÁCH CÂU HỎI -->
                    <?php if (empty($questions)): ?>

                        <div class="text-center text-muted py-5">

                            <i class="fas fa-folder-open fa-3x mb-3"></i>

                            <p class="mb-0">
                                Chưa có câu hỏi nào thuộc chuyên môn của bạn.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="accordion" id="accordionQuestions">

                            <?php
                            $index = 0;

                            foreach ($groupedQuestions as $topic => $qs):
                                $index++;
                            ?>

                                <div class="accordion-item mb-3 border rounded shadow-sm">

                                    <h2 class="accordion-header">

                                        <button
                                            class="accordion-button collapsed fw-bold fs-5"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#collapseTopic<?= $index ?>">

                                            <i class="fas fa-folder-open text-warning me-2"></i>

                                            Chủ đề:
                                            <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>

                                            <span class="badge bg-primary ms-2 rounded-pill">
                                                <?= count($qs) ?> câu
                                            </span>

                                        </button>

                                    </h2>

                                    <div
                                        id="collapseTopic<?= $index ?>"
                                        class="accordion-collapse collapse"
                                        data-bs-parent="#accordionQuestions">

                                        <div class="accordion-body p-0">

                                            <div class="table-responsive">

                                                <table class="table table-hover align-middle mb-0">

                                                    <thead class="table-light">

                                                        <tr>
                                                            <th style="width: 50px;">ID</th>
                                                            <th>Nội dung câu hỏi</th>
                                                            <th>Hạn chót</th>
                                                            <th class="text-end">Hành động</th>
                                                        </tr>

                                                    </thead>

                                                    <tbody>

                                                        <?php foreach ($qs as $q): ?>

                                                            <tr>

                                                                <td>
                                                                    #<?= (int)$q['id'] ?>
                                                                </td>

                                                                <td>

                                                                    <div
                                                                        class="question-content text-truncate"
                                                                        style="max-width: 400px;">

                                                                        <?= htmlspecialchars(
                                                                            $q['content'],
                                                                            ENT_QUOTES,
                                                                            'UTF-8'
                                                                        ) ?>

                                                                    </div>

                                                                    <?php if (!empty($q['attachment'])): ?>

                                                                        <small class="text-primary">
                                                                            <i class="fas fa-paperclip"></i>
                                                                            Có tệp đính kèm
                                                                        </small>

                                                                    <?php endif; ?>

                                                                </td>

                                                                <td>

                                                                    <?php if (!empty($q['deadline'])): ?>

                                                                        <span class="badge bg-danger">

                                                                            <i class="far fa-clock"></i>

                                                                            <?= date(
                                                                                'd/m/Y H:i',
                                                                                strtotime($q['deadline'])
                                                                            ) ?>

                                                                        </span>

                                                                    <?php else: ?>

                                                                        <span class="badge bg-secondary">
                                                                            Không có
                                                                        </span>

                                                                    <?php endif; ?>

                                                                </td>

                                                                <td class="text-end">

                                                                    <!-- XEM TRƯỚC -->
                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-sm btn-outline-info"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#previewModal<?= (int)$q['id'] ?>"
                                                                        title="Xem trước">

                                                                        <i class="fas fa-eye"></i>

                                                                    </button>

                                                                    <!-- SỬA -->
                                                                    <a
                                                                        href="sua_cau_hoi.php?id=<?= (int)$q['id'] ?>"
                                                                        class="btn btn-sm btn-outline-warning"
                                                                        title="Sửa">

                                                                        <i class="fas fa-edit"></i>

                                                                    </a>

                                                                    <!-- XÓA MỀM -->
                                                                    <form method="POST" class="d-inline"
      onsubmit="return confirm('Bạn có chắc muốn ẩn câu hỏi này?');">

    <input type="hidden" name="delete_id" value="<?= (int)$q['id'] ?>">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit" class="btn btn-sm btn-outline-danger" title="Ẩn">
        <i class="fas fa-trash"></i>
    </button>

</form>

                                                                </td>

                                                            </tr>

<?php $question = $q; require __DIR__ . '/../../src/View/components/modal/XemTruocCauHoi.php'; ?>
                                                        <?php endforeach; ?>

                                                    </tbody>

                                                </table>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
