
<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/BaiNop/Controller/BaiNopController.php';

Auth::require();

$user = Auth::user();

if (($user['role'] ?? '') !== 'teacher') {
    http_response_code(403);
    die(
        "<div style='text-align:center;padding:50px;font-family:sans-serif;'>
            <h2 style='color:#dc2626;'>Lỗi 403: Không có quyền truy cập</h2>
            <p>Trang Chấm điểm chỉ dành riêng cho Giảng viên.</p>
            <a href='/Edura/public/trang_chu.php' class='btn btn-primary'>Quay lại Trang chủ</a>
        </div>"
    );
}

$csrfToken = Auth::csrfToken();
$message = $_GET['msg'] ?? '';

$controller = new BaiNopController();

$topics = $controller->layChuDeGiangVien((int)$user['id']);
$questions = $controller->layThongKeTheoChuDe($topics);
$submissions = $controller->layDanhSachTheoChuDe($topics);

/*
 * Gom thống kê các bài kiểm tra theo chủ đề.
 * Không hiển thị danh sách bài kiểm tra riêng lẻ.
 */
$topicStats = [];

foreach ($topics as $topic) {
    $topicStats[$topic] = [
        'total_valid' => 0,
        'total_graded' => 0,
        'total_unpublished' => 0
    ];
}

foreach ($questions as $question) {
    $topic = trim((string)($question['topic'] ?? ''));

    if (!isset($topicStats[$topic])) {
        continue;
    }

    $topicStats[$topic]['total_valid'] += (int)$question['total_valid'];
    $topicStats[$topic]['total_graded'] += (int)$question['total_graded'];
    $topicStats[$topic]['total_unpublished'] += (int)$question['total_unpublished'];
}

/*
 * Gom bài nộp theo chủ đề.
 */
$groupedSubmissions = [];

foreach ($topics as $topic) {
    $groupedSubmissions[$topic] = [];
}

