<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

<<<<<<< HEAD
// Lấy danh sách các chủ đề đã có trong Database
$existingTopics = getDB()->query("
    SELECT DISTINCT topic FROM questions WHERE topic IS NOT NULL AND topic != ''
    UNION 
    SELECT DISTINCT topic FROM learning_materials WHERE topic IS NOT NULL AND topic != ''
")->fetchAll(PDO::FETCH_COLUMN);

=======
>>>>>>> origin/main
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $repo = new CauHoiRepository();
    
<<<<<<< HEAD
    // XỬ LÝ UPLOAD FILE
    $attachmentName = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['attachment']['tmp_name'];
        $fileName = $_FILES['attachment']['name'];
        $fileSize = $_FILES['attachment']['size'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        // Chỉ cho phép các định dạng an toàn
        $allowedExtensions = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip', 'rar', 'txt'];
        
        if (!in_array($fileExtension, $allowedExtensions)) {
            $error = 'Định dạng file không hợp lệ. Chỉ chấp nhận PDF, Word, Ảnh, ZIP, TXT.';
        } elseif ($fileSize > 5 * 1024 * 1024) { // Giới hạn 5MB
            $error = 'Kích thước file quá lớn. Vui lòng chọn file dưới 5MB.';
        } else {
            // Đổi tên file để tránh trùng lặp
            $newFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $fileName);
            $uploadFileDir = __DIR__ . '/../uploads/'; // Trỏ đến thư mục public/uploads
            
            if (move_uploaded_file($fileTmpPath, $uploadFileDir . $newFileName)) {
                $attachmentName = $newFileName;
            } else {
                $error = 'Có lỗi xảy ra khi lưu file. Vui lòng kiểm tra quyền ghi thư mục.';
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
            'correct_answer' => null,
            'options' => null,
            'attachment' => $attachmentName, // Lưu tên file
            'created_by' => Auth::user()['id']
        ];

        if (empty($data['content']) || empty($data['topic'])) {
            $error = 'Vui lòng nhập đầy đủ nội dung và chủ đề.';
        } else {
            // Gọi hàm tạo mới (Cần cập nhật thêm cột attachment trong file CauHoiRepository.php)
            $repo->taoMoi($data);
            header('Location: danh_sach_cau_hoi.php?status=created');
            exit;
        }
=======
    $data = [
        'content' => trim($_POST['content'] ?? ''),
        'type' => $_POST['type'] ?? 'essay',
        'topic' => trim($_POST['topic'] ?? ''),
        'difficulty' => (int)($_POST['difficulty'] ?? 1),
        'rubric' => trim($_POST['rubric'] ?? ''),
        'deadline' => !empty($_POST['deadline']) ? date('Y-m-d H:i:s', strtotime($_POST['deadline'])) : null,
        'correct_answer' => null,
        'options' => null,
        'created_by' => Auth::user()['id']
    ];

    if (empty($data['content']) || empty($data['topic'])) {
        $error = 'Vui lòng nhập đầy đủ nội dung và chủ đề.';
    } else {
        $repo->taoMoi($data);
        header('Location: danh_sach_cau_hoi.php?status=created');
        exit;
>>>>>>> origin/main
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Câu hỏi mới</title>
<<<<<<< HEAD
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
    </style>
</head>
<body>
    <div class="container mt-5 mb-5" style="max-width: 800px;">
        <a href="danh_sach_cau_hoi.php" class="text-decoration-none mb-3 d-inline-block">← Quay lại danh sách</a>
        
        <div class="card p-4">
            <h3 class="fw-bold mb-4 text-primary"><i class="fas fa-plus-circle"></i> Thêm Câu hỏi mới</h3>
            
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            
            <!-- BẮT BUỘC PHẢI CÓ enctype="multipart/form-data" ĐỂ UPLOAD FILE -->
            <form method="POST" enctype="multipart/form-data">
                
                <!-- CHỦ ĐỀ -->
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

                <!-- NỘI DUNG -->
                <div class="mb-3">
                    <label class="form-label fw-bold">Nội dung câu hỏi</label>
                    <textarea name="content" class="form-control" rows="4" placeholder="Nhập đề bài cho học viên..." required></textarea>
                </div>

                <!-- TẢI FILE ĐÍNH KÈM -->
                <div class="mb-3 p-3 bg-light rounded border">
                    <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Tệp đính kèm (Không bắt buộc)</label>
                    <input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.zip,.rar,.txt">
                    <small class="text-muted">Hỗ trợ: PDF, Word, Ảnh, ZIP, TXT. Dung lượng tối đa 5MB.</small>
                </div>

                <!-- LOẠI & ĐỘ KHÓ -->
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

                <!-- HẠN CHÓT -->
                <div class="mb-3">
                    <label class="form-label fw-bold">Hạn chót nộp bài (Không bắt buộc)</label>
                    <input type="datetime-local" name="deadline" class="form-control">
                </div>

                <!-- RUBRIC -->
                <div class="mb-4">
                    <label class="form-label fw-bold text-primary">Tiêu chí chấm điểm (Rubric)</label>
                    <textarea name="rubric" class="form-control" rows="4" placeholder="VD: 1) Đúng thuật toán (4đ); 2) Code sạch (2đ); 3) ..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold"><i class="fas fa-save"></i> Lưu Câu hỏi</button>
            </form>
        </div>
=======
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-family: inherit; }
        .form-group textarea { min-height: 120px; resize: vertical; }
        .btn-submit { background: #667eea; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .btn-submit:hover { background: #5a6fd6; }
        .error { color: #e53e3e; margin-bottom: 15px; }
        .hint { font-size: 13px; color: #666; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Thêm Câu hỏi Tự luận mới</h1>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Chủ đề (Topic)</label>
                <input type="text" name="topic" placeholder="VD: Lập trình, Cơ sở dữ liệu..." required>
            </div>
            <div class="form-group">
                <label>Nội dung câu hỏi</label>
                <textarea name="content" placeholder="Nhập đề bài cho học viên..." required></textarea>
            </div>
            <div class="form-group">
                <label>Loại câu hỏi</label>
                <select name="type">
                    <option value="essay">Tự luận</option>
                    <option value="code">Viết Code</option>
                </select>
            </div>
            <div class="form-group">
                <label>Độ khó (1-5)</label>
                <input type="number" name="difficulty" min="1" max="5" value="1">
            </div>
            <div class="form-group">
                <label>Hạn chót nộp bài (Không bắt buộc)</label>
                <input type="datetime-local" name="deadline">
                <div class="hint">Học viên sẽ không thể nộp bài sau thời gian này.</div>
            </div>
            <div class="form-group">
                <label>Tiêu chí chấm điểm (Rubric)</label>
                <textarea name="rubric" placeholder="VD: 1) Đúng thuật toán (4đ); 2) Code sạch (2đ); 3) ..."></textarea>
                <div class="hint">Tiêu chí này sẽ được AI dùng làm căn cứ để chấm điểm tự động.</div>
            </div>
            <button type="submit" class="btn-submit">Lưu Câu hỏi</button>
        </form>
>>>>>>> origin/main
    </div>
</body>
</html>