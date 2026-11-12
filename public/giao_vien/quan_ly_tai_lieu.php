<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';
<<<<<<< HEAD

// 1. XỬ LÝ THÊM TÀI LIỆU MỚI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
=======
// Xử lý thêm tài liệu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
>>>>>>> origin/main
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
<<<<<<< HEAD
    $filePath = null;
    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['document']['name']);
        $uploadDir = __DIR__ . '/../uploads/';
        if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadDir . $fileName)) {
            $filePath = $fileName;
        }
    }

    if ($title && $topic && $content) {
        $stmt = getDB()->prepare("INSERT INTO learning_materials (title, content, file_path, source_type, topic) VALUES (?, ?, ?, 'document', ?)");
        $stmt->execute([$title, $content, $filePath, $topic]);
        $message = 'Đã thêm tài liệu thành công!';
    }
}

// 2. XỬ LÝ CẬP NHẬT TÀI LIỆU (SỬA & UP FILE ĐÈ)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    // Lấy thông tin file cũ
    $stmtOld = getDB()->prepare("SELECT file_path FROM learning_materials WHERE id = ?");
    $stmtOld->execute([$id]);
    $oldFile = $stmtOld->fetchColumn();
    $filePath = $oldFile;

    // Nếu có up file mới thì thay thế
    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['document']['name']);
        $uploadDir = __DIR__ . '/../uploads/';
        if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadDir . $fileName)) {
            $filePath = $fileName;
        }
    }

    if ($title && $topic && $content) {
        $stmt = getDB()->prepare("UPDATE learning_materials SET title = ?, content = ?, file_path = ?, topic = ? WHERE id = ?");
        $stmt->execute([$title, $content, $filePath, $topic, $id]);
        $message = 'Đã cập nhật tài liệu thành công!';
    }
}

=======
    if ($title && $topic && $content) {
        $stmt = getDB()->prepare("INSERT INTO learning_materials (title, content, source_type, topic) VALUES (?, ?, 'rubric', ?)");
        $stmt->execute([$title, $content, $topic]);
        $message = 'Đã thêm tài liệu Rubric thành công!';
    } else {
        $message = 'Vui lòng nhập đầy đủ thông tin.';
    }
}

