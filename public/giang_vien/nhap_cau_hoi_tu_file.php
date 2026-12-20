
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';
require __DIR__ . '/../../src/AIService.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Service/NhapCauHoiHelper.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Service/DocTepCauHoiService.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Service/NhapCauHoiPhanTichService.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    http_response_code(403);
    die('Bạn không có quyền truy cập trang này.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['import_question_token'])) {
    $_SESSION['import_question_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['import_question_token'];
$error = '';
$questions = [];
$defaultTopic = '';
$aiNotice = '';

$cauHoiController = new CauHoiController();

if (($user['role'] ?? '') === 'admin') {
    $teacherTopics = $cauHoiController->layDanhSachChuDe();
} else {
    $teacherTopics = $cauHoiController->layChuyenMonNguoiDung(
        (int)$user['id']
    );
}


// ==========================================
// XỬ LÝ TẢI TỆP VÀ TRÍCH XUẤT
// ==========================================
$docTepService = new DocTepCauHoiService();
$phanTichService = new NhapCauHoiPhanTichService();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'preview') {
            $defaultTopic = trim($_POST['default_topic'] ?? '');

            if (
                !isset($_FILES['import_file']) ||
                $_FILES['import_file']['error'] !== UPLOAD_ERR_OK
            ) {
                $error = 'Vui lòng chọn tệp hợp lệ để tải lên.';
            } elseif ($_FILES['import_file']['size'] > 5 * 1024 * 1024) {
                $error = 'Tệp vượt quá dung lượng cho phép 5 MB.';
            } else {
                $filePath = $_FILES['import_file']['tmp_name'];
                $extension = strtolower(
                    pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION)
                );

                try {
                    if ($extension === 'pdf') {
                        $text = $docTepService->readPdf($filePath);
                        $questions = $phanTichService->buildQuestions($text, $defaultTopic);

                    } elseif ($extension === 'docx') {
                        $text = $docTepService->readDocx($filePath);
                        $questions = $phanTichService->buildQuestions($text, $defaultTopic);

                    } elseif ($extension === 'txt') {
                        $text = file_get_contents($filePath);

                        if ($text === false) {
                            throw new RuntimeException('Không thể đọc tệp TXT.');
                        }

                        // Chỉ chấp nhận UTF-8 hợp lệ để tránh lỗi Windows-1258.
                        if (!mb_check_encoding($text, 'UTF-8')) {
                            throw new RuntimeException(
                                'Tệp TXT không sử dụng mã hóa UTF-8. ' .
                                'Hãy mở bằng Notepad, chọn Save As và lưu với Encoding UTF-8.'
                            );
                        }

                        // Loại bỏ BOM UTF-8 nếu có.
                        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);

                        $questions = $phanTichService->buildQuestions($text, $defaultTopic);

                    } elseif ($extension === 'xlsx') {
                        $rows = $docTepService->readXlsx($filePath);

                    foreach ($rows as $row) {
    $questions[] = [
        'content' => $row['content'],
        'topic' => $row['topic'] !== '' ? $row['topic'] : $defaultTopic,
        'type' => trim($row['type']) !== ''
            ? NhapCauHoiHelper::normalizeType($row['type'])
            : '',
        'difficulty' => is_numeric($row['difficulty'])
            ? max(1, min(5, (int)$row['difficulty']))
            : 0,
        'rubric' => $row['rubric'],
    ];
}

                    } else {
                        throw new RuntimeException(
                            'Định dạng chưa hỗ trợ. Chỉ nhận PDF, DOCX, XLSX và TXT.'
                        );
                    }

                    if (!$questions) {
                        throw new RuntimeException(
                            'Không tìm thấy câu hỏi trong tệp. Hãy kiểm tra nội dung hoặc mẫu Excel.'
                        );
                    }

                    if (count($questions) > 100) {
                        throw new RuntimeException(
                            'Tệp có hơn 100 câu hỏi. Vui lòng chia thành nhiều tệp nhỏ.'
                        );
                    }
// Phân tích loại câu hỏi, độ khó và rubric bằng AI.
[$questions, $aiNotice] = $phanTichService->analyzeQuestions(
    $questions
);
                } catch (Throwable $e) {
                    $error = 'Không thể xử lý tệp: ' . $e->getMessage();
                    $questions = [];
                }
            }
        }

        elseif ($action === 'save') {
            $submittedQuestions = $_POST['questions'] ?? [];
            $selected = $_POST['selected'] ?? [];

            if (!is_array($submittedQuestions) || !is_array($selected) || !$selected) {
                $error = 'Em chưa chọn câu hỏi nào để lưu.';
            } else {
                try {
                    $service = new CauHoiController();

$result = $service->luuDanhSachNhap(
    $submittedQuestions,
    $selected,
    $user
);

$redirectUrl = 'danh_sach_cau_hoi.php?status=imported'
    . '&count=' . (int)$result['saved']
    . '&rejected=' . (int)$result['rejected'];

header('Location: ' . $redirectUrl);
exit;
                } catch (Throwable $e) {
                    $error = 'Không thể lưu câu hỏi: ' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhập câu hỏi từ tệp - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/nhap_cau_hoi_tu_file.css">
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="main-content">

        <div class="container-fluid" style="max-width: 1100px;">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h3 class="fw-bold text-primary mb-1">
                        <i class="fas fa-file-import"></i>
                        Nhập câu hỏi từ tệp
                    </h3>
                    <p class="text-muted mb-0">
                        Tải tài liệu lên, xem trước và xác nhận nhập vào Bộ câu hỏi.
                    </p>
                </div>

                <a href="danh_sach_cau_hoi.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại
                </a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="card p-4 mb-4">

                <h5 class="fw-bold mb-3">
                    <span class="step-number">1</span>
                    Tải tệp tài liệu
                </h5>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" value="preview">

                    <div class="mb-3">
    <label class="form-label fw-bold">
        Chủ đề mặc định
    </label>

    <select
        name="default_topic"
        class="form-select"
        required
    >
        <option value="">-- Chọn chủ đề --</option>

        <?php foreach ($teacherTopics as $topic): ?>
            <option
                value="<?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>"
                <?= $defaultTopic === $topic ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <small class="text-muted">
        Chỉ hiển thị chủ đề thuộc chuyên môn của bạn.
        Chủ đề này được dùng khi câu hỏi trong tệp chưa có chủ đề.
    </small>
</div>

                    <div class="upload-area mb-3">
                        <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>

                        <h6 class="fw-bold">Chọn tệp cần nhập</h6>

                        <p class="text-muted mb-3">
                            Hỗ trợ PDF, DOCX, XLSX và TXT. Dung lượng tối đa 5 MB.
                        </p>

                        <input
                            type="file"
                            name="import_file"
                            class="form-control"
                            accept=".pdf,.docx,.xlsx,.txt"
                            required
                        >
                    </div>

                    <div class="alert alert-info small">
                        <strong>Lưu ý:</strong>
                        <ul class="mb-0 mt-2">
                            <li>PDF cần có văn bản có thể trích xuất; PDF scan dạng ảnh chưa hỗ trợ OCR.</li>
                            <li>Word cũ (.doc) và Excel cũ (.xls) cần chuyển sang DOCX và XLSX.</li>
                            <li>Với Excel, mỗi hàng là một câu hỏi. Trang đầu tiên cần có hàng tiêu đề.</li>
                            <li>Câu hỏi từ PDF, Word và TXT được phân tách theo số thứ tự như Câu 1:, 2., 3)...</li>
                        </ul>
                    </div>

                    <button type="submit" class="btn btn-primary fw-bold">
                        <i class="fas fa-search"></i>
                        Đọc tệp và xem trước
                    </button>

                </form>
            </div>

            <?php if ($questions): ?>

                <div class="card p-4">
<?php if ($aiNotice !== ''): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($aiNotice, ENT_QUOTES, 'UTF-8') ?>
        <br>
        Các câu hỏi vẫn có thể được chỉnh sửa và lưu thủ công.
    </div>
<?php else: ?>
    <div class="alert alert-success">
        <i class="fas fa-robot"></i>
        AI đã phân tích câu hỏi. Em hãy kiểm tra và chỉnh sửa kết quả trước khi lưu.
    </div>
<?php endif; ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <h5 class="fw-bold mb-0">
                            <span class="step-number">2</span>
                            Kiểm tra và chỉnh sửa câu hỏi
                        </h5>

                        <span class="badge bg-primary">
                            <?= count($questions) ?> câu hỏi tìm thấy
                        </span>
                    </div>

                    <div class="alert alert-warning small">
                        Hãy kiểm tra nội dung và chủ đề trước khi lưu.
                        Chỉ những câu hỏi được tích chọn mới được nhập vào hệ thống.
                    </div>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="action" value="save">

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                    onclick="selectAllQuestions(true)">
                                <i class="fas fa-check-square"></i> Chọn tất cả
                            </button>

                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    onclick="selectAllQuestions(false)">
                                Bỏ chọn tất cả
                            </button>
                        </div>

                        <?php foreach ($questions as $index => $question): ?>

                            <div class="question-card">

                                <div class="d-flex justify-content-between align-items-center mb-3">

                                    <div class="form-check">
                                        <input
                                            class="form-check-input question-checkbox"
                                            type="checkbox"
                                            name="selected[]"
                                            value="<?= $index ?>"
                                            id="question_<?= $index ?>"
                                            checked
                                        >

                                        <label class="form-check-label fw-bold"
                                               for="question_<?= $index ?>">
                                            Câu hỏi <?= $index + 1 ?>
                                        </label>
                                    </div>

                                    <span class="badge bg-light text-dark">
                                        #<?= $index + 1 ?>
                                    </span>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        Nội dung câu hỏi
                                    </label>

                                    <textarea
                                        name="questions[<?= $index ?>][content]"
                                        class="form-control"
                                        rows="4"
                                        required
                                    ><?= htmlspecialchars($question['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Chủ đề</label>

                                        <input
                                            type="text"
                                            name="questions[<?= $index ?>][topic]"
                                            class="form-control"
                                            value="<?= htmlspecialchars($question['topic'], ENT_QUOTES, 'UTF-8') ?>"
                                            placeholder="Nhập chủ đề"
                                            required
                                        >
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-bold">Loại câu hỏi</label>

                                        <select
                                            name="questions[<?= $index ?>][type]"
                                            class="form-select"
                                        >
                                            <option value="essay"
                                                <?= $question['type'] === 'essay' ? 'selected' : '' ?>>
                                                Tự luận
                                            </option>

                                            <option value="code"
                                                <?= $question['type'] === 'code' ? 'selected' : '' ?>>
                                                Lập trình
                                            </option>

                                            <option value="multiple_choice"
                                                <?= $question['type'] === 'multiple_choice' ? 'selected' : '' ?>>
                                                Trắc nghiệm
                                            </option>
                                        </select>
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-bold">Độ khó</label>

                                        <?php
$difficultyLabels = [
    1 => 'Rất dễ',
    2 => 'Dễ',
    3 => 'Trung bình',
    4 => 'Khó',
    5 => 'Rất khó',
];
?>

<select
    name="questions[<?= $index ?>][difficulty]"
    class="form-select"
>
    <?php for ($level = 1; $level <= 5; $level++): ?>
        <option value="<?= $level ?>"
            <?= (int)$question['difficulty'] === $level ? 'selected' : '' ?>>
            <?= $level ?> - <?= $difficultyLabels[$level] ?>
        </option>
    <?php endfor; ?>
</select>
                                    </div>

                                </div>

                                <div>
                                    <label class="form-label fw-bold">
                                        Tiêu chí chấm điểm (Rubric)
                                    </label>

                                    <textarea
                                        name="questions[<?= $index ?>][rubric]"
                                        class="form-control"
                                        rows="2"
                                        placeholder="Có thể để trống"
                                    ><?= htmlspecialchars($question['rubric'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                            </div>

                        <?php endforeach; ?>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">

                            <a href="nhap_cau_hoi_tu_file.php"
                               class="btn btn-outline-secondary">
                                <i class="fas fa-redo"></i>
                                Nhập tệp khác
                            </a>

                            <button type="submit"
                                    class="btn btn-success fw-bold"
                                    onclick="return confirm('Xác nhận lưu các câu hỏi đã chọn vào Bộ câu hỏi?')">
                                <i class="fas fa-save"></i>
                                Xác nhận lưu câu hỏi
                            </button>

                        </div>

                    </form>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<script src="../assets/js/nhap_cau_hoi_tu_file.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
