
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require('student');

$repo = new CauHoiRepository();
$questions = $repo->layTatCa();

// Gom các bài kiểm tra theo chủ đề
$groupedQuestions = [];

foreach ($questions as $q) {
    $topic = trim($q['topic'] ?? '');

    if ($topic === '') {
        $topic = 'Chủ đề chưa phân loại';
    }

    if (!isset($groupedQuestions[$topic])) {
        $groupedQuestions[$topic] = [];
    }

    $groupedQuestions[$topic][] = $q;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phòng thi trực tuyến - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f6f9;
            font-family: 'Segoe UI', sans-serif;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }

        .wrapper {
            display: flex;
            width: 100%;
            min-height: calc(100vh - 64px);
        }

        .main-content {
            width: 100%;
            padding: 40px;
            overflow-x: auto;
        }

        .topic-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: all 0.25s ease;
        }

        .topic-card:hover {
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        .topic-header {
            width: 100%;
            padding: 22px 24px;
            border: none;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-align: left;
            gap: 15px;
        }

        .topic-header:hover {
            background: #f8faff;
        }

        .topic-icon {
            width: 52px;
            height: 52px;
            min-width: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e0e7ff;
            color: #4338ca;
            font-size: 23px;
        }

        .topic-name {
            font-size: 18px;
            font-weight: 700;
            color: #212529;
            margin: 0;
        }

        .topic-count {
            background: #e0e7ff;
            color: #4338ca;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .topic-arrow {
            color: #64748b;
            transition: transform 0.25s ease;
        }

        .topic-header[aria-expanded="true"] .topic-arrow {
            transform: rotate(180deg);
        }

        .exam-item {
            background: #fff;
            border: 1px solid #edf0f5;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .exam-item:hover {
            border-color: #c7d2fe;
        }

        .exam-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .bg-soft-primary {
            background: #e0e7ff;
            color: #4338ca;
        }

        .bg-soft-danger {
            background: #ffe4e6;
            color: #be123c;
        }

        .bg-soft-warning {
            background: #fef3c7;
            color: #b45309;
        }

        .exam-title {
            font-size: 15px;
            font-weight: 700;
            color: #343a40;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px 15px;
            }

            .topic-header {
                padding: 16px;
            }

            .topic-name {
                font-size: 16px;
            }
        }
    </style>
</head>

