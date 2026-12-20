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
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper"
     id="bai-nop-config"
     data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div class="main-content">

        <!-- TIÊU ĐỀ TRANG -->
        <div class="page-header">

            <div>
                <h3 class="page-title">
                    <i class="fas fa-clipboard-check text-primary"></i>
                    Danh sách bài nộp
                </h3>

                <p class="page-description">
                    Theo dõi kết quả chấm và quản lý bài nộp của sinh viên.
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
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <!-- CHƯA CẤU HÌNH CHUYÊN MÔN -->
        <?php if (empty($topics)): ?>

            <div class="alert alert-danger fw-bold border-0 shadow-sm">
                <i class="fas fa-exclamation-triangle me-2"></i>
                Tài khoản của bạn chưa được cấu hình Bộ môn / Chuyên môn.
                Vui lòng liên hệ Admin.
            </div>

        <?php endif; ?>


        <!-- ==========================================
             4. CÔNG BỐ KẾT QUẢ THEO BÀI KIỂM TRA
        ========================================== -->

        <div class="content-card">

            <div class="section-heading">

                <div>
                    <h5 class="section-title">
                        <i class="fas fa-bullhorn text-success"></i>
                        Công bố kết quả theo bài kiểm tra
                    </h5>

                    <p class="section-subtitle">
                        Theo dõi tiến độ chấm và trạng thái công bố kết quả.
                    </p>
                </div>

            </div>

            <div class="section-body">

                <div class="table-responsive">

                    <table class="table table-custom">

                        <thead>
                            <tr>
                                <th>Mã bài kiểm tra</th>
                                <th>Chủ đề</th>
                                <th class="text-center">Tổng bài hợp lệ</th>
                                <th class="text-center">Đã chấm</th>
                                <th class="text-center">Chưa công bố</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($questions)): ?>

                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-clipboard-list d-block"></i>
                                    <strong>Chưa có bài kiểm tra nào</strong>
                                    <span>Hiện chưa có bài kiểm tra thuộc chuyên môn của bạn.</span>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($questions as $q): ?>

                                <?php
                                $totalValid = (int)$q['total_valid'];
$totalGraded = (int)$q['total_graded'];
$totalUnpublished = (int)$q['total_unpublished'];

$canPublish = $totalValid > 0
    && $totalGraded === $totalValid
    && $totalUnpublished > 0;
                                ?>

                                <tr>

                                    <td>
                                        <span class="code-label">
                                            #<?= (int)$q['question_id'] ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="topic-label">
                                            <?= htmlspecialchars($q['topic']) ?>
                                        </span>
                                    </td>

                                    <td class="text-center fw-semibold">
                                        <?= $totalValid ?>
                                    </td>

                                    <td class="text-center">
                                        <span class="status-badge status-graded">
                                            <?= $totalGraded ?>/<?= $totalValid ?>
                                        </span>
                                    </td>

                                    <td class="text-center">
                                        <?php if ($totalUnpublished > 0): ?>
                                            <span class="status-badge status-pending">
                                                <?= $totalUnpublished ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">0</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>

                                        <?php if ($canPublish): ?>

                                            <button
                                                type="button"
                                                class="btn-publish"
                                                onclick="congBoHangLoat(
                                                    <?= (int)$q['question_id'] ?>,
                                                    <?= $totalUnpublished ?>
                                                )"
                                            >
                                                <i class="fas fa-bullhorn me-1"></i>
                                                Công bố tất cả
                                            </button>

                                        <?php elseif ($totalValid === 0): ?>

                                            <span class="publish-note text-muted">
                                                Chưa có bài hợp lệ
                                            </span>

                                        <?php elseif ($totalGraded < $totalValid): ?>

                                            <span class="publish-note danger">
                                                <i class="fas fa-clock me-1"></i>
                                                Còn <?= $totalValid - $totalGraded ?> bài chưa chấm
                                            </span>

                                        <?php else: ?>

                                            <span class="publish-note success">
                                                <i class="fas fa-check-circle me-1"></i>
                                                Đã công bố hết
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- ==========================================
             5. DANH SÁCH BÀI NỘP
        ========================================== -->

        <div class="content-card">

            <div class="section-heading">

                <div>
                    <h5 class="section-title">
                        <i class="fas fa-file-alt text-primary"></i>
                        Danh sách bài nộp của sinh viên
                    </h5>

                    <p class="section-subtitle">
                        Xem điểm AI, kiểm tra bài làm và thực hiện chấm điểm.
                    </p>
                </div>

            </div>

            <div class="section-body">

                <div class="table-responsive">

                    <table class="table table-custom">

                        <thead>
                            <tr>
                                <th style="width: 10%;">Mã bài</th>
                                <th style="width: 22%;">Sinh viên</th>
                                <th style="width: 22%;">Chủ đề</th>
                                <th style="width: 13%;" class="text-center">Điểm AI</th>
                                <th style="width: 33%;">Hành động</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($submissions)): ?>

                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-inbox d-block"></i>
                                    <strong>Chưa có bài nộp nào</strong>
                                    <span>Chưa có sinh viên nào nộp bài thuộc chuyên môn của bạn.</span>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($submissions as $s): ?>

                                <?php
                                $hasScore = $s['score'] !== null;
