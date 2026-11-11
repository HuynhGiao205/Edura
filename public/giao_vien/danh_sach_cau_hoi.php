<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$repo = new CauHoiRepository();
$questions = $repo->layTatCa();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Câu hỏi</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 20px; margin-bottom: 20px; }
        h1 { margin: 0; color: #333; font-size: 24px; }
        .btn-add { background: #48bb78; color: white; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; }
        .btn-add:hover { background: #38a169; }
        .btn-back { text-decoration: none; color: #667eea; font-weight: bold; display: inline-block; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #555; font-weight: 600; }
        .topic { background: #e2e8f0; padding: 4px 8px; border-radius: 4px; font-size: 13px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="container">
        <a href="../trang_chu.php" class="btn-back">← Về Trang chủ</a>
        <div class="header">
            <h1>Danh sách Câu hỏi</h1>
            <a href="them_cau_hoi.php" class="btn-add">+ Thêm Câu hỏi mới</a>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nội dung câu hỏi</th>
                    <th>Chủ đề</th>
                    <th>Loại</th>
                    <th>Người tạo</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($questions)): ?>
                    <tr><td colspan="5" style="text-align:center;">Chưa có câu hỏi nào. Hãy tạo mới!</td></tr>
                <?php else: ?>
                    <?php foreach ($questions as $q): ?>
                        <tr>
                            <td>#<?= $q['id'] ?></td>
                            <td><?= nl2br(htmlspecialchars(mb_substr($q['content'], 0, 100))) ?>...</td>
                            <td><span class="topic"><?= htmlspecialchars($q['topic']) ?></span></td>
                            <td><?= htmlspecialchars($q['type']) ?></td>
                            <td><?= htmlspecialchars($q['author_name'] ?? 'N/A') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>