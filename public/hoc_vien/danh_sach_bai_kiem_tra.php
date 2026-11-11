<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require('student');

$repo = new CauHoiRepository();
$questions = $repo->layTatCa();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Danh sách Bài kiểm tra</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; }
        .question-card { background: white; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 15px; transition: 0.2s; }
        .question-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
    </style>
</head>
<body>
    <div class="container mt-5 mb-5" style="max-width: 900px;">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
        <h3 class="mb-4">Bài kiểm tra đang mở</h3>
        
        <?php if (empty($questions)): ?>
            <div class="alert alert-info text-center">Hiện chưa có bài kiểm tra nào.</div>
        <?php else: ?>
            <?php foreach ($questions as $q): ?>
                <div class="question-card">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="badge bg-primary"><?= htmlspecialchars($q['topic']) ?> (Độ khó: <?= $q['difficulty'] ?>/5)</span>
                        
                        <?php if (!empty($q['deadline'])): ?>
                            <?php if (strtotime($q['deadline']) < time()): ?>
                                <span class="badge bg-danger">Đã hết hạn</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Hạn: <?= date('d/m/Y H:i', strtotime($q['deadline'])) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="fs-5 text-dark my-3"><?= nl2br(htmlspecialchars($q['content'])) ?></div>
                    
                    <?php if (!empty($q['deadline']) && strtotime($q['deadline']) < time()): ?>
                        <button class="btn btn-secondary" disabled>Đã đóng</button>
                    <?php else: ?>
                        <a href="lam_bai.php?id=<?= $q['id'] ?>" class="btn btn-primary">Làm bài ngay</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>