<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $repo = new CauHoiRepository();
    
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
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Câu hỏi mới</title>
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
    </div>
</body>
</html>