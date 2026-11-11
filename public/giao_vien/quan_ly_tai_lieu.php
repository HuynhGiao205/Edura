<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';
// Xử lý thêm tài liệu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    if ($title && $topic && $content) {
        $stmt = getDB()->prepare("INSERT INTO learning_materials (title, content, source_type, topic) VALUES (?, ?, 'rubric', ?)");
        $stmt->execute([$title, $content, $topic]);
        $message = 'Đã thêm tài liệu Rubric thành công!';
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin.';
    }
}

// Lấy danh sách tài liệu
$materials = getDB()->query("SELECT * FROM learning_materials ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Tài liệu RAG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
        <div class="row">
            <div class="col-md-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="mb-3">Thêm Tài liệu chấm điểm (Rubric)</h4>
                        <?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Chủ đề (Phải khớp với câu hỏi)</label>
                                <input type="text" name="topic" class="form-control" required placeholder="VD: Lập trình">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tên tài liệu</label>
                                <input type="text" name="title" class="form-control" required placeholder="VD: Rubric chấm môn Lập trình">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nội dung tiêu chí</label>
                                <textarea name="content" class="form-control" rows="4" required placeholder="1) Đúng thuật toán (4đ)..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Thêm Tài liệu</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="mb-3">Kho tài liệu hiện có</h4>
                        <ul class="list-group">
                            <?php foreach ($materials as $m): ?>
                                <li class="list-group-item">
                                    <h6 class="fw-bold text-primary mb-1">[<?= htmlspecialchars($m['topic']) ?>] - <?= htmlspecialchars($m['title']) ?></h6>
                                    <p class="mb-0 text-muted small"><?= nl2br(htmlspecialchars(mb_substr($m['content'], 0, 100))) ?>...</p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>