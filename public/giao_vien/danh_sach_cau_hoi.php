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
<<<<<<< HEAD

// Gom nhóm câu hỏi theo Chủ đề (Topic)
$groupedQuestions = [];
foreach ($questions as $q) {
    $topic = !empty($q['topic']) ? $q['topic'] : 'Chưa phân loại';
    $groupedQuestions[$topic][] = $q;
}
=======
>>>>>>> origin/main
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Câu hỏi</title>
<<<<<<< HEAD
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .accordion-button:not(.collapsed) { background-color: #e7f1ff; color: #0c63e4; }
        .question-content { white-space: pre-wrap; }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="m-0 fw-bold">Ngân hàng Câu hỏi</h3>
                    <a href="them_cau_hoi.php" class="btn btn-success fw-bold"><i class="fas fa-plus"></i> Thêm Câu hỏi mới</a>
                </div>

                <?php if (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
                    <div class="alert alert-warning">Đã ẩn/xóa câu hỏi thành công!</div>
                <?php endif; ?>

                <?php if (empty($questions)): ?>
                    <div class="text-center text-muted py-5">Chưa có câu hỏi nào trong hệ thống.</div>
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
                                                                <!-- NÚT XEM TRƯỚC -->
                                                                <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#previewModal<?= $q['id'] ?>" title="Xem trước">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                                
                                                                <!-- NÚT SỬA -->
                                                                <a href="sua_cau_hoi.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-outline-warning" title="Sửa">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>

                                                                <!-- NÚT XÓA -->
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
=======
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
>>>>>>> origin/main
</body>
</html>