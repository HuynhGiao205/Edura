<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$user = Auth::user();
$repo = new CauHoiRepository();

// XỬ LÝ XÓA (ẨN) CÂU HỎI
if (isset($_GET['delete_id'])) {
    $repo->anCauHoi((int)$_GET['delete_id']);
    header('Location: danh_sach_cau_hoi.php?status=deleted');
    exit;
}

// LẤY CHUYÊN MÔN TRỰC TIẾP TỪ DATABASE (Để tránh lỗi Session cũ)
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());

// Tách chuỗi chuyên môn (hỗ trợ cả dấu phẩy và dấu chấm phẩy)
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

if ($user['role'] === 'admin') {
    // Admin thì lấy tất cả
    $questions = $repo->layTatCa();
} else {
    // Giáo viên
    if (empty($topics)) {
        // Nếu chưa cập nhật chuyên môn, hiển thị cảnh báo
        $questions = [];
        $message = "Tài khoản của bạn chưa được cập nhật chuyên môn. Vui lòng liên hệ Admin!";
    } else {
        // Nếu có chuyên môn, chỉ lấy môn đó
        $inQuery = implode(',', array_fill(0, count($topics), '?'));
        $stmt = getDB()->prepare("
            SELECT q.*, u.full_name AS author_name
            FROM questions q 
            LEFT JOIN users u ON u.id = q.created_by
            WHERE q.status = 'active' AND q.topic IN ($inQuery)
            ORDER BY q.id DESC
        ");
        $stmt->execute($topics);
        $questions = $stmt->fetchAll();
    }
}

// Gom nhóm câu hỏi theo Chủ đề
$groupedQuestions = [];
foreach ($questions as $q) {
    $topic = !empty($q['topic']) ? $q['topic'] : 'Chưa phân loại';
    $groupedQuestions[$topic][] = $q;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Câu hỏi - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; padding: 0; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 64px); }
        .main-content { width: 100%; padding: 40px; overflow-x: auto; }
        .accordion-button:not(.collapsed) { background-color: #e7f1ff; color: #0c63e4; }
        .question-content { white-space: pre-wrap; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="m-0 fw-bold">Ngân hàng Câu hỏi</h3>
                        <a href="them_cau_hoi.php" class="btn btn-success fw-bold"><i class="fas fa-plus"></i> Thêm Câu hỏi mới</a>
                    </div>

                    <?php if (isset($message)): ?>
                        <div class="alert alert-warning"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>

                    <?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
                        <div class="alert alert-warning alert-dismissible fade show">
                            Đã ẩn/xóa câu hỏi thành công!
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($questions)): ?>
                        <div class="text-center text-muted py-5">Chưa có câu hỏi nào thuộc chuyên môn của bạn.</div>
                    <?php else: ?>
                        <div class="accordion" id="accordionQuestions">
                            <?php $index = 0; foreach ($groupedQuestions as $topic => $qs): $index++; ?>
                                <div class="accordion-item mb-3 border rounded shadow-sm">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button collapsed fw-bold fs-5" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTopic<?= $index ?>">
                                            <i class="fas fa-folder-open text-warning me-2"></i> Chủ đề: <?= htmlspecialchars($topic) ?>
                                            <span class="badge bg-primary ms-2 rounded-pill"><?= count($qs) ?> câu</span>
                                        </button>
                                    </h2>
                                    <div id="collapseTopic<?= $index ?>" class="accordion-collapse collapse" data-bs-parent="#accordionQuestions">
                                        <div class="accordion-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-hover align-middle mb-0">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th style="width: 50px;">ID</th>
                                                            <th>Nội dung câu hỏi</th>
                                                            <th>Hạn chót</th>
                                                            <th class="text-end">Hành động</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($qs as $q): ?>
                                                            <tr>
                                                                <td>#<?= $q['id'] ?></td>
                                                                <td>
                                                                    <div class="question-content text-truncate" style="max-width: 400px;">
                                                                        <?= htmlspecialchars($q['content']) ?>
                                                                    </div>
                                                                    <?php if (!empty($q['attachment'])): ?>
                                                                        <small class="text-primary"><i class="fas fa-paperclip"></i> Có tệp đính kèm</small>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <?php if (!empty($q['deadline'])): ?>
                                                                        <span class="badge bg-danger"><i class="far fa-clock"></i> <?= date('d/m/Y H:i', strtotime($q['deadline'])) ?></span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary">Không có</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="text-end">
                                                                    <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#previewModal<?= $q['id'] ?>" title="Xem trước">
                                                                        <i class="fas fa-eye"></i>
                                                                    </button>
                                                                    
                                                                    <a href="sua_cau_hoi.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-warning" title="Sửa">
                                                                        <i class="fas fa-edit"></i>
                                                                    </a>

                                                                    <a href="?delete_id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Bạn có chắc muốn xóa câu hỏi này?');" title="Xóa">
                                                                        <i class="fas fa-trash"></i>
                                                                    </a>
                                                                </td>
                                                            </tr>

                                                            <!-- MODAL XEM TRƯỚC -->
                                                            <div class="modal fade" id="previewModal<?= $q['id'] ?>" tabindex="-1">
                                                                <div class="modal-dialog modal-lg">
                                                                    <div class="modal-content">
                                                                        <div class="modal-header bg-primary text-white">
                                                                            <h5 class="modal-title">Xem trước câu hỏi #<?= $q['id'] ?></h5>
                                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                                        </div>
                                                                        <div class="modal-body">
                                                                            <h6><strong>Chủ đề:</strong> <?= htmlspecialchars($q['topic']) ?> | <strong>Độ khó:</strong> <?= $q['difficulty'] ?>/5</h6>
                                                                            <hr>
                                                                            <div class="mb-3 p-3 bg-light rounded border question-content">
                                                                                <?= htmlspecialchars($q['content']) ?>
                                                                            </div>
                                                                            <?php if (!empty($q['attachment'])): ?>
                                                                                <p><strong><i class="fas fa-paperclip"></i> Tệp đính kèm:</strong> 
                                                                                    <a href="../uploads/<?= htmlspecialchars($q['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Tải xuống</a>
                                                                                </p>
                                                                            <?php endif; ?>
                                                                            <?php if (!empty($q['rubric'])): ?>
                                                                                <p><strong>Tiêu chí chấm điểm (Rubric):</strong></p>
                                                                                <div class="p-3 bg-success bg-opacity-10 rounded question-content"><?= htmlspecialchars($q['rubric']) ?></div>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <div class="modal-footer">
                                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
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