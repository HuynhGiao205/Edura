<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    http_response_code(403);
    exit('Không có quyền truy cập.');
}

$csrfToken = Auth::csrfToken();

$service = new CauHoiController();
$id = (int)($_GET['id'] ?? 0);
$question = $service->timTheoId($id);

if (!$question) {
    http_response_code(404);
    exit('Không tìm thấy câu hỏi.');
}

// Giảng viên chỉ được sửa câu hỏi thuộc chuyên môn của mình.
if ($user['role'] === 'teacher') {
    $topics = $service->layChuyenMonNguoiDung((int)$user['id']);

    if (!in_array(trim((string)$question['topic']), $topics, true)) {
        http_response_code(403);
        exit('Bạn không có quyền sửa câu hỏi này.');
    }
}

$existingTopics = $service->layChuDeCauHoi();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    // Xử lý upload tệp mới nếu người dùng chọn.
$attachmentName = $question['attachment'];

if (isset($_FILES['attachment'])) {
    $file = $_FILES['attachment'];

    if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowedExtensions = [
            'pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip', 'rar', 'txt'
        ];

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $message = 'Có lỗi xảy ra khi tải tệp lên.';
        } elseif ($file['size'] > 5 * 1024 * 1024 || $file['size'] <= 0) {
            $message = 'Tệp phải có dung lượng lớn hơn 0 và không vượt quá 5MB.';
        } elseif (!in_array($extension, $allowedExtensions, true)) {
            $message = 'Định dạng file không hợp lệ.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedMimes = [
                'pdf'  => ['application/pdf'],
                'doc'  => ['application/msword', 'application/x-ole-storage'],
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
                'png'  => ['image/png'],
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'zip'  => ['application/zip', 'application/x-zip-compressed'],
                'rar'  => ['application/vnd.rar', 'application/x-rar'],
                'txt'  => ['text/plain']
            ];

            if (
    !is_uploaded_file($file['tmp_name']) ||
    !is_string($mime) ||
    !in_array($mime, $allowedMimes[$extension] ?? [], true)
) {
                $message = 'Nội dung tệp không khớp với định dạng được chọn.';
            } else {
                $uploadFileDir = __DIR__ . '/../uploads/';

                if (!is_dir($uploadFileDir) && !mkdir($uploadFileDir, 0755, true)) {
                    $message = 'Không thể tạo thư mục lưu tệp.';
                } else {
                    $newFileName = bin2hex(random_bytes(16)) . '.' . $extension;

                    if (move_uploaded_file($file['tmp_name'], $uploadFileDir . $newFileName)) {
                        $attachmentName = $newFileName;
                    } else {
                        $message = 'Có lỗi xảy ra khi lưu file.';
                    }
                }
            }
        }
    }
}

    if ($message !== '') {
    // Giữ nguyên dữ liệu câu hỏi, không cập nhật khi upload thất bại.
} else {

    $data = [
        'content' => trim($_POST['content']),
        'type' => $_POST['type'],
        'topic' => trim($_POST['topic']),
        'difficulty' => (int)$_POST['difficulty'],
        'rubric' => trim($_POST['rubric']),
        'deadline' => !empty($_POST['deadline']) ? date('Y-m-d H:i:s', strtotime($_POST['deadline'])) : null,
        'duration' => !empty($_POST['duration']) ? (int)$_POST['duration'] : null,
        'max_attempts' => max(1, min(100, (int)($_POST['max_attempts'] ?? 1))),
        'attachment' => $attachmentName
    ];

    try {
    $service->capNhat($id, $data, $user);
    header('Location: danh_sach_cau_hoi.php?status=updated');
    exit;
} catch (Throwable $e) {
    $message = $e->getMessage();
}
}
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa Câu hỏi - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/sua_cau_hoi.css">
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <div class="main-content">
            <div class="card p-4" style="max-width: 800px; margin: 0 auto;">
                <h3 class="fw-bold mb-4 text-warning"><i class="fas fa-edit"></i> Sửa Câu hỏi #<?= $id ?></h3>

                <?php if ($message !== ''): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
                    <div class="mb-3">
                        <label class="form-label fw-bold">Chủ đề (Topic)</label>
                        <input type="text" name="topic" class="form-control" list="topic-list" value="<?= htmlspecialchars($question['topic']) ?>" required>
                        <datalist id="topic-list">
                            <?php foreach ($existingTopics as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Nội dung câu hỏi</label>
                        <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($question['content']) ?></textarea>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded border">
                        <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Tệp đính kèm</label>
                        <?php if (!empty($question['attachment'])): ?>
                            <div class="mb-2">
                                File hiện tại:
<a
    href="../uploads/<?= rawurlencode(basename($question['attachment'])) ?>"
    target="_blank"
    rel="noopener noreferrer"
>
    <?= htmlspecialchars(basename($question['attachment']), ENT_QUOTES, 'UTF-8') ?>
</a>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="attachment" class="form-control">
                        <small class="text-muted">Tải lên tệp mới nếu muốn thay thế tệp cũ.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Loại câu hỏi</label>
                            <select name="type" class="form-select">
                                <option value="essay" <?= $question['type'] == 'essay' ? 'selected' : '' ?>>📝 Tự luận</option>
                                <option value="code" <?= $question['type'] == 'code' ? 'selected' : '' ?>>💻 Viết Code</option>
                                <option value="multiple_choice" <?= $question['type'] == 'multiple_choice' ? 'selected' : '' ?>>🔘 Trắc nghiệm</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Độ khó</label>
                            <select name="difficulty" class="form-select">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <option value="<?= $i ?>" <?= $question['difficulty'] == $i ? 'selected' : '' ?>><?= $i ?> - <?= ['Rất dễ','Dễ','Trung bình','Khó','Rất khó'][$i-1] ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Hạn chót nộp bài</label>
        <input
            type="datetime-local"
            name="deadline"
            class="form-control"
            value="<?= !empty($question['deadline']) ? date('Y-m-d\TH:i', strtotime($question['deadline'])) : '' ?>"
        >
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Thời gian làm bài (Phút)</label>
        <input
            type="number"
            name="duration"
            min="1"
            class="form-control"
            value="<?= htmlspecialchars($question['duration'] ?? '') ?>"
            placeholder="Không giới hạn"
        >
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label fw-bold">Số lần được nộp</label>
        <input
            type="number"
            name="max_attempts"
            class="form-control"
            min="1"
            max="100"
            value="<?= (int)($question['max_attempts'] ?? 1) ?>"
            required
        >
        <small class="text-muted">Từ 1 đến 100 lần.</small>
    </div>
</div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-primary">Tiêu chí chấm điểm (Rubric)</label>
                        <textarea name="rubric" class="form-control" rows="4"><?= htmlspecialchars($question['rubric']) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="danh_sach_cau_hoi.php" class="btn btn-secondary w-50 py-2 fw-bold">Hủy</a>
                        <button type="submit" class="btn btn-warning w-50 py-2 fw-bold text-dark"><i class="fas fa-save"></i> Lưu Thay Đổi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
