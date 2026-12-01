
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
// 1. LẤY BỘ MÔN CỦA GIẢNG VIÊN
// ==========================================
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);

$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

// ==========================================
// 2. HÀM TIỆN ÍCH HIỂN THỊ TÊN FILE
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
// 3. HÀM ĐỌC FILE RAG
// ==========================================
function extractPdfText($filePath)
{
    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';

    if (!file_exists($autoloadPath)) {
        return "";
    }

    require_once $autoloadPath;

    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();

        if (mb_strlen($text) > 10000) {
            $text = mb_substr($text, 0, 10000) . "...[Cắt bớt]";
        }

        return $text;
    } catch (Exception $e) {
        return "";
    }
}

function extractDocxText($filePath)
{
    if (!class_exists('ZipArchive')) {
        return "";
    }

    $zip = new ZipArchive();

    if ($zip->open($filePath) === TRUE) {
        $content = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($content) {
            $text = str_replace('</w:p>', "\r\n", $content);
            $text = strip_tags($text);

            if (mb_strlen($text) > 10000) {
                $text = mb_substr($text, 0, 10000) . "...[Cắt bớt]";
            }

            return $text;
        }
    }

    return "";
}

// ==========================================
// 4. HÀM ĐỌC DANH SÁCH FILE
// ==========================================
function getStoredFiles($filePath): array
{
    if (empty($filePath)) {
        return [];
    }

    $files = json_decode($filePath, true);

    if (!is_array($files)) {
        $files = [$filePath];
    }

    return array_values(array_filter($files, function ($file) {
        return is_string($file) && trim($file) !== '';
    }));
}

// ==========================================
// 5. API XỬ LÝ UPLOAD AJAX
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'upload_single'
) {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $topic = trim($_POST['topic'] ?? '');
        $materialId = (int)($_POST['material_id'] ?? 0);

        if ($topic === '') {
            throw new Exception('Vui lòng chọn chủ đề (môn học).');
        }

        if (
            $user['role'] !== 'admin'
            && !empty($topics)
            && !in_array($topic, $topics, true)
        ) {
            throw new Exception('Bạn không có quyền thêm tài liệu cho chủ đề này.');
        }

        if (
            !isset($_FILES['file'])
            || $_FILES['file']['error'] !== UPLOAD_ERR_OK
        ) {
            throw new Exception('Không tải được tệp lên.');
        }

        $uploadDir = __DIR__ . '/../uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $tmpName = $_FILES['file']['tmp_name'];
        $name = basename($_FILES['file']['name']);

        $safeOriginalName = preg_replace('/[^a-zA-Z0-9._-]/', '', $name);

        if ($safeOriginalName === '') {
            throw new Exception('Tên file không hợp lệ.');
        }

        $fileName = time() . '_' . uniqid() . '_' . $safeOriginalName;

        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExtension, ['pdf', 'docx', 'txt'], true)) {
            throw new Exception('Chỉ chấp nhận file PDF, DOCX và TXT.');
        }

        $fullPath = $uploadDir . $fileName;

        if (!move_uploaded_file($tmpName, $fullPath)) {
            throw new Exception('Không thể lưu tệp lên máy chủ.');
        }

        // Tên tài liệu tự động lấy từ tên file
        $title = pathinfo($name, PATHINFO_FILENAME);

        $uploadedFileName = $fileName;
        $autoExtractedText = '';

        if ($fileExtension === 'docx') {
            $autoExtractedText = extractDocxText($fullPath);
        } elseif ($fileExtension === 'pdf') {
            $autoExtractedText = extractPdfText($fullPath);
        } elseif ($fileExtension === 'txt') {
            $autoExtractedText = file_get_contents($fullPath);

            if (mb_strlen($autoExtractedText) > 10000) {
                $autoExtractedText = mb_substr($autoExtractedText, 0, 10000) . "...[Cắt bớt]";
            }
        }

        $db = getDB();

        if ($materialId === 0) {
            $stmt = $db->prepare("
                INSERT INTO learning_materials
                (title, content, file_path, source_type, topic)
                VALUES (?, ?, ?, 'document', ?)
            ");

            $stmt->execute([
                $title,
                "NỘI DUNG TRÍCH XUẤT:\n" . $autoExtractedText,
                json_encode([$uploadedFileName], JSON_UNESCAPED_UNICODE),
                $topic
            ]);

            $newId = $db->lastInsertId();

            echo json_encode([
                'success' => true,
                'material_id' => $newId
            ]);

        } else {
            $stmt = $db->prepare("
                SELECT content, file_path, topic
                FROM learning_materials
                WHERE id = ?
            ");

            $stmt->execute([$materialId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new Exception('Không tìm thấy tài liệu.');
            }

            if ($row['topic'] !== $topic) {
                throw new Exception('Chủ đề của tài liệu không khớp.');
            }

            if (
                $user['role'] !== 'admin'
                && !empty($topics)
                && !in_array($row['topic'], $topics, true)
            ) {
                throw new Exception('Bạn không có quyền chỉnh sửa tài liệu này.');
            }

            $oldFiles = getStoredFiles($row['file_path']);
            $oldFiles[] = $uploadedFileName;

            $newContent = ($row['content'] ?? '')
                . "\n\n--- TỪ FILE MỚI: " . $name . " ---\n"
                . $autoExtractedText;

            $stmt = $db->prepare("
                UPDATE learning_materials
                SET content = ?, file_path = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $newContent,
                json_encode($oldFiles, JSON_UNESCAPED_UNICODE),
                $materialId
            ]);

            echo json_encode([
                'success' => true,
                'material_id' => $materialId
            ]);
        }

    } catch (Exception $e) {
        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }

    exit;
}