<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <div class="main-content">

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="m-0 fw-bold text-primary">
                    <i class="fas fa-laptop-code me-2"></i>
                    Phòng thi trực tuyến
                </h4>
            </div>

            <?php if (empty($groupedQuestions)): ?>

                <div class="alert alert-info text-center py-5 shadow-sm">
                    <i class="fas fa-inbox fa-3x mb-3 text-muted"></i>
                    <h5>Hiện chưa có bài kiểm tra nào.</h5>
                </div>

            <?php else: ?>

                <div class="d-flex flex-column gap-3">

                    <?php $index = 0; ?>

                    <?php foreach ($groupedQuestions as $topic => $topicQuestions): ?>

                        <?php
                            $index++;

                            $collapseId = 'topicCollapse' . $index;
                            $headingId = 'topicHeading' . $index;
                        ?>

                        <div class="card topic-card">

                            <!-- Tiêu đề chủ đề -->
                            <button
                                class="topic-header collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= $collapseId ?>"
                                aria-expanded="false"
                                aria-controls="<?= $collapseId ?>"
                                id="<?= $headingId ?>"
                            >
                                <div class="d-flex align-items-center gap-3">

                                    <div class="topic-icon">
                                        <i class="fas fa-book-open"></i>
                                    </div>

                                    <div>
                                        <h5 class="topic-name">
                                            <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
                                        </h5>

                                        <small class="text-muted">
                                            Nhấn để xem các bài kiểm tra
                                        </small>
                                    </div>

                                </div>

                                <div class="d-flex align-items-center gap-3">

                                    <span class="topic-count">
                                        <?= count($topicQuestions) ?> bài kiểm tra
                                    </span>

                                    <i class="fas fa-chevron-down topic-arrow"></i>

                                </div>
                            </button>

                            <!-- Danh sách bài kiểm tra thuộc chủ đề -->
                            <div
                                id="<?= $collapseId ?>"
                                class="collapse"
                                aria-labelledby="<?= $headingId ?>"
                            >
                                <div class="card-body bg-light border-top p-4">

                                    <div class="row g-3">

                                        <?php foreach ($topicQuestions as $q): ?>

                                            <?php
                                                $isExpired = (
                                                    !empty($q['deadline']) &&
                                                    strtotime($q['deadline']) < time()
                                                );

                                                $isNearDeadline = false;

                                                if (!$isExpired && !empty($q['deadline'])) {
                                                    $timeLeft = strtotime($q['deadline']) - time();

                                                    if ($timeLeft < 86400) {
                                                        $isNearDeadline = true;
                                                    }
                                                }

                                                $cardClass = $isExpired
                                                    ? 'bg-soft-danger'
                                                    : ($isNearDeadline
                                                        ? 'bg-soft-warning'
                                                        : 'bg-soft-primary');

                                                $icon = $isExpired
                                                    ? 'fa-lock'
                                                    : ($isNearDeadline
                                                        ? 'fa-hourglass-half'
                                                        : 'fa-file-alt');

                                                $typeName = 'Tự luận';
                                                $typeBadge = 'bg-info text-dark';

                                                if (($q['type'] ?? '') === 'code') {
                                                    $typeName = 'Viết Code';
                                                    $typeBadge = 'bg-dark';
                                                } elseif (($q['type'] ?? '') === 'multiple_choice') {
                                                    $typeName = 'Trắc nghiệm';
                                                    $typeBadge = 'bg-warning text-dark';
                                                }
                                            ?>

                                            <div class="col-md-6 col-xl-4">

                                                <div class="exam-item">

                                                    <div class="d-flex align-items-center gap-3 mb-3">

                                                        <div class="exam-icon <?= $cardClass ?>">
                                                            <i class="fas <?= $icon ?>"></i>
                                                        </div>

                                                        <div class="d-flex flex-column gap-1">

                                                            <?php if ($isExpired): ?>
                                                                <span class="badge bg-danger">Đã đóng</span>
                                                            <?php elseif ($isNearDeadline): ?>
                                                                <span class="badge bg-warning text-dark">Sắp hết hạn</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success">Đang mở</span>
                                                            <?php endif; ?>

                                                            <span class="badge <?= $typeBadge ?>">
                                                                <?= $typeName ?>
                                                            </span>

                                                        </div>

                                                    </div>

                                                    <div class="exam-title mb-3">
                                                        <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
                                                    </div>

                                                    <?php if (!empty($q['deadline'])): ?>

                                                        <div class="text-danger small fw-bold bg-danger bg-opacity-10 p-2 rounded mb-3">
                                                            <i class="far fa-clock me-1"></i>
                                                            Hạn chót:
                                                            <?= date('d/m/Y H:i', strtotime($q['deadline'])) ?>
                                                        </div>

                                                    <?php else: ?>

                                                        <div class="text-success small fw-bold bg-success bg-opacity-10 p-2 rounded mb-3">
                                                            <i class="fas fa-infinity me-1"></i>
                                                            Không giới hạn thời gian
                                                        </div>

                                                    <?php endif; ?>

                                                    <?php if ($isExpired): ?>

                                                        <button
                                                            class="btn btn-secondary w-100 fw-bold"
                                                            disabled
                                                        >
                                                            Đã hết hạn
                                                        </button>

                                                    <?php else: ?>

                                                        <a
                                                            href="lam_bai.php?id=<?= (int)$q['id'] ?>"
                                                            class="btn btn-primary w-100 fw-bold"
                                                            onclick="return confirm('Lưu ý: Khi bấm vào làm bài, bạn không được phép chuyển tab. Bạn đã sẵn sàng?');"
                                                        >
                                                            Vào thi ngay
                                                            <i class="fas fa-arrow-right ms-1"></i>
                                                        </a>

                                                    <?php endif; ?>

                                                </div>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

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