foreach ($submissions as $submission) {
    $topic = trim((string)($submission['topic'] ?? ''));

    if (!isset($groupedSubmissions[$topic])) {
        continue;
    }

    $groupedSubmissions[$topic][] = $submission;
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Chấm điểm - Edura AI</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/quan_ly_bai_nop.css">

    <style>
        .topic-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .topic-card {
            background: #fff;
            border: 1px solid #e5eaf1;
            border-radius: 13px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
        }

        .topic-toggle {
            width: 100%;
            border: none;
            background: #fff;
            padding: 19px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            text-align: left;
            cursor: pointer;
        }

        .topic-toggle:hover {
            background: #f8fafc;
        }

        .topic-main {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
        }

        .topic-icon {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
        }

        .topic-name {
            color: #1e293b;
            font-size: 15px;
            font-weight: 750;
            margin: 0;
        }

        .topic-description {
            color: #94a3b8;
            font-size: 12px;
            margin: 4px 0 0;
        }

        .topic-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .topic-count {
            background: #f1f5f9;
            color: #475569;
            border-radius: 7px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .topic-chevron {
            color: #64748b;
            transition: transform .2s ease;
        }

        .topic-toggle[aria-expanded="true"] .topic-chevron {
            transform: rotate(180deg);
        }

        .topic-content {
            border-top: 1px solid #edf0f5;
            padding: 18px;
        }

        .topic-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .topic-summary-info {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
        }

        .topic-summary-item {
            background: #f8fafc;
            border: 1px solid #e8edf4;
            border-radius: 8px;
            padding: 7px 10px;
            font-size: 12px;
            color: #475569;
        }

        .topic-summary-item strong {
            color: #1e293b;
        }

        .btn-topic-publish {
            border: none;
            border-radius: 8px;
            padding: 9px 13px;
            background: #16a34a;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .btn-topic-publish:hover {
            background: #15803d;
            color: #fff;
        }

        .btn-topic-publish:disabled {
            opacity: .65;
            cursor: not-allowed;
        }

        .topic-publish-note {
            font-size: 12px;
            font-weight: 650;
        }

        .topic-publish-note.success {
            color: #15803d;
        }

        .topic-publish-note.warning {
            color: #b45309;
        }

        .topic-publish-note.muted {
            color: #64748b;
        }

        .topic-empty {
            text-align: center;
            padding: 28px 12px;
            color: #94a3b8;
            font-size: 13px;
        }

        .topic-empty i {
            display: block;
            font-size: 27px;
            margin-bottom: 9px;
            color: #cbd5e1;
        }

        .topic-table {
            margin-bottom: 0;
        }

        .topic-table th {
            background: #f8fafc;
            color: #64748b;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .3px;
            white-space: nowrap;
        }

        .topic-table td {
            vertical-align: middle;
            font-size: 13px;
        }

        .topic-table .action-group {
            min-width: 250px;
        }

        @media (max-width: 768px) {
            .topic-toggle {
                padding: 14px;
            }

            .topic-content {
                padding: 12px;
            }

            .topic-meta {
                gap: 7px;
            }

            .topic-summary {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div
    class="wrapper"
    id="bai-nop-config"
    data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
>

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div class="main-content">

        <!-- TIÊU ĐỀ TRANG -->
        <div class="page-header">

            <div>
                <h3 class="page-title">
                    <i class="fas fa-clipboard-check text-primary"></i>
                    Chấm điểm bài nộp
                </h3>

                <p class="page-description">
                    Quản lý, đánh giá và công bố kết quả bài nộp theo từng chủ đề.
                </p>
            </div>

            <button
                id="btn-cham-hang-loat"
                class="btn btn-ai"
                onclick="chamHangLoat()"
                <?= empty($topics) ? 'disabled' : '' ?>
            >
                <i class="fas fa-bolt me-2"></i>
                Chấm tất cả bài chưa có điểm
            </button>

        </div>

        <!-- THÔNG BÁO -->
        <?php if ($message): ?>

            <div class="alert alert-success fw-bold border-0 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <!-- CHƯA CẤU HÌNH CHUYÊN MÔN -->
        <?php if (empty($topics)): ?>

            <div class="alert alert-danger fw-bold border-0 shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Tài khoản của bạn chưa được cấu hình Bộ môn / Chuyên môn.
                Vui lòng liên hệ Admin.
            </div>

        <?php else: ?>

            <!-- DANH SÁCH CHỦ ĐỀ -->
            <div class="content-card">

                <div class="section-heading">
                    <div>
                        <h5 class="section-title">
                            <i class="fas fa-folder-open text-primary"></i>
                            Danh sách bài nộp theo chủ đề
                        </h5>

                        <p class="section-subtitle">
                            Chọn một chủ đề để xem và chấm bài nộp của sinh viên.
                        </p>
                    </div>
                </div>

                <div class="section-body" style="padding: 18px;">

                    <div class="topic-list">

                        <?php foreach ($topics as $index => $topic): ?>

                            <?php
                            $topicSubmissions = $groupedSubmissions[$topic] ?? [];
                            $stats = $topicStats[$topic] ?? [
                                'total_valid' => 0,
                                'total_graded' => 0,
                                'total_unpublished' => 0
                            ];

                            $totalValid = (int)$stats['total_valid'];
                            $totalGraded = (int)$stats['total_graded'];
                            $totalUnpublished = (int)$stats['total_unpublished'];

                            $canPublish = $totalValid > 0
                                && $totalGraded === $totalValid
                                && $totalUnpublished > 0;

                            $collapseId = 'topic-content-' . $index;
                            ?>

                            <div class="topic-card">

                                <!-- TÊN CHỦ ĐỀ -->
                                <button
                                    type="button"
                                    class="topic-toggle"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#<?= $collapseId ?>"
                                    aria-expanded="false"
                                    aria-controls="<?= $collapseId ?>"
                                >

                                    <div class="topic-main">

                                        <div class="topic-icon">
                                            <i class="fas fa-folder"></i>
                                        </div>

                                        <div>
                                            <h6 class="topic-name">
                                                <?= htmlspecialchars($topic, ENT_QUOTES, 'UTF-8') ?>
                                            </h6>

                                            <p class="topic-description">
                                                Nhấn để xem danh sách bài nộp của chủ đề
                                            </p>
                                        </div>

                                    </div>

                                    <div class="topic-meta">

                                        <span class="topic-count">
                                            <i class="fas fa-file-alt me-1"></i>
                                            <?= count($topicSubmissions) ?> bài nộp
                                        </span>

                                        <i class="fas fa-chevron-down topic-chevron"></i>

                                    </div>

                                </button>

                                <!-- NỘI DUNG CHỦ ĐỀ -->
                                <div
                                    id="<?= $collapseId ?>"
                                    class="collapse"
                                >

                                    <div class="topic-content">

                                        <!-- THỐNG KÊ TỔNG HỢP CỦA CHỦ ĐỀ -->
                                        <div class="topic-summary">

                                            <div class="topic-summary-info">

                                                <span class="topic-summary-item">
                                                    Bài hợp lệ:
                                                    <strong><?= $totalValid ?></strong>
                                                </span>

                                                <span class="topic-summary-item">
                                                    Đã chấm:
                                                    <strong><?= $totalGraded ?>/<?= $totalValid ?></strong>
                                                </span>

                                                <span class="topic-summary-item">
                                                    Chưa công bố:
                                                    <strong><?= $totalUnpublished ?></strong>
                                                </span>

                                            </div>

                                            <!-- MỘT NÚT CÔNG BỐ CHO CẢ CHỦ ĐỀ -->
                                            <div>

                                                <?php if ($canPublish): ?>

                                                    <button
                                                        type="button"
                                                        class="btn-topic-publish"
                                                        onclick="congBoTheoChuDe(
                                                            <?= htmlspecialchars(
                                                                json_encode($topic, JSON_UNESCAPED_UNICODE),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                            ) ?>,
                                                            <?= $totalUnpublished ?>,
                                                            this
                                                        )"
                                                    >
                                                        <i class="fas fa-bullhorn me-1"></i>
                                                        Công bố kết quả chủ đề
                                                    </button>

                                                <?php elseif ($totalValid === 0): ?>

                                                    <span class="topic-publish-note muted">
                                                        Chưa có bài hợp lệ để công bố
                                                    </span>

                                                <?php elseif ($totalGraded < $totalValid): ?>

                                                    <span class="topic-publish-note warning">
                                                        <i class="fas fa-clock me-1"></i>
                                                        Còn <?= $totalValid - $totalGraded ?> bài chưa chấm
                                                    </span>

                                                <?php elseif ($totalUnpublished === 0): ?>

                                                    <span class="topic-publish-note success">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        Đã công bố hết kết quả
                                                    </span>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                        <!-- DANH SÁCH BÀI NỘP -->
                                        <?php if (empty($topicSubmissions)): ?>

                                            <div class="topic-empty">
                                                <i class="fas fa-inbox"></i>
                                                Chủ đề này hiện chưa có bài nộp.
                                            </div>

                                        <?php else: ?>

                                            <div class="table-responsive">

                                                <table class="table table-hover table-custom topic-table">

                                                    <thead>
                                                        <tr>
                                                            <th style="width: 10%;">Mã bài</th>
                                                            <th style="width: 22%;">Sinh viên</th>
                                                            <th style="width: 15%;" class="text-center">
                                                                Điểm
                                                            </th>
                                                            <th style="width: 18%;">Trạng thái</th>
                                                            <th style="width: 35%;">Hành động</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>

                                                    <?php foreach ($topicSubmissions as $s): ?>

                                                        <?php
                                                        $hasScore = $s['score'] !== null;
                                                        $isManualEdited = !empty($s['is_manual_edited']);
                                                        $isPublished = !empty($s['is_published']);
                                                        ?>

                                                        <tr>

                                                            <!-- MÃ BÀI NỘP -->
                                                            <td>
                                                                <span class="code-label">
                                                                    #<?= (int)$s['id'] ?>
                                                                </span>
                                                            </td>

                                                            <!-- SINH VIÊN -->
                                                            <td>

                                                                <div class="d-flex align-items-center gap-2">

                                                                    <div class="student-avatar">
                                                                        <?= htmlspecialchars(
                                                                            mb_substr($s['student_name'] ?? 'H', 0, 1),
                                                                            ENT_QUOTES,
                                                                            'UTF-8'
                                                                        ) ?>
                                                                    </div>

                                                                    <span class="student-name">
                                                                        <?= htmlspecialchars(
                                                                            $s['student_name'] ?? 'N/A',
                                                                            ENT_QUOTES,
                                                                            'UTF-8'
                                                                        ) ?>
                                                                    </span>

                                                                </div>

                                                            </td>

                                                            <!-- ĐIỂM -->
                                                            <td class="text-center">

                                                                <?php if ($hasScore): ?>

                                                                    <?php
                                                                    $scoreVal = (float)$s['score'];
                                                                    $badgeClass = $scoreVal >= 5
                                                                        ? 'status-graded'
                                                                        : 'status-danger';
                                                                    ?>

                                                                    <span class="status-badge <?= $badgeClass ?>">
                                                                        <?= number_format($scoreVal, 1) ?>/10
                                                                    </span>

                                                                <?php else: ?>

                                                                    <span class="status-badge status-pending">
                                                                        Chưa chấm
                                                                    </span>

                                                                <?php endif; ?>

                                                            </td>

                                                            <!-- TRẠNG THÁI -->
                                                            <td>

                                                                <?php if ($isPublished): ?>

                                                                    <span class="status-badge status-published">
                                                                        <i class="fas fa-check-circle"></i>
                                                                        Đã công bố
                                                                    </span>

                                                                <?php elseif ($hasScore): ?>

                                                                    <span class="status-badge status-graded">
                                                                        <i class="fas fa-check"></i>
                                                                        Đã chấm
                                                                    </span>

                                                                <?php else: ?>

                                                                    <span class="status-badge status-pending">
                                                                        <i class="fas fa-clock"></i>
                                                                        Chưa chấm
                                                                    </span>

                                                                <?php endif; ?>

                                                            </td>

                                                            <!-- HÀNH ĐỘNG -->
                                                            <td>

                                                                <div class="action-group">

                                                                    <a
                                                                        href="../sinh_vien/ket_qua.php?id=<?= (int)$s['id'] ?>"
                                                                        class="btn-view"
                                                                    >
                                                                        <i class="fas fa-eye"></i>
                                                                        Xem chi tiết
                                                                    </a>

                                                                    <?php if (!$isPublished && $hasScore): ?>

                                                                        <button
                                                                            type="button"
                                                                            class="btn-regrade"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#editScoreModal"
                                                                            data-eval-id="<?= (int)($s['eval_id'] ?? 0) ?>"
                                                                            data-score="<?= htmlspecialchars(
                                                                                (string)$s['score'],
                                                                                ENT_QUOTES,
                                                                                'UTF-8'
                                                                            ) ?>"
                                                                            data-feedback="<?= htmlspecialchars(
                                                                                (string)($s['feedback'] ?? ''),
                                                                                ENT_QUOTES,
                                                                                'UTF-8'
                                                                            ) ?>"
                                                                            data-level="<?= htmlspecialchars(
                                                                                (string)($s['competency_level'] ?? ''),
                                                                                ENT_QUOTES,
                                                                                'UTF-8'
                                                                            ) ?>"
                                                                            onclick="moModalSuaDiem(this)"
                                                                            <?= empty($s['eval_id']) ? 'disabled' : '' ?>
                                                                        >
                                                                            <i class="fas fa-pen-to-square me-1"></i>
                                                                            Sửa điểm
                                                                        </button>

                                                                        <?php if (!$isManualEdited): ?>

                                                                            <button
                                                                                type="button"
                                                                                class="btn-regrade"
                                                                                onclick="chamLaiAI(<?= (int)$s['id'] ?>, this)"
                                                                            >
                                                                                <i class="fas fa-rotate me-1"></i>
                                                                                Chấm lại AI
                                                                            </button>

                                                                        <?php else: ?>

                                                                            <span class="status-badge status-edited">
                                                                                <i class="fas fa-user-edit"></i>
                                                                                Đã chỉnh sửa
                                                                            </span>

                                                                        <?php endif; ?>

                                                                    <?php elseif (!$isPublished && !$hasScore): ?>

                                                                        <button
                                                                            type="button"
                                                                            class="btn-regrade"
                                                                            onclick="chamLaiAI(<?= (int)$s['id'] ?>, this)"
                                                                        >
                                                                            <i class="fas fa-robot me-1"></i>
                                                                            Chấm AI
                                                                        </button>

                                                                    <?php endif; ?>

                                                                </div>

                                                            </td>

                                                        </tr>

                                                    <?php endforeach; ?>

                                                    </tbody>

                                                </table>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- MODAL SỬA ĐIỂM -->