// ==========================================
// 6. XỬ LÝ SỬA TÀI LIỆU
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'edit'
) {
    $id = (int)($_POST['id'] ?? 0);
    $topic = trim($_POST['topic'] ?? '');
    $content = $oldMaterial['content'] ?? '';

    $stmtOld = getDB()->prepare("
        SELECT topic, file_path
        FROM learning_materials
        WHERE id = ?
    ");

    $stmtOld->execute([$id]);
    $oldMaterial = $stmtOld->fetch(PDO::FETCH_ASSOC);

    if (!$oldMaterial) {
        $message = 'Không tìm thấy tài liệu!';
    } elseif (
        $user['role'] !== 'admin'
        && !empty($topics)
        && !in_array($oldMaterial['topic'], $topics, true)
    ) {
        $message = 'Bạn không có quyền sửa tài liệu này!';
    } elseif (
        $user['role'] !== 'admin'
        && !empty($topics)
        && !in_array($topic, $topics, true)
    ) {
        $message = 'Bạn không có quyền chuyển tài liệu sang chủ đề này!';
   } elseif ($topic === '') {
    $message = 'Vui lòng chọn chủ đề!';
} else {
        $filePathJson = $oldMaterial['file_path'];

        if (
            isset($_FILES['documents'])
            && !empty($_FILES['documents']['name'][0])
        ) {
            $uploadedFiles = [];
            $autoExtractedText = '';
            $uploadDir = __DIR__ . '/../uploads/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            foreach ($_FILES['documents']['name'] as $key => $name) {
                if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                    $tmpName = $_FILES['documents']['tmp_name'][$key];

                    $safeOriginalName = preg_replace(
                        '/[^a-zA-Z0-9._-]/',
                        '',
                        basename($name)
                    );

                    $fileName = time() . '_' . uniqid() . '_' . $key . '_' . $safeOriginalName;

                    $fileExtension = strtolower(
                        pathinfo($fileName, PATHINFO_EXTENSION)
                    );

                    if (!in_array($fileExtension, ['pdf', 'docx', 'txt'], true)) {
                        continue;
                    }

                    $fullPath = $uploadDir . $fileName;

                    if (move_uploaded_file($tmpName, $fullPath)) {
                        $uploadedFiles[] = $fileName;

                        if ($fileExtension === 'docx') {
                            $autoExtractedText .= "\n--- TỪ FILE: $name ---\n"
                                . extractDocxText($fullPath);
                        } elseif ($fileExtension === 'pdf') {
                            $autoExtractedText .= "\n--- TỪ FILE: $name ---\n"
                                . extractPdfText($fullPath);
                        } elseif ($fileExtension === 'txt') {
                            $text = file_get_contents($fullPath);

                            $autoExtractedText .= "\n--- TỪ FILE: $name ---\n"
                                . mb_substr($text, 0, 10000);
                        }
                    }
                }
            }

            if (!empty($uploadedFiles)) {
                $filePathJson = json_encode(
                    $uploadedFiles,
                    JSON_UNESCAPED_UNICODE
                );

                if ($autoExtractedText !== '') {
                    $content = "NỘI DUNG TRÍCH XUẤT TỪ CÁC FILE MỚI:\n"
                        . $autoExtractedText;
                }
            }
        }

        $stmt = getDB()->prepare("
            UPDATE learning_materials
SET content = ?, file_path = ?, topic = ?
WHERE id = ?
        ");

        $stmt->execute([
            $content,
            $filePathJson,
            $topic,
            $id
        ]);

        $message = 'Đã cập nhật tài liệu thành công!';
    }
}

