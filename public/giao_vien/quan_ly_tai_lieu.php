<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$message = '';

// Hàm trích xuất văn bản từ file PDF (Dùng Smalot PDFParser)
function extractPdfText($filePath) {
    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        return "Lỗi: Chưa cài thư viện PDF (thiếu file autoload.php). Vui lòng nhập tóm tắt thủ công.";
    }
    require_once $autoloadPath;
    
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();
        if (mb_strlen($text) > 15000) {
            $text = mb_substr($text, 0, 15000) . "\n...[Nội dung đã được rút gọn]...";
        }
        return $text;
    } catch (Exception $e) {
        return "Lỗi đọc file PDF: " . $e->getMessage();
    }
}

// Hàm trích xuất văn bản từ file Word (.docx)
function extractDocxText($filePath) {
    $zip = zip_open($filePath);
    if (!$zip || is_numeric($zip)) return "Lỗi đọc file Word.";
    $content = "";
    while ($zip_entry = zip_read($zip)) {
        if (zip_entry_open($zip, $zip_entry) == FALSE) continue;
        if (zip_entry_name($zip_entry) == "word/document.xml") {
            $content .= zip_entry_read($zip_entry, zip_entry_filesize($zip_entry));
        }
        zip_entry_close($zip_entry);
    }
    zip_close($zip);
    $content = str_replace('</w:p>', "\r\n", $content);
    $text = strip_tags($content);
    if (mb_strlen($text) > 15000) {
        $text = mb_substr($text, 0, 15000) . "\n...[Nội dung đã được rút gọn]...";
    }
    return $text;
}

// 1. XỬ LÝ THÊM TÀI LIỆU MỚI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    $filePath = null;
    $autoExtractedText = '';

    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['document']['name']);
        $uploadDir = __DIR__ . '/../uploads/';
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadDir . $fileName)) {
            $filePath = $fileName;
            $fullPath = $uploadDir . $fileName;
            if ($fileExtension === 'docx') {
                $autoExtractedText = extractDocxText($fullPath);
            } elseif ($fileExtension === 'pdf') {
                $autoExtractedText = extractPdfText($fullPath);
            }
        }
    }

    if (!empty($autoExtractedText)) {
        $finalContent = "NỘI DUNG TRÍCH XUẤT TỪ FILE:\n" . $autoExtractedText;
    } else {
        $finalContent = $content; 
    }

    if ($title && $topic) {
        $stmt = getDB()->prepare("INSERT INTO learning_materials (title, content, file_path, source_type, topic) VALUES (?, ?, ?, 'document', ?)");
        $stmt->execute([$title, $finalContent, $filePath, $topic]);
        $message = 'Đã thêm tài liệu và trích xuất nội dung thành công!';
    }
}

// 2. XỬ LÝ CẬP NHẬT TÀI LIỆU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    $stmtOld = getDB()->prepare("SELECT file_path FROM learning_materials WHERE id = ?");
    $stmtOld->execute([$id]);
    $oldFile = $stmtOld->fetchColumn();
    $filePath = $oldFile;
    $autoExtractedText = '';

    if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['document']['name']);
        $uploadDir = __DIR__ . '/../uploads/';
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadDir . $fileName)) {
            $filePath = $fileName;
            $fullPath = $uploadDir . $fileName;

            if ($fileExtension === 'docx') {
                $autoExtractedText = extractDocxText($fullPath);
            } elseif ($fileExtension === 'pdf') {
                $autoExtractedText = extractPdfText($fullPath);
            }
        }
    }

    if (!empty($autoExtractedText)) {
        $finalContent = "NỘI DUNG TRÍCH XUẤT TỪ FILE:\n" . $autoExtractedText;
    } else {
        $finalContent = $content;
    }

    if ($title && $topic) {
        $stmt = getDB()->prepare("UPDATE learning_materials SET title = ?, content = ?, file_path = ?, topic = ? WHERE id = ?");
        $stmt->execute([$title, $finalContent, $filePath, $topic, $id]);
        $message = 'Đã cập nhật tài liệu thành công!';
    }
}

$materials = getDB()->query("SELECT * FROM learning_materials ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Tài liệu RAG - Edura AI</title>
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
            <?php if ($message): ?><div class="alert alert-info"><?= $message ?></div><?php endif; ?>

            <div class="row">
                <!-- FORM THÊM TÀI LIỆU MỚI -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h4 class="mb-3">Thêm Tài liệu mới</h4>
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
                                    <label class="form-label fw-bold">Nội dung tóm tắt (Dự phòng)</label>
                                    <textarea name="content" class="form-control" rows="2" placeholder="Nhập tóm tắt nếu file không đọc được..."></textarea>
                                </div>
                                <div class="mb-3 p-2 bg-light rounded border">
                                    <label class="form-label fw-bold text-success"><i class="fas fa-file-upload"></i> Tải lên file (.pdf, .docx)</label>
                                    <input type="file" name="document" class="form-control form-control-sm" accept=".docx,.pdf">
                                    <small class="text-muted">Hệ thống sẽ tự động trích xuất văn bản.</small>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 fw-bold">Thêm Tài liệu</button>
                            </form>
                        </div>
                    </div>
                </div>
                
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
                                            <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#viewModal<?= $m['id'] ?>">
                                                <i class="fas fa-eye"></i> Xem
                                            </button>

                                            <?php if (!empty($m['file_path'])): ?>
                                                <a href="../uploads/<?= htmlspecialchars($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-download"></i> Tải File
                                                </a>
                                            <?php endif; ?>

                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $m['id'] ?>">
                                                <i class="fas fa-edit"></i> Sửa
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
                                                    <div class="p-3 bg-light rounded border" style="white-space: pre-wrap; line-height: 1.6; max-height: 500px; overflow-y: auto;">
                                                        <?= htmlspecialchars($m['content']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- MODAL SỬA -->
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
                                                            <label class="form-label fw-bold">Nội dung (Cho AI)</label>
                                                            <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($m['content']) ?></textarea>
                                                        </div>
                                                        <div class="mb-3 p-3 bg-light rounded border">
                                                            <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Cập nhật File</label>
                                                            <input type="file" name="document" class="form-control" accept=".docx,.pdf">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>