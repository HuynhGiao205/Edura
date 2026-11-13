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
    <title>Phòng thi trực tuyến - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
        .exam-card {
            border: none; border-radius: 16px; transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); height: 100%; display: flex; flex-direction: column;
        }
        .exam-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .exam-icon { width: 60px; height: 60px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 20px; }
        .bg-soft-primary { background: #e0e7ff; color: #4338ca; }
        .bg-soft-danger { background: #ffe4e6; color: #be123c; }
        .bg-soft-warning { background: #fef3c7; color: #b45309; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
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
                            $isExpired = (!empty($q['deadline']) && strtotime($q['deadline']) < time());
                            $isNearDeadline = false;
                            
                            if (!$isExpired && !empty($q['deadline'])) {
                                $timeLeft = strtotime($q['deadline']) - time();
                                if ($timeLeft < 86400) { $isNearDeadline = true; }
                            }
                            
                            $cardClass = $isExpired ? 'bg-soft-danger' : ($isNearDeadline ? 'bg-soft-warning' : 'bg-soft-primary');
                            $icon = $isExpired ? 'fa-lock' : ($isNearDeadline ? 'fa-hourglass-half' : 'fa-file-alt');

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
                                        <?php if ($isExpired): ?>
                                            <span class="badge bg-danger">Đã đóng</span>
                                        <?php elseif ($isNearDeadline): ?>
                                            <span class="badge bg-warning text-dark">Sắp hết hạn</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Đang mở</span>
                                        <?php endif; ?>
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
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>