$isManualEdited = !empty($s['is_manual_edited']);
$isPublished = !empty($s['is_published']);
                                ?>

                                <tr>

                                    <!-- MÃ BÀI -->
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
                                                    mb_substr($s['student_name'] ?? 'H', 0, 1)
                                                ) ?>
                                            </div>

                                            <span class="student-name">
                                                <?= htmlspecialchars($s['student_name'] ?? 'N/A') ?>
                                            </span>

                                        </div>

                                    </td>


                                    <!-- CHỦ ĐỀ -->
                                    <td>
                                        <span class="topic-label">
                                            <?= htmlspecialchars($s['topic'] ?? 'N/A') ?>
                                        </span>
                                    </td>


                                    <!-- ĐIỂM AI -->
                                    <td class="text-center">

                                        <?php if ($hasScore): ?>

                                            <?php
                                            $scoreVal = (float)$s['score'];

                                            $badgeClass = ($scoreVal >= 5.0)
                                                ? 'status-graded'
                                                : 'status-danger';
                                            ?>

                                            <span class="status-badge <?= $badgeClass ?>">
                                                <?= number_format($scoreVal, 1) ?>/10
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

        <?php if ($isPublished): ?>

            <span class="status-badge status-published">
                <i class="fas fa-check-circle"></i>
                Đã công bố
            </span>

        <?php elseif ($hasScore): ?>

            <button
                type="button"
                class="btn-regrade"
                data-bs-toggle="modal"
                data-bs-target="#editScoreModal"
                data-eval-id="<?= (int)($s['eval_id'] ?? 0) ?>"
                data-score="<?= htmlspecialchars((string)$s['score'], ENT_QUOTES, 'UTF-8') ?>"
                data-feedback="<?= htmlspecialchars((string)($s['feedback'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                data-level="<?= htmlspecialchars((string)($s['competency_level'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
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

        <?php else: ?>

            <button
                type="button"
                class="btn-regrade"
                onclick="chamLaiAI(<?= (int)$s['id'] ?>, this)"
            >
                <i class="fas fa-rotate me-1"></i>
                Chấm AI
            </button>

        <?php endif; ?>

    </div>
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


<div class="modal fade" id="editScoreModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form id="edit-score-form">
                <div class="modal-header">
                    <h5 class="modal-title">Giảng viên chỉnh sửa điểm</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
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
                        <label class="form-label fw-bold">Mức năng lực</label>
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

                    <div id="edit-score-error" class="alert alert-danger d-none"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Hủy
                    </button>
                    <button type="submit" id="btn-save-score" class="btn btn-primary">
                        Lưu thay đổi
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>

<script src="../assets/js/quan_ly_bai_nop.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
