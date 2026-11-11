<?php
// Chặn trình duyệt lưu cache trang này
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/BaiNopRepository.php';

Auth::require('student');

$repo = new BaiNopRepository();
$history = $repo->layCuaHocVien(Auth::user()['id']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lịch sử làm bài</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<script>
    // Ép trình duyệt tải lại trang nếu nó được lấy từ bộ nhớ đệm (khi bấm nút Back)
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>

<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h3 class="mb-4">Lịch sử làm bài của bạn</h3>
                
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Mã bài</th>
                            <th>Chủ đề</th>
                            <th>Ngày nộp</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="5" class="text-center py-4">Bạn chưa làm bài kiểm tra nào.</td></tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td>#<?= $h['id'] ?></td>
                                    <td><?= htmlspecialchars($h['topic']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($h['submitted_at'])) ?></td>
                                    <td>
                                        <!-- Sử dụng isset() để tránh lỗi Undefined array key -->
                                        <?php if (isset($h['score']) && $h['score'] !== null): ?>
                                            <span class="badge bg-success">Đã chấm: <?= $h['score'] ?>/10</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Chờ chấm điểm</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="ket_qua.php?id=<?= $h['id'] ?>" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>