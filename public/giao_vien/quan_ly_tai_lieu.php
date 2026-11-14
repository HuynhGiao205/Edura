<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$user = Auth::user();
$message = '';

// ==========================================
// 1. LẤY BỘ MÔN CỦA GIẢNG VIÊN (PHỤC VỤ PHÂN QUYỀN VÀ FORM)
// ==========================================
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

// ==========================================
// HÀM TIỆN ÍCH HIỂN THỊ TÊN FILE
// ==========================================
function getOriginalFileName(string $storedName): string
{
    $name = preg_replace('/^\d{10}_/', '', $storedName);
    $name = preg_replace('/^\d+_/', '', $name);
    return $name !== '' ? $name : $storedName;
}

function shortenFileName(string $filename, int $maxLen = 40): string
{
    if (mb_strlen($filename, 'UTF-8') <= $maxLen) {
        return $filename;
    }
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    $extPart = $ext !== '' ? '.' . $ext : '';
    $base = pathinfo($filename, PATHINFO_FILENAME);
    $baseLen = $maxLen - mb_strlen($extPart, 'UTF-8') - 3;

    if ($baseLen < 5) {
        return mb_substr($filename, 0, $maxLen - 3, 'UTF-8') . '...';
    }
    return mb_substr($base, 0, $baseLen, 'UTF-8') . '...' . $extPart;
}

function displayFileName(string $storedName, int $maxLen = 40): string
{
    $original = getOriginalFileName($storedName);
    $short = shortenFileName($original, $maxLen);
    return htmlspecialchars($short, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ==========================================
// HÀM ĐỌC FILE (RAG)
// ==========================================
function extractPdfText($filePath) {
    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
    if (!file_exists($autoloadPath)) return "";
    require_once $autoloadPath;
    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();
        if (mb_strlen($text) > 10000) $text = mb_substr($text, 0, 10000) . "...[Cắt bớt]";
        return $text;
    } catch (Exception $e) { return ""; }
}

function extractDocxText($filePath) {
    if (!class_exists('ZipArchive')) return "";
    $zip = new ZipArchive();
    if ($zip->open($filePath) === TRUE) {
        $content = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($content) {
            $text = str_replace('</w:p>', "\r\n", $content);
            $text = strip_tags($text);
            if (mb_strlen($text) > 10000) $text = mb_substr($text, 0, 10000) . "...[Cắt bớt]";
            return $text;
        }
    }
    return "";
}

// ==========================================
// API XỬ LÝ UPLOAD (AJAX)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_single') {
    header('Content-Type: application/json; charset=utf-8');
    
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $materialId = (int)($_POST['material_id'] ?? 0);
    
    $autoExtractedText = '';
    $uploadedFileName = '';

    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/';
        $tmpName = $_FILES['file']['tmp_name'];
        $name = $_FILES['file']['name'];
        $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $fullPath = $uploadDir . $fileName;

        if (move_uploaded_file($tmpName, $fullPath)) {
            $uploadedFileName = $fileName;
            
            if ($fileExtension === 'docx') {
                $autoExtractedText = extractDocxText($fullPath);
            } elseif ($fileExtension === 'pdf') {
                $autoExtractedText = extractPdfText($fullPath);
            } elseif ($fileExtension === 'txt') {
                $autoExtractedText = file_get_contents($fullPath);
                if (mb_strlen($autoExtractedText) > 10000) $autoExtractedText = mb_substr($autoExtractedText, 0, 10000) . "...[Cắt bớt]";
            }
        }
    }

    if ($materialId === 0) {
        $stmt = getDB()->prepare("INSERT INTO learning_materials (title, content, file_path, source_type, topic) VALUES (?, ?, ?, 'document', ?)");
        $stmt->execute([$title, "NỘI DUNG TRÍCH XUẤT:\n" . $autoExtractedText, json_encode([$uploadedFileName]), $topic]);
        $newId = getDB()->lastInsertId();
        echo json_encode(['success' => true, 'material_id' => $newId]);
    } else {
        $stmt = getDB()->prepare("SELECT content, file_path FROM learning_materials WHERE id = ?");
        $stmt->execute([$materialId]);
        $row = $stmt->fetch();
        
        $oldFiles = json_decode($row['file_path'] ?? '[]', true) ?: [];
        $oldFiles[] = $uploadedFileName;
        
        $newContent = $row['content'] . "\n\n--- TỪ FILE MỚI ---\n" . $autoExtractedText;
        
        $stmt = getDB()->prepare("UPDATE learning_materials SET content = ?, file_path = ? WHERE id = ?");
        $stmt->execute([$newContent, json_encode($oldFiles), $materialId]);
        
        echo json_encode(['success' => true, 'material_id' => $materialId]);
    }
    exit;
}

