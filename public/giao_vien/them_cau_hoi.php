<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

// Lấy danh sách các chủ đề đã có trong Database
$existingTopics = getDB()->query("
    SELECT DISTINCT topic FROM questions WHERE topic IS NOT NULL AND topic != ''
    UNION 
    SELECT DISTINCT topic FROM learning_materials WHERE topic IS NOT NULL AND topic != ''
")->fetchAll(PDO::FETCH_COLUMN);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $repo = new CauHoiRepository();
    
    // XỬ LÝ UPLOAD FILE
    $attachmentName = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['attachment']['tmp_name'];
        $fileName = $_FILES['attachment']['name'];
        $fileSize = $_FILES['attachment']['size'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $allowedExtensions = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip', 'rar', 'txt'];
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            $error = 'Định dạng file không hợp lệ. Chỉ chấp nhận PDF, Word, Ảnh, ZIP, TXT.';
        } elseif ($fileSize > 5 * 1024 * 1024) {
            $error = 'Kích thước file quá lớn. Vui lòng chọn file dưới 5MB.';
        } else {
            $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $fileName);
            $uploadFileDir = __DIR__ . '/../uploads/';
            
            if (move_uploaded_file($fileTmpPath, $uploadFileDir . $newFileName)) {
                $attachmentName = $newFileName;
            } else {
                $error = 'Có lỗi xảy ra khi lưu file.';
            }
        }
    }

    if (empty($error)) {
        $data = [
            'content' => trim($_POST['content'] ?? ''),
            'type' => $_POST['type'] ?? 'essay',
            'topic' => trim($_POST['topic'] ?? ''),
            'difficulty' => (int)($_POST['difficulty'] ?? 1),
            'rubric' => trim($_POST['rubric'] ?? ''),
            'deadline' => !empty($_POST['deadline']) ? date('Y-m-d H:i:s', strtotime($_POST['deadline'])) : null,
            'duration' => !empty($_POST['duration']) ? (int)$_POST['duration'] : null,
            'correct_answer' => null,
            'options' => null,
            'attachment' => $attachmentName,
            'created_by' => Auth::user()['id']
        ];

        if (empty($data['content']) || empty($data['topic'])) {
            $error = 'Vui lòng nhập đầy đủ nội dung và chủ đề.';
        } else {
            $repo->taoMoi($data);
            header('Location: danh_sach_cau_hoi.php?status=created');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Câu hỏi mới - Edura AI</title>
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
                <h3 class="fw-bold mb-4 text-primary"><i class="fas fa-plus-circle"></i> Thêm Câu hỏi mới</h3>
                
                <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Chủ đề (Topic)</label>
                        <input type="text" name="topic" class="form-control" list="topic-list" placeholder="Nhập hoặc chọn chủ đề..." required>
                        <datalist id="topic-list">
                            <?php foreach ($existingTopics as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>">
                            <?php endforeach; ?>
                            <option value="Lập trình">
                            <option value="Cơ sở dữ liệu">
                            <option value="Mạng máy tính">
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Nội dung câu hỏi</label>
                        <textarea name="content" class="form-control" rows="4" placeholder="Nhập đề bài cho học viên..." required></textarea>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded border">
                        <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Tệp đính kèm (Không bắt buộc)</label>
                        <input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.zip,.rar,.txt">
                        <small class="text-muted">Hỗ trợ: PDF, Word, Ảnh, ZIP, TXT. Dung lượng tối đa 5MB.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Loại câu hỏi</label>
                            <select name="type" class="form-select">
                                <option value="essay">📝 Tự luận</option>
                                <option value="code">💻 Viết Code</option>
                                <option value="multiple_choice">🔘 Trắc nghiệm</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Độ khó</label>
                            <select name="difficulty" class="form-select">
                                <option value="1">1 - Rất dễ</option>
                                <option value="2">2 - Dễ</option>
                                <option value="3" selected>3 - Trung bình</option>
                                <option value="4">4 - Khó</option>
                                <option value="5">5 - Rất khó</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Hạn chót nộp bài (Không bắt buộc)</label>
                            <input type="datetime-local" name="deadline" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Thời gian làm bài (Phút)</label>
                            <input type="number" name="duration" class="form-control" placeholder="VD: 15 (Không bắt buộc)">
                            <small class="text-muted">Để trống nếu không giới hạn.</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-primary">Tiêu chí chấm điểm (Rubric)</label>
                        <textarea name="rubric" class="form-control" rows="4" placeholder="VD: 1) Đúng thuật toán (4đ); 2) Code sạch (2đ); 3) ..."></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="danh_sach_cau_hoi.php" class="btn btn-secondary w-50 py-2 fw-bold">Hủy</a>
                        <button type="submit" class="btn btn-primary w-50 py-2 fw-bold"><i class="fas fa-save"></i> Lưu Câu hỏi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>