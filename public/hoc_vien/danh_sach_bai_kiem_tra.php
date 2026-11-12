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
<<<<<<< HEAD
    <title>Danh sách Bài kiểm tra - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; }
        .exam-card {
            border: none;
            border-radius: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .exam-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .exam-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }
        .bg-soft-primary { background: #e0e7ff; color: #4338ca; }
        .bg-soft-danger { background: #ffe4e6; color: #be123c; }
        .bg-soft-warning { background: #fef3c7; color: #b45309; }
    </style>
</head>
<body>
    <div class="container mt-5 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <a href="../trang_chu.php" class="text-decoration-none"><i class="fas fa-arrow-left"></i> Về Trang chủ</a>
            <h4 class="m-0 fw-bold text-primary">Phòng thi trực tuyến</h4>
        </div>
        
        <?php if (empty($questions)): ?>
            <div class="alert alert-info text-center py-5 shadow-sm">
                <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                <h5>Hiện chưa có bài kiểm tra nào.</h5>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($questions as $q): ?>
                    <?php 
                        // Kiểm tra trạng thái hạn chót
                        $isExpired = (!empty($q['deadline']) && strtotime($q['deadline']) < time());
                        $isNearDeadline = false;
                        
                        if (!$isExpired && !empty($q['deadline'])) {
                            $timeLeft = strtotime($q['deadline']) - time();
                            if ($timeLeft < 86400) { $isNearDeadline = true; }
                        }
                        
                        $cardClass = $isExpired ? 'bg-soft-danger' : ($isNearDeadline ? 'bg-soft-warning' : 'bg-soft-primary');
                        $icon = $isExpired ? 'fa-lock' : ($isNearDeadline ? 'fa-hourglass-half' : 'fa-file-alt');

                        // Xử lý tên loại câu hỏi
                        $typeName = 'Tự luận';
                        $typeBadge = 'bg-info text-dark';
                        if ($q['type'] === 'code') {
                            $typeName = 'Viết Code';
                            $typeBadge = 'bg-dark';
                        } elseif ($q['type'] === 'multiple_choice') {
                            $typeName = 'Trắc nghiệm';
                            $typeBadge = 'bg-warning text-dark';
                        }
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card exam-card">
                            <div class="card-body p-4 text-center">
                                <div class="exam-icon <?= $cardClass ?> mx-auto">
                                    <i class="fas <?= $icon ?>"></i>
                                </div>
                                
                                <div class="mb-2 d-flex justify-content-center gap-2">
                                    <!-- Hiển thị trạng thái mở/đóng -->
                                    <?php if ($isExpired): ?>
                                        <span class="badge bg-danger">Đã đóng</span>
                                    <?php elseif ($isNearDeadline): ?>
                                        <span class="badge bg-warning text-dark">Sắp hết hạn</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Đang mở</span>
                                    <?php endif; ?>

                                    <!-- Hiển thị loại câu hỏi (MỚI) -->
                                    <span class="badge <?= $typeBadge ?>"><?= $typeName ?></span>
                                </div>

                                <h4 class="fw-bold text-dark mb-3"><?= htmlspecialchars($q['topic']) ?></h4>
                                
                                <?php if (!empty($q['deadline'])): ?>
                                    <div class="mt-2 text-danger small fw-bold bg-danger bg-opacity-10 py-2 rounded">
                                        <i class="far fa-clock"></i> Hạn chót: <?= date('d/m/Y H:i', strtotime($q['deadline'])) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-2 text-success small fw-bold bg-success bg-opacity-10 py-2 rounded">
                                        <i class="fas fa-infinity"></i> Không giới hạn thời gian
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0 p-4 pt-0">
                                <?php if ($isExpired): ?>
                                    <button class="btn btn-secondary w-100 fw-bold" disabled>Đã hết hạn</button>
                                <?php else: ?>
                                    <a href="lam_bai.php?id=<?= $q['id'] ?>" class="btn btn-primary w-100 fw-bold py-2" onclick="return confirm('Lưu ý: Khi bấm vào làm bài, bạn không được phép chuyển tab. Bạn đã sẵn sàng?');">
                                        Vào thi ngay <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
=======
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
>>>>>>> origin/main
        <?php endif; ?>
    </div>
</body>
</html>