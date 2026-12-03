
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

// Gom lịch sử làm bài theo chủ đề
$groupedHistory = [];

foreach ($history as $h) {
    $topic = trim($h['topic'] ?? '');

    if ($topic === '') {
        $topic = 'Chủ đề chưa phân loại';
    }

    if (!isset($groupedHistory[$topic])) {
        $groupedHistory[$topic] = [];
    }

    $groupedHistory[$topic][] = $h;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử làm bài - Edura AI</title>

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
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .topic-header {
            width: 100%;
            padding: 20px 24px;
            background: #fff;
            border: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-align: left;
            gap: 15px;
        }

        .topic-header:hover {
            background: #f8faff;
        }

        .topic-icon {
            width: 50px;
            height: 50px;
            min-width: 50px;
            border-radius: 13px;
            background: #e0e7ff;
            color: #4338ca;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 22px;
        }

        .topic-name {
            font-size: 18px;
            font-weight: 700;
            margin: 0;
            color: #212529;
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

        .table thead th {
            white-space: nowrap;
            font-size: 14px;
        }

        .table tbody td {
            vertical-align: middle;
            white-space: nowrap;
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

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                    <h3 class="mb-4 fw-bold">
                        <i class="fas fa-history text-primary me-2"></i>
                        Lịch sử làm bài của bạn
                    </h3>

                    <?php if (empty($groupedHistory)): ?>

                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <h5>Bạn chưa làm bài kiểm tra nào.</h5>
                            <p class="text-muted mb-0">
                                Lịch sử làm bài của bạn sẽ xuất hiện tại đây.
                            </p>
                        </div>

                    <?php else: ?>

                        <div class="d-flex flex-column gap-3">

                            <?php $index = 0; ?>

                            <?php foreach ($groupedHistory as $topic => $topicHistory): ?>

                                <?php
                                    $index++;
                                    $collapseId = 'historyCollapse' . $index;
                                    $headingId = 'historyHeading' . $index;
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
                                                    Nhấn để xem lịch sử làm bài
                                                </small>
                                            </div>

                                        </div>

                                        <div class="d-flex align-items-center gap-3">

                                            <span class="topic-count">
                                                <?= count($topicHistory) ?> bài đã nộp
                                            </span>

                                            <i class="fas fa-chevron-down topic-arrow"></i>

                                        </div>
                                    </button>

                                    <!-- Bảng lịch sử bên trong chủ đề -->
                                    <div
                                        id="<?= $collapseId ?>"
                                        class="collapse"
                                        aria-labelledby="<?= $headingId ?>"
                                    >
                                        <div class="card-body border-top p-3 p-md-4">

                                            <div class="table-responsive">

                                                <table class="table table-hover align-middle mb-0">

                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Mã bài</th>
                                                            <th>Chủ đề</th>
                                                            <th>Lớp</th>
                                                            <th>Ngày nộp</th>
                                                            <th>Trạng thái</th>
                                                            <th>Hành động</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>

                                                        <?php foreach ($topicHistory as $h): ?>

                                                            <tr>

                                                                <td>
                                                                    <strong>
                                                                        #<?= (int)$h['id'] ?>
                                                                    </strong>
                                                                </td>

                                                                <td>
                                                                    <?= htmlspecialchars($h['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                                </td>

                                                                <td>
                                                                    <?php if (!empty($h['class_name'])): ?>

                                                                        <span class="badge bg-secondary">
                                                                            <?= htmlspecialchars($h['class_name'], ENT_QUOTES, 'UTF-8') ?>
                                                                        </span>

                                                                    <?php else: ?>

                                                                        <span class="text-muted fst-italic">
                                                                            Chưa xếp lớp
                                                                        </span>

                                                                    <?php endif; ?>
                                                                </td>

                                                                <td>
                                                                    <?= !empty($h['submitted_at'])
                                                                        ? date('d/m/Y H:i', strtotime($h['submitted_at']))
                                                                        : '—' ?>
                                                                </td>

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
                                                                            Đã công bố:
                                                                            <?= htmlspecialchars((string)$h['score'], ENT_QUOTES, 'UTF-8') ?>/10
                                                                        </span>

                                                                    <?php elseif (
                                                                        isset($h['score']) &&
                                                                        $h['score'] !== null
                                                                    ): ?>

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
                                                                    <a
                                                                        href="ket_qua.php?id=<?= (int)$h['id'] ?>"
                                                                        class="btn btn-sm btn-outline-primary"
                                                                    >
                                                                        <i class="fas fa-eye me-1"></i>
                                                                        Xem chi tiết
                                                                    </a>
                                                                </td>

                                                            </tr>

                                                        <?php endforeach; ?>

                                                    </tbody>

                                                </table>

                                            </div>

                                        </div>
                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