// ==========================================
// 7. XỬ LÝ XÓA RIÊNG TỆP ĐÍNH KÈM
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete_attachment'
) {
    $id = (int)($_POST['id'] ?? 0);
    $fileToDelete = basename(trim($_POST['file_name'] ?? ''));

    if ($id <= 0 || $fileToDelete === '') {
        $message = 'Thông tin tệp không hợp lệ!';
    } else {
        $db = getDB();

        $stmt = $db->prepare("
            SELECT id, topic, file_path
            FROM learning_materials
            WHERE id = ?
        ");

        $stmt->execute([$id]);
        $material = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$material) {
            $message = 'Không tìm thấy tài liệu!';
        } elseif (
            $user['role'] !== 'admin'
            && !empty($topics)
            && !in_array($material['topic'], $topics, true)
        ) {
            $message = 'Bạn không có quyền xóa tệp này!';
        } else {
            $files = getStoredFiles($material['file_path']);

            $found = false;
            $remainingFiles = [];

            foreach ($files as $file) {
                if (
                    basename($file) === $fileToDelete
                    && !$found
                ) {
                    $found = true;
                    continue;
                }

                $remainingFiles[] = $file;
            }

            if (!$found) {
                $message = 'Tệp không tồn tại trong tài liệu này!';
            } else {
                $newFilePath = !empty($remainingFiles)
                    ? json_encode(
                        array_values($remainingFiles),
                        JSON_UNESCAPED_UNICODE
                    )
                    : null;

                $stmtUpdate = $db->prepare("
                    UPDATE learning_materials
                    SET file_path = ?
                    WHERE id = ?
                ");

                $stmtUpdate->execute([$newFilePath, $id]);

                $stmtCheck = $db->query("
                    SELECT file_path
                    FROM learning_materials
                    WHERE file_path IS NOT NULL
                ");

                $stillUsed = false;

                foreach ($stmtCheck->fetchAll(PDO::FETCH_COLUMN) as $storedPaths) {
                    $paths = getStoredFiles($storedPaths);

                    foreach ($paths as $path) {
                        if (basename($path) === $fileToDelete) {
                            $stillUsed = true;
                            break 2;
                        }
                    }
                }

                $uploadDir = __DIR__ . '/../uploads/';
                $fullPath = $uploadDir . $fileToDelete;

                if (!$stillUsed && is_file($fullPath)) {
                    if (!unlink($fullPath)) {
                        $message = 'Đã gỡ tệp khỏi tài liệu nhưng chưa xóa được file trên máy chủ.';
                    } else {
                        $message = 'Đã xóa tệp đính kèm thành công!';
                    }
                } else {
                    $message = 'Đã gỡ tệp khỏi tài liệu thành công!';
                }
            }
        }
    }
}

// ==========================================
// 8. LẤY DANH SÁCH TÀI LIỆU
// ==========================================
if ($user['role'] === 'admin' || empty($topics)) {
    $materials = getDB()
        ->query("SELECT * FROM learning_materials ORDER BY id DESC")
        ->fetchAll(PDO::FETCH_ASSOC);
} else {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));

    $stmtMat = getDB()->prepare("
        SELECT *
        FROM learning_materials
        WHERE topic IN ($inQuery)
        ORDER BY id DESC
    ");

    $stmtMat->execute(array_values($topics));
    $materials = $stmtMat->fetchAll(PDO::FETCH_ASSOC);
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

        .file-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 8px;
            transition: 0.3s;
        }

        .file-item.loading {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .file-item.done {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        .file-dropdown-menu {
            max-height: 250px;
            overflow-y: auto;
            min-width: 320px;
        }

        .file-dropdown-item:hover {
            background-color: #f1f5f9;
        }

        .file-dropdown-item {
            white-space: normal;
            word-break: break-word;
        }

        .attachment-row {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 4px;
        }

        .attachment-row form {
            margin: 0;
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <div class="main-content">

        <?php if ($message): ?>
            <div class="alert alert-info fw-bold">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="row">

            <!-- FORM THÊM TÀI LIỆU -->
            <div class="col-md-4">

                <div class="card shadow-sm border-0 mb-4">

                    <div class="card-body p-4">

                        <h4 class="mb-3">Thêm Tài liệu mới</h4>

                        <form id="uploadForm">

                            <div class="mb-3">

                                <label class="form-label fw-bold">
                                    Chủ đề (Môn học)
                                </label>

                                <?php if (!empty($topics)): ?>

                                    <select name="topic"
                                            id="topicInput"
                                            class="form-select"
                                            required>

                                        <option value="">-- Chọn chủ đề --</option>

                                        <?php foreach ($topics as $t): ?>
                                            <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>

                                    <small class="text-muted">
                                        Tự động lấy theo bộ môn của bạn.
                                    </small>

                                <?php else: ?>

                                    <input type="text"
                                           name="topic"
                                           id="topicInput"
                                           class="form-control"
                                           required
                                           placeholder="VD: Cơ sở dữ liệu">

                                <?php endif; ?>

                            </div>

                            <div class="mb-3 p-2 bg-light rounded border">

                                <label class="form-label fw-bold text-success">
                                    <i class="fas fa-file-upload"></i>
                                    Tải lên nhiều file
                                </label>

                                <input type="file"
                                       id="fileInput"
                                       class="form-control form-control-sm"
                                       accept=".docx,.pdf,.txt"
                                       multiple>

                                <small class="text-muted">
                                    Giữ phím Ctrl để chọn nhiều file.
                                    Chấp nhận PDF, DOCX, TXT.
                                </small>

                            </div>

                            <div id="fileListContainer" class="mb-3"></div>

                            <button type="submit"
                                    class="btn btn-primary w-100 fw-bold"
                                    id="btnSubmit">

                                <i class="fas fa-cloud-upload-alt me-1"></i>
                                Lưu tài liệu

                            </button>

                        </form>

                    </div>

                </div>

            </div>

            <!-- DANH SÁCH TÀI LIỆU -->
            <div class="col-md-8">

                <div class="card shadow-sm border-0">

                    <div class="card-body p-4">

                        <h4 class="mb-4">
                            Kho tài liệu hiện có (<?= count($materials) ?>)
                        </h4>

                        <?php if (empty($materials)): ?>

                            <div class="alert alert-warning text-center">
                                Chưa có tài liệu nào cho môn học của bạn.
                            </div>

                        <?php else: ?>

                            <div class="list-group">

                                <?php foreach ($materials as $m): ?>

                                    <div class="list-group-item mb-2 rounded border shadow-sm">

                                        <div class="d-flex justify-content-between align-items-center">

                                            <h6 class="fw-bold text-primary mb-2">
    <span class="badge bg-primary fs-6 px-3 py-2">
        <?= htmlspecialchars($m['topic'] ?? '') ?>
    </span>
</h6>

                                            <small class="text-muted">
                                                ID: #<?= (int)$m['id'] ?>
                                            </small>

                                        </div>

                                        <div class="d-flex flex-wrap gap-2">

                                            <!-- DANH SÁCH FILE ĐÍNH KÈM -->
                                            <?php
                                            $validFiles = getStoredFiles($m['file_path'] ?? null);
                                            $fileCount = count($validFiles);
                                            ?>

                                            <?php if ($fileCount > 0): ?>

                                                <div class="dropdown d-inline-block">

                                                    <button class="btn btn-sm btn-outline-success dropdown-toggle"
                                                            type="button"
                                                            data-bs-toggle="dropdown"
                                                            aria-expanded="false">

                                                        <i class="fas fa-paperclip"></i>
                                                        Tệp đính kèm (<?= $fileCount ?>)

                                                    </button>

                                                    <ul class="dropdown-menu file-dropdown-menu shadow p-2">

                                                        <?php foreach ($validFiles as $f): ?>

                                                            <?php
                                                            $safeFile = basename($f);
                                                            $originalName = getOriginalFileName($safeFile);
                                                            $displayName = displayFileName($safeFile, 40);

                                                            $fullTitle = htmlspecialchars(
                                                                $originalName,
                                                                ENT_QUOTES | ENT_SUBSTITUTE,
                                                                'UTF-8'
                                                            );
                                                            ?>

                                                            <li>

                                                                <div class="attachment-row">

                                                                    <a class="dropdown-item file-dropdown-item flex-grow-1"
                                                                       href="../uploads/<?= rawurlencode($safeFile) ?>"
                                                                       target="_blank"
                                                                       title="<?= $fullTitle ?>">

                                                                        <i class="fas fa-download text-success me-2"></i>

                                                                        <span><?= $displayName ?></span>

                                                                    </a>

                                                                    <!-- XÓA RIÊNG TỆP -->
                                                                    <form method="POST"
                                                                          onsubmit="return confirm('Bạn có chắc chắn muốn xóa tệp này không?');">

                                                                        <input type="hidden"
                                                                               name="action"
                                                                               value="delete_attachment">

                                                                        <input type="hidden"
                                                                               name="id"
                                                                               value="<?= (int)$m['id'] ?>">

                                                                        <input type="hidden"
                                                                               name="file_name"
                                                                               value="<?= htmlspecialchars($safeFile, ENT_QUOTES, 'UTF-8') ?>">

                                                                        <button type="submit"
                                                                                class="btn btn-sm btn-outline-danger"
                                                                                title="Xóa tệp này">

                                                                            <i class="fas fa-trash-alt"></i>

                                                                        </button>

                                                                    </form>

                                                                </div>

                                                            </li>

                                                        <?php endforeach; ?>

                                                    </ul>

                                                </div>

                                            <?php endif; ?>

                                            <!-- SỬA -->
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-warning"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal<?= (int)$m['id'] ?>">

                                                <i class="fas fa-edit"></i>
                                                Sửa

                                            </button>

                                        </div>

                                    </div>

                                    <!-- MODAL XEM NỘI DUNG -->
                                    <div class="modal fade"
                                         id="viewModal<?= (int)$m['id'] ?>"
                                         tabindex="-1">

                                        <div class="modal-dialog modal-lg">

                                            <div class="modal-content">

                                                <div class="modal-header bg-info text-white">

                                                    <h5 class="modal-title">
                                                        Chi tiết: <?= htmlspecialchars($m['title'] ?? '') ?>
                                                    </h5>

                                                    <button type="button"
                                                            class="btn-close btn-close-white"
                                                            data-bs-dismiss="modal">
                                                    </button>

                                                </div>

                                                <div class="modal-body p-4">

                                                    <div class="p-3 bg-light rounded border"
                                                         style="white-space: pre-wrap; line-height: 1.6; max-height: 500px; overflow-y: auto;">

                                                        <?= htmlspecialchars($m['content'] ?? '') ?>

                                                    </div>

                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                    <!-- MODAL SỬA -->
                                    <div class="modal fade"
                                         id="editModal<?= (int)$m['id'] ?>"
                                         tabindex="-1">

                                        <div class="modal-dialog">

                                            <div class="modal-content">

                                                <form method="POST" enctype="multipart/form-data">

                                                    <input type="hidden"
                                                           name="action"
                                                           value="edit">

                                                    <input type="hidden"
                                                           name="id"
                                                           value="<?= (int)$m['id'] ?>">

                                                    <div class="modal-header bg-warning text-dark">

                                                        <h5 class="modal-title">
                                                            Chỉnh sửa tài liệu
                                                        </h5>

                                                        <button type="button"
                                                                class="btn-close"
                                                                data-bs-dismiss="modal">
                                                        </button>

                                                    </div>

                                                    <div class="modal-body">

                                                        <div class="mb-3">

                                                            <label class="form-label fw-bold">
                                                                Chủ đề
                                                            </label>

                                                            <?php if (!empty($topics)): ?>

                                                                <select name="topic"
                                                                        class="form-select"
                                                                        required>

                                                                    <?php foreach ($topics as $t): ?>

                                                                        <option value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>"
                                                                            <?= ($m['topic'] === $t) ? 'selected' : '' ?>>

                                                                            <?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>

                                                                        </option>

                                                                    <?php endforeach; ?>

                                                                    <?php if (!in_array($m['topic'], $topics, true)): ?>

                                                                        <option value="<?= htmlspecialchars($m['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                                                selected>

                                                                            <?= htmlspecialchars($m['topic'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                                            (Cũ)

                                                                        </option>

                                                                    <?php endif; ?>

                                                                </select>

                                                            <?php else: ?>

                                                                <input type="text"
                                                                       name="topic"
                                                                       class="form-control"
                                                                       value="<?= htmlspecialchars($m['topic'] ?? '') ?>"
                                                                       required>

                                                            <?php endif; ?>

                                                        </div>


                                                        <div class="mb-3 p-3 bg-light rounded border">

                                                            <label class="form-label fw-bold text-success">

                                                                <i class="fas fa-paperclip"></i>
                                                                Tải lên file mới (Thay thế)

                                                            </label>

                                                            <input type="file"
                                                                   name="documents[]"
                                                                   class="form-control"
                                                                   accept=".docx,.pdf,.txt"
                                                                   multiple>

                                                            <small class="text-muted d-block mt-2">
                                                                Nếu tải file mới, danh sách tệp đính kèm hiện tại sẽ được thay thế.
                                                            </small>

                                                        </div>

                                                    </div>

                                                    <div class="modal-footer">

                                                        <button type="button"
                                                                class="btn btn-secondary"
                                                                data-bs-dismiss="modal">

                                                            Hủy

                                                        </button>

                                                        <button type="submit"
                                                                class="btn btn-primary">

                                                            Lưu thay đổi

                                                        </button>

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

<!-- JAVASCRIPT UPLOAD AJAX -->
<script>
document.getElementById('uploadForm').addEventListener('submit', async function(e) {

    e.preventDefault();

    const topic = document.getElementById('topicInput').value;
    const files = document.getElementById('fileInput').files;

    const fileListContainer = document.getElementById('fileListContainer');
    const btnSubmit = document.getElementById('btnSubmit');

    if (!topic || files.length === 0) {
        alert("Vui lòng chọn chủ đề và ít nhất một file!");
        return;
    }

    btnSubmit.disabled = true;

    btnSubmit.innerHTML = `
        <span class="spinner-border spinner-border-sm"></span>
        Đang xử lý...
    `;

    fileListContainer.innerHTML = '';

    let currentMaterialId = 0;
    let successCount = 0;

    for (let i = 0; i < files.length; i++) {

        const file = files[i];

        const fileItem = document.createElement('div');
        fileItem.className = 'file-item loading';

        const fileName = document.createElement('span');
        fileName.textContent = file.name;

        const spinner = document.createElement('span');
        spinner.className = 'spinner-border spinner-border-sm text-warning';

        fileItem.appendChild(fileName);
        fileItem.appendChild(spinner);

        fileListContainer.appendChild(fileItem);

        const formData = new FormData();

        formData.append('action', 'upload_single');
        formData.append('topic', topic);
        formData.append('material_id', currentMaterialId);
        formData.append('file', file);

        try {

            const response = await fetch('', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Lỗi server');
            }

            fileItem.className = 'file-item done';
            fileItem.innerHTML = '';

            const successName = document.createElement('span');
            successName.className = 'text-success';
            successName.textContent = file.name;

            const icon = document.createElement('i');
            icon.className = 'fas fa-check-circle text-success fs-5';

            fileItem.appendChild(successName);
            fileItem.appendChild(icon);

            successCount++;

            if (currentMaterialId === 0) {
                currentMaterialId = result.material_id;
            }

        } catch (error) {

            fileItem.className = 'file-item bg-danger bg-opacity-10';
            fileItem.innerHTML = '';

            const errorName = document.createElement('span');
            errorName.className = 'text-danger';
            errorName.textContent = file.name + ' - ' + error.message;

            fileItem.appendChild(errorName);
        }
    }

    if (successCount === files.length) {
        alert("Đã tải và xử lý xong tất cả các file!");
    } else {
        alert(`Đã tải thành công ${successCount}/${files.length} file.`);
    }

    window.location.reload();

});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
