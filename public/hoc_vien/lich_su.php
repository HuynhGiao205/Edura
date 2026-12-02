<?php
// Chặn trình duyệt lưu cache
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
    <title>Lịch sử làm bài - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h3 class="mb-4 fw-bold">Lịch sử làm bài của bạn</h3>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã bài</th>
                                    <th>Chủ đề</th>
                                    <th>Lớp</th> <!-- Đã thêm cột Lớp -->
                                    <th>Ngày nộp</th>
                                    <th>Trạng thái</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                    <tr><td colspan="6" class="text-center py-4">Bạn chưa làm bài kiểm tra nào.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($history as $h): ?>
                                        <tr>
                                            <td>#<?= $h['id'] ?></td>
                                            <td><?= htmlspecialchars($h['topic']) ?></td>
                                            <!-- Hiển thị tên Lớp -->
                                            <td>
                                                <?php if (!empty($h['class_name'])): ?>
                                                    <span class="badge bg-secondary"><?= htmlspecialchars($h['class_name']) ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted fst-italic">Chưa xếp lớp</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($h['submitted_at'])) ?></td>
                                            <td>
                                                <?php if (
    !empty($h['answer_text']) &&
    strpos($h['answer_text'], 'BÀI THI BỊ HỦY') !== false
): ?>

    <span class="badge bg-danger">
        <i class="fas fa-ban me-1"></i>
        Đã hủy
    </span>

<?php elseif (
    isset($h['score']) &&
    $h['score'] !== null &&
    (int)($h['is_published'] ?? 0) === 1
): ?>

    <span class="badge bg-success">
        Đã công bố: <?= htmlspecialchars($h['score']) ?>/10
    </span>

<?php elseif (isset($h['score']) && $h['score'] !== null): ?>

    <span class="badge bg-info text-dark">
        Đang chờ công bố
    </span>

<?php else: ?>

    <span class="badge bg-warning text-dark">
        Chờ chấm điểm
    </span>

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
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>