<div class="modal fade" id="editScoreModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form id="edit-score-form">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Giảng viên chỉnh sửa điểm
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>

                <div class="modal-body">

                    <input type="hidden" id="edit_eval_id">

                    <div class="mb-3">

                        <label for="edit_score" class="form-label fw-bold">
                            Điểm số (0–10)
                        </label>

                        <input
                            type="number"
                            step="0.1"
                            min="0"
                            max="10"
                            id="edit_score"
                            class="form-control"
                            required
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-bold">
                            Mức năng lực
                        </label>

                        <input
                            type="text"
                            id="edit_competency_level"
                            class="form-control"
                            readonly
                        >

                        <small class="text-muted">
                            Mức năng lực được hệ thống tự động xác định theo điểm số.
                        </small>

                    </div>

                    <div class="mb-3">

                        <label for="edit_feedback" class="form-label fw-bold">
                            Nhận xét của giảng viên
                        </label>

                        <textarea
                            id="edit_feedback"
                            class="form-control"
                            rows="4"
                            required
                        ></textarea>

                    </div>

                    <div
                        id="edit-score-error"
                        class="alert alert-danger d-none"
                    ></div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal"
                    >
                        Hủy
                    </button>

                    <button
                        type="submit"
                        id="btn-save-score"
                        class="btn btn-primary"
                    >
                        Lưu thay đổi
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script src="../assets/js/quan_ly_bai_nop.js?v=<?= filemtime(__DIR__ . '/../assets/js/quan_ly_bai_nop.js') ?>"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>

</body>
</html>
