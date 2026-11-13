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

// Lấy danh sách các chủ đề đã có
$existingTopics = getDB()->query("
    SELECT DISTINCT topic FROM questions WHERE topic IS NOT NULL AND topic != ''
")->fetchAll(PDO::FETCH_COLUMN);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Xử lý upload file mới (nếu có)
    $attachmentName = $question['attachment'];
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
        'duration' => !empty($_POST['duration']) ? (int)$_POST['duration'] : null,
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
    <title>Sửa Câu hỏi - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="card p-4" style="max-width: 800px; margin: 0 auto;">
                <h3 class="fw-bold mb-4 text-warning"><i class="fas fa-edit"></i> Sửa Câu hỏi #<?= $id ?></h3>
                
                <form method="POST" enctype="multipart/form-data">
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
                                File hiện tại: <a href="../uploads/<?= $question['attachment'] ?>" target="_blank"><?= $question['attachment'] ?></a>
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Hạn chót nộp bài</label>
                            <input type="datetime-local" name="deadline" class="form-control" value="<?= !empty($question['deadline']) ? date('Y-m-d\TH:i', strtotime($question['deadline'])) : '' ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Thời gian làm bài (Phút)</label>
                            <input type="number" name="duration" class="form-control" value="<?= htmlspecialchars($question['duration'] ?? '') ?>" placeholder="Để trống nếu không giới hạn">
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
</body>
</html>