// Lấy danh sách tài liệu
>>>>>>> origin/main
$materials = getDB()->query("SELECT * FROM learning_materials ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Tài liệu RAG</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<<<<<<< HEAD
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
=======
>>>>>>> origin/main
</head>
<body class="bg-light">
    <div class="container mt-5 mb-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        
        <div class="row">
<<<<<<< HEAD
            <!-- FORM THÊM TÀI LIỆU MỚI -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="mb-3">Thêm Tài liệu mới</h4>
                        <?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Chủ đề</label>
                                <input type="text" name="topic" class="form-control" required placeholder="VD: Cơ sở dữ liệu">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Tên tài liệu</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nội dung tóm tắt (Cho AI)</label>
                                <textarea name="content" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="mb-3 p-2 bg-light rounded border">
                                <label class="form-label fw-bold text-success"><i class="fas fa-file-upload"></i> Đính kèm File</label>
                                <input type="file" name="document" class="form-control form-control-sm">
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-bold">Thêm Tài liệu</button>
=======
            <div class="col-md-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="mb-3">Thêm Tài liệu chấm điểm (Rubric)</h4>
                        <?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Chủ đề (Phải khớp với câu hỏi)</label>
                                <input type="text" name="topic" class="form-control" required placeholder="VD: Lập trình">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tên tài liệu</label>
                                <input type="text" name="title" class="form-control" required placeholder="VD: Rubric chấm môn Lập trình">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nội dung tiêu chí</label>
                                <textarea name="content" class="form-control" rows="4" required placeholder="1) Đúng thuật toán (4đ)..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Thêm Tài liệu</button>
>>>>>>> origin/main
                        </form>
                    </div>
                </div>
            </div>
            
<<<<<<< HEAD
            <!-- DANH SÁCH TÀI LIỆU -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="mb-4">Kho tài liệu hiện có (<?= count($materials) ?>)</h4>
                        <div class="list-group">
                            <?php foreach ($materials as $m): ?>
                                <div class="list-group-item mb-2 rounded border shadow-sm">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="fw-bold text-primary mb-1">
                                            <span class="badge bg-secondary me-1"><?= htmlspecialchars($m['topic']) ?></span>
                                            <?= htmlspecialchars($m['title']) ?>
                                        </h6>
                                        <small class="text-muted">ID: #<?= $m['id'] ?></small>
                                    </div>
                                    <p class="mb-2 text-muted small"><?= htmlspecialchars(mb_substr($m['content'], 0, 120)) ?>...</p>
                                    
                                    <div class="d-flex gap-2">
                                        <!-- Xem chi tiết (Text) -->
                                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#viewModal<?= $m['id'] ?>">
                                            <i class="fas fa-eye"></i> Xem
                                        </button>

                                        <!-- Tải File đính kèm (Nếu có) -->
                                        <?php if (!empty($m['file_path'])): ?>
                                            <a href="../uploads/<?= htmlspecialchars($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                                <i class="fas fa-download"></i> Tải File
                                            </a>
                                        <?php endif; ?>

                                        <!-- NÚT SỬA (Mở Modal Sửa) -->
                                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $m['id'] ?>">
                                            <i class="fas fa-edit"></i> Sửa / Đính kèm File
                                        </button>
                                    </div>
                                </div>

                                <!-- MODAL XEM CHI TIẾT -->
                                <div class="modal fade" id="viewModal<?= $m['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-info text-white">
                                                <h5 class="modal-title">Chi tiết: <?= htmlspecialchars($m['title']) ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body p-4">
                                                <div class="p-3 bg-light rounded border" style="white-space: pre-wrap; line-height: 1.6;">
                                                    <?= htmlspecialchars($m['content']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- MODAL SỬA / ĐÍNH KÈM FILE -->
                                <div class="modal fade" id="editModal<?= $m['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" enctype="multipart/form-data">
                                                <input type="hidden" name="action" value="edit">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <div class="modal-header bg-warning text-dark">
                                                    <h5 class="modal-title">Chỉnh sửa tài liệu</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Chủ đề</label>
                                                        <input type="text" name="topic" class="form-control" value="<?= htmlspecialchars($m['topic']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Tên tài liệu</label>
                                                        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($m['title']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nội dung tóm tắt (Cho AI)</label>
                                                        <textarea name="content" class="form-control" rows="4" required><?= htmlspecialchars($m['content']) ?></textarea>
                                                    </div>
                                                    <div class="mb-3 p-3 bg-light rounded border">
                                                        <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Cập nhật File đính kèm</label>
                                                        <input type="file" name="document" class="form-control">
                                                        <?php if (!empty($m['file_path'])): ?>
                                                            <small class="text-muted d-block mt-2">File hiện tại: <a href="../uploads/<?= $m['file_path'] ?>" target="_blank"><?= $m['file_path'] ?></a></small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                    <button type="submit" class="btn btn-primary">Lưu Thay Đổi</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
=======
            <div class="col-md-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="mb-3">Kho tài liệu hiện có</h4>
                        <ul class="list-group">
                            <?php foreach ($materials as $m): ?>
                                <li class="list-group-item">
                                    <h6 class="fw-bold text-primary mb-1">[<?= htmlspecialchars($m['topic']) ?>] - <?= htmlspecialchars($m['title']) ?></h6>
                                    <p class="mb-0 text-muted small"><?= nl2br(htmlspecialchars(mb_substr($m['content'], 0, 100))) ?>...</p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
>>>>>>> origin/main
                    </div>
                </div>
            </div>
        </div>
    </div>
<<<<<<< HEAD

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
=======
>>>>>>> origin/main
</body>
</html>