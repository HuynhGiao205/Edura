<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Không có quyền truy cập.");
}

$repo = new CauHoiRepository();
$id = (int)($_GET['id'] ?? 0);
$question = $repo->timTheoId($id);

if (!$question) {
    die("Không tìm thấy câu hỏi.");
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Xử lý upload file mới (nếu có)
    $attachmentName = $question['attachment']; // Giữ lại file cũ nếu không up mới
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['attachment']['name']);
        $uploadFileDir = __DIR__ . '/../uploads/';
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $uploadFileDir . $fileName)) {
            $attachmentName = $fileName;
        }
    }

    $data = [
        'content' => trim($_POST['content']),
        'type' => $_POST['type'],
        'topic' => trim($_POST['topic']),
        'difficulty' => (int)$_POST['difficulty'],
        'rubric' => trim($_POST['rubric']),
        'deadline' => !empty($_POST['deadline']) ? date('Y-m-d H:i:s', strtotime($_POST['deadline'])) : null,
        'attachment' => $attachmentName
    ];

    $repo->capNhat($id, $data);
    header('Location: danh_sach_cau_hoi.php?status=updated');
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sửa Câu hỏi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5" style="max-width: 800px;">
        <a href="danh_sach_cau_hoi.php" class="text-decoration-none mb-3 d-inline-block">← Quay lại danh sách</a>
        
        <div class="card shadow-sm border-0 p-4">
            <h3 class="fw-bold mb-4 text-warning"><i class="fas fa-edit"></i> Sửa Câu hỏi #<?= $id ?></h3>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label fw-bold">Chủ đề</label>
                    <input type="text" name="topic" class="form-control" value="<?= htmlspecialchars($question['topic']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Nội dung câu hỏi</label>
                    <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($question['content']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Tệp đính kèm hiện tại</label>
                    <?php if (!empty($question['attachment'])): ?>
                        <div class="mb-2"><a href="../uploads/<?= $question['attachment'] ?>" target="_blank"><?= $question['attachment'] ?></a></div>
                    <?php else: ?>
                        <div class="mb-2 text-muted">Chưa có tệp nào.</div>
                    <?php endif; ?>
                    <input type="file" name="attachment" class="form-control">
                    <small class="text-muted">Tải lên tệp mới nếu muốn thay thế tệp cũ.</small>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Loại câu hỏi</label>
                        <select name="type" class="form-select">
                            <option value="essay" <?= $question['type'] == 'essay' ? 'selected' : '' ?>>Tự luận</option>
                            <option value="code" <?= $question['type'] == 'code' ? 'selected' : '' ?>>Viết Code</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Độ khó (1-5)</label>
                        <input type="number" name="difficulty" class="form-control" min="1" max="5" value="<?= $question['difficulty'] ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Hạn chót (Để trống nếu không giới hạn)</label>
                    <input type="datetime-local" name="deadline" class="form-control" value="<?= !empty($question['deadline']) ? date('Y-m-d\TH:i', strtotime($question['deadline'])) : '' ?>">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold text-primary">Tiêu chí chấm điểm (Rubric)</label>
                    <textarea name="rubric" class="form-control" rows="4"><?= htmlspecialchars($question['rubric']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-warning w-100 py-2 fw-bold text-dark">Lưu Thay Đổi</button>
            </form>
        </div>
    </div>
</body>
</html>