// ==========================================
// XỬ LÝ SỬA TÀI LIỆU
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title'] ?? '');
    $topic = trim($_POST['topic'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    $stmtOld = getDB()->prepare("SELECT file_path FROM learning_materials WHERE id = ?");
    $stmtOld->execute([$id]);
    $oldFileJson = $stmtOld->fetchColumn();
    $filePathJson = $oldFileJson; 

    if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
        $uploadedFiles = [];
        $autoExtractedText = '';
        $uploadDir = __DIR__ . '/../uploads/';

        foreach ($_FILES['documents']['name'] as $key => $name) {
            if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                $tmpName = $_FILES['documents']['tmp_name'][$key];
                $fileName = time() . '_' . $key . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $fullPath = $uploadDir . $fileName;

                if (move_uploaded_file($tmpName, $fullPath)) {
                    $uploadedFiles[] = $fileName;
                    if ($fileExtension === 'docx') $autoExtractedText .= "\n--- TỪ FILE: $name ---\n" . extractDocxText($fullPath);
                    elseif ($fileExtension === 'pdf') $autoExtractedText .= "\n--- TỪ FILE: $name ---\n" . extractPdfText($fullPath);
                }
            }
        }
        
        if (!empty($uploadedFiles)) {
            $filePathJson = json_encode($uploadedFiles);
            if (!empty($autoExtractedText)) $content = "NỘI DUNG TRÍCH XUẤT TỪ CÁC FILE MỚI:\n" . $autoExtractedText;
        }
    }

    if ($title && $topic) {
        $stmt = getDB()->prepare("UPDATE learning_materials SET title = ?, content = ?, file_path = ?, topic = ? WHERE id = ?");
        $stmt->execute([$title, $content, $filePathJson, $topic, $id]);
        $message = 'Đã cập nhật tài liệu thành công!';
    }
}

// ==========================================
// LẤY DANH SÁCH TÀI LIỆU (CÓ LỌC THEO BỘ MÔN)
// ==========================================
if ($user['role'] === 'admin' || empty($topics)) {
    // Admin hoặc giáo viên chưa được phân công bộ môn -> Xem tất cả
    $materials = getDB()->query("SELECT * FROM learning_materials ORDER BY id DESC")->fetchAll();
} else {
    // Giáo viên -> Chỉ xem tài liệu thuộc bộ môn của mình
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmtMat = getDB()->prepare("SELECT * FROM learning_materials WHERE topic IN ($inQuery) ORDER BY id DESC");
    $stmtMat->execute($topics);
    $materials = $stmtMat->fetchAll();
}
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
        .file-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 15px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 8px; transition: 0.3s; }
        .file-item.loading { background: #fffbeb; border-color: #fde68a; }
        .file-item.done { background: #f0fdf4; border-color: #bbf7d0; }
        
        /* CSS cho Dropdown File */
        .file-dropdown-menu { max-height: 250px; overflow-y: auto; min-width: 280px; }
        .file-dropdown-item:hover { background-color: #f1f5f9; }
        .file-dropdown-item { white-space: normal; word-break: break-word; }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <?php if ($message): ?><div class="alert alert-success fw-bold"><?= $message ?></div><?php endif; ?>

            <div class="row">
                <!-- FORM THÊM TÀI LIỆU MỚI -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body p-4">
                            <h4 class="mb-3">Thêm Tài liệu mới</h4>
                            
                            <form id="uploadForm">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Chủ đề (Môn học)</label>
                                    <?php if (!empty($topics)): ?>
                                        <select name="topic" id="topicInput" class="form-select" required>
                                            <?php foreach ($topics as $t): ?>
                                                <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="text-muted">Tự động lấy theo bộ môn của bạn.</small>
                                    <?php else: ?>
                                        <input type="text" name="topic" id="topicInput" class="form-control" required placeholder="VD: Cơ sở dữ liệu">
                                    <?php endif; ?>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tên tài liệu</label>
                                    <input type="text" name="title" id="titleInput" class="form-control" required>
                                </div>
                                <div class="mb-3 p-2 bg-light rounded border">
                                    <label class="form-label fw-bold text-success"><i class="fas fa-file-upload"></i> Tải lên nhiều file</label>
                                    <input type="file" id="fileInput" class="form-control form-control-sm" accept=".docx,.pdf,.txt" multiple>
                                    <small class="text-muted">Giữ phím Ctrl để chọn nhiều file.</small>
                                </div>
                                
                                <div id="fileListContainer" class="mb-3"></div>

                                <button type="submit" class="btn btn-primary w-100 fw-bold" id="btnSubmit">Lưu Tài liệu</button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- DANH SÁCH TÀI LIỆU -->
                <div class="col-md-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4">
                            <h4 class="mb-4">Kho tài liệu hiện có (<?= count($materials) ?>)</h4>
                            
                            <?php if (empty($materials)): ?>
                                <div class="alert alert-warning text-center">Chưa có tài liệu nào cho môn học của bạn.</div>
                            <?php else: ?>
                                <div class="list-group">
                                    <?php foreach ($materials as $m): ?>
                                        <div class="list-group-item mb-2 rounded border shadow-sm">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6 class="fw-bold text-primary mb-1">
                                                    <span class="badge bg-secondary me-1"><?= htmlspecialchars($m['topic'] ?? '') ?></span>
                                                    <?= htmlspecialchars($m['title'] ?? '') ?>
                                                </h6>
                                                <small class="text-muted">ID: #<?= $m['id'] ?></small>
                                            </div>
                                            <p class="mb-2 text-muted small"><?= htmlspecialchars(mb_substr($m['content'] ?? '', 0, 150)) ?>...</p>
                                            
                                            <div class="d-flex flex-wrap gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#viewModal<?= $m['id'] ?>">
                                                    <i class="fas fa-eye"></i> Xem nội dung
                                                </button>

                                                <!-- GỘP NHIỀU FILE VÀO 1 DROPDOWN - HIỂN THỊ TÊN GỐC -->
                                                <?php 
                                                    if (!empty($m['file_path'])) {
                                                        $files = json_decode($m['file_path'], true);
                                                        if (is_array($files)) {
                                                            $validFiles = array_values(array_filter($files, fn($f) => !empty($f)));
                                                            $fileCount = count($validFiles);
                                                            if ($fileCount > 0) {
                                                                echo '<div class="dropdown d-inline-block">';
                                                                echo '<button class="btn btn-sm btn-outline-success dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
                                                                echo '<i class="fas fa-paperclip"></i> Tệp đính kèm (' . $fileCount . ')';
                                                                echo '</button>';
                                                                echo '<ul class="dropdown-menu file-dropdown-menu shadow">';
                                                                foreach ($validFiles as $index => $f) {
                                                                    $originalName = getOriginalFileName($f);
                                                                    $displayName  = displayFileName($f, 40);
                                                                    $fullTitle    = htmlspecialchars($originalName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                                                                    echo '<li>';
                                                                    echo '<a class="dropdown-item file-dropdown-item" href="../uploads/' . htmlspecialchars($f, ENT_QUOTES, 'UTF-8') . '" target="_blank" title="' . $fullTitle . '">';
                                                                    echo '<i class="fas fa-download text-success me-2"></i>';
                                                                    echo '<span>' . $displayName . '</span>';
                                                                    echo '</a>';
                                                                    echo '</li>';
                                                                }
                                                                echo '</ul>';
                                                                echo '</div>';
                                                            }
                                                        }
                                                    }
                                                ?>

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
                                                        <h5 class="modal-title">Chi tiết: <?= htmlspecialchars($m['title'] ?? '') ?></h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <div class="p-3 bg-light rounded border" style="white-space: pre-wrap; line-height: 1.6; max-height: 500px; overflow-y: auto;">
                                                            <?= htmlspecialchars($m['content'] ?? '') ?>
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
                                                                <!-- Nếu có bộ môn thì hiển thị select, không thì input text -->
                                                                <?php if (!empty($topics)): ?>
                                                                    <select name="topic" class="form-select" required>
                                                                        <?php foreach ($topics as $t): ?>
                                                                            <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>" <?= ($m['topic'] === $t) ? 'selected' : '' ?>>
                                                                                <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                        <!-- Giữ nguyên topic cũ nếu topic đó không có trong danh sách bộ môn hiện tại -->
                                                                        <?php if (!in_array($m['topic'], $topics)): ?>
                                                                            <option value="<?= htmlspecialchars($m['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>" selected>
                                                                                <?= htmlspecialchars($m['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?> (Cũ)
                                                                            </option>
                                                                        <?php endif; ?>
                                                                    </select>
                                                                <?php else: ?>
                                                                    <input type="text" name="topic" class="form-control" value="<?= htmlspecialchars($m['topic'] ?? '') ?>" required>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Tên tài liệu</label>
                                                                <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($m['title'] ?? '') ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Nội dung (Cho AI)</label>
                                                                <textarea name="content" class="form-control" rows="5" required><?= htmlspecialchars($m['content'] ?? '') ?></textarea>
                                                            </div>
                                                            <div class="mb-3 p-3 bg-light rounded border">
                                                                <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Tải lên File mới (Ghi đè)</label>
                                                                <input type="file" name="documents[]" class="form-control" accept=".docx,.pdf,.txt" multiple>
                                                                <?php if (!empty($m['file_path'])): ?>
                                                                    <small class="text-danger d-block mt-2">Lưu ý: Tải file mới lên sẽ xóa các file cũ của tài liệu này.</small>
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
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('uploadForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const topic = document.getElementById('topicInput').value;
            const title = document.getElementById('titleInput').value;
            const files = document.getElementById('fileInput').files;
            const fileListContainer = document.getElementById('fileListContainer');
            const btnSubmit = document.getElementById('btnSubmit');

            if (!topic || !title || files.length === 0) {
                alert("Vui lòng nhập đủ thông tin và chọn file!");
                return;
            }

            btnSubmit.disabled = true;
            btnSubmit.innerHTML = `<span class="spinner-border spinner-border-sm"></span> Đang xử lý...`;
            fileListContainer.innerHTML = '';

            let currentMaterialId = 0;

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item loading';
                fileItem.innerHTML = `
                    <span><i class="fas fa-file"></i> ${file.name}</span>
                    <span class="spinner-border spinner-border-sm text-warning"></span>
                `;
                fileListContainer.appendChild(fileItem);

                const formData = new FormData();
                formData.append('action', 'upload_single');
                formData.append('topic', topic);
                formData.append('title', title);
                formData.append('material_id', currentMaterialId);
                formData.append('file', file);

                try {
                    const response = await fetch('', { method: 'POST', body: formData });
                    const result = await response.json();

                    if (result.success) {
                        fileItem.className = 'file-item done';
                        fileItem.innerHTML = `
                            <span class="text-success"><i class="fas fa-file"></i> ${file.name}</span>
                            <i class="fas fa-check-circle text-success fs-5"></i>
                        `;
                        if (currentMaterialId === 0) currentMaterialId = result.material_id;
                    } else {
                        throw new Error("Lỗi server");
                    }
                } catch (error) {
                    fileItem.className = 'file-item bg-danger bg-opacity-10';
                    fileItem.innerHTML = `
                        <span class="text-danger"><i class="fas fa-file"></i> ${file.name}</span>
                        <i class="fas fa-times-circle text-danger fs-5"></i>
                    `;
                }
            }

            alert("Đã tải và xử lý xong tất cả các file!");
            window.location.reload();
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>