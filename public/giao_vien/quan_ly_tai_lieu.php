<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$db = getDB();
$message = '';

// ==========================================
// 1. LẤY BỘ MÔN CỦA GIẢNG VIÊN
// ==========================================
$stmtUser = $db->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept))));

// ==========================================
// 2. HÀM TIỆN ÍCH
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
        return mb_substr($filename, 0, max(1, $maxLen - 3), 'UTF-8') . '...';
    }

    return mb_substr($base, 0, $baseLen, 'UTF-8') . '...' . $extPart;
}

function displayFileName(string $storedName, int $maxLen = 40): string
{
    return htmlspecialchars(
        shortenFileName(getOriginalFileName($storedName), $maxLen),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function extractPdfText(string $filePath): string
{
    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';

    if (!file_exists($autoloadPath)) {
        return '';
    }

    require_once $autoloadPath;

    try {
        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();

        if (mb_strlen($text, 'UTF-8') > 10000) {
            $text = mb_substr($text, 0, 10000, 'UTF-8') . "...[Cắt bớt]";
        }

        return $text;
    } catch (Throwable $e) {
        return '';
    }
}

function extractDocxText(string $filePath): string
{
    if (!class_exists('ZipArchive')) {
        return '';
    }

    $zip = new ZipArchive();

    if ($zip->open($filePath) === true) {
        $content = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($content !== false) {
            $content = str_replace('</w:p>', "\r\n", $content);
            $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_XML1, 'UTF-8');

            if (mb_strlen($text, 'UTF-8') > 10000) {
                $text = mb_substr($text, 0, 10000, 'UTF-8') . "...[Cắt bớt]";
            }

            return $text;
        }
    }

    return '';
}

function getStoredFiles($filePath): array
{
    if (empty($filePath)) {
        return [];
    }

    $files = json_decode((string)$filePath, true);

    if (!is_array($files)) {
        $files = [$filePath];
    }

    return array_values(array_filter($files, static function ($file) {
        return is_string($file) && trim($file) !== '';
    }));
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function extractUploadedText(string $extension, string $fullPath): string
{
    if ($extension === 'pdf') {
        return extractPdfText($fullPath);
    }

    if ($extension === 'docx') {
        return extractDocxText($fullPath);
    }

    if ($extension === 'txt') {
        $text = file_get_contents($fullPath);
        if ($text === false) {
            return '';
        }

        if (mb_strlen($text, 'UTF-8') > 10000) {
            $text = mb_substr($text, 0, 10000, 'UTF-8') . "...[Cắt bớt]";
        }

        return $text;
    }

    return '';
}

function canManageTopic(array $user, array $topics, string $topic): bool
{
    return ($user['role'] ?? '') === 'admin'
        || empty($topics)
        || in_array($topic, $topics, true);
}

function canManageMaterial(array $user, array $topics, array $material): bool
{
    return canManageTopic($user, $topics, (string)($material['topic'] ?? ''));
}

// ==========================================
// 3. API UPLOAD AJAX TỪNG FILE
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'upload_single'
) {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $topic = trim((string)($_POST['topic'] ?? ''));
        $materialId = (int)($_POST['material_id'] ?? 0);

        if ($topic === '') {
            throw new Exception('Vui lòng chọn chủ đề (môn học).');
        }

        if (!canManageTopic($user, $topics, $topic)) {
            throw new Exception('Bạn không có quyền thêm tài liệu cho chủ đề này.');
        }

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Không tải được tệp lên.');
        }

        $tmpName = $_FILES['file']['tmp_name'];
        $originalName = basename((string)$_FILES['file']['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, ['pdf', 'docx', 'txt'], true)) {
            throw new Exception('Chỉ chấp nhận file PDF, DOCX và TXT.');
        }

        $safeOriginalName = preg_replace('/[^a-zA-Z0-9._-]/', '', $originalName);
        if ($safeOriginalName === '') {
            $safeOriginalName = 'tai_lieu.' . $extension;
        }

        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new Exception('Không thể tạo thư mục tải lên.');
        }

        $fileName = time() . '_' . bin2hex(random_bytes(6)) . '_' . $safeOriginalName;
        $fullPath = $uploadDir . $fileName;

        if (!move_uploaded_file($tmpName, $fullPath)) {
            throw new Exception('Không thể lưu tệp lên máy chủ.');
        }

        $title = pathinfo($originalName, PATHINFO_FILENAME);
        $extractedText = extractUploadedText($extension, $fullPath);

        if ($materialId === 0) {
            $stmt = $db->prepare("
                INSERT INTO learning_materials
                    (title, content, file_path, source_type, topic)
                VALUES (?, ?, ?, 'document', ?)
            ");

            $stmt->execute([
                $title,
                "NỘI DUNG TRÍCH XUẤT:\n" . $extractedText,
                json_encode([$fileName], JSON_UNESCAPED_UNICODE),
                $topic
            ]);

            $newId = (int)$db->lastInsertId();

            echo json_encode([
                'success' => true,
                'material_id' => $newId
            ], JSON_UNESCAPED_UNICODE);
        } else {
            $stmt = $db->prepare("
                SELECT id, content, file_path, topic
                FROM learning_materials
                WHERE id = ?
            ");
            $stmt->execute([$materialId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new Exception('Không tìm thấy tài liệu.');
            }

            if ((string)$row['topic'] !== $topic) {
                throw new Exception('Chủ đề của tài liệu không khớp.');
            }

            if (!canManageMaterial($user, $topics, $row)) {
                throw new Exception('Bạn không có quyền chỉnh sửa tài liệu này.');
            }

            $oldFiles = getStoredFiles($row['file_path']);
            $oldFiles[] = $fileName;

            $newContent = (string)($row['content'] ?? '')
                . "\n\n--- TỪ FILE MỚI: " . $originalName . " ---\n"
                . $extractedText;

            $stmt = $db->prepare("
                UPDATE learning_materials
                SET content = ?, file_path = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $newContent,
                json_encode(array_values($oldFiles), JSON_UNESCAPED_UNICODE),
                $materialId
            ]);

            echo json_encode([
                'success' => true,
                'material_id' => $materialId
            ], JSON_UNESCAPED_UNICODE);
        }
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }

    exit;
}

// ==========================================
// 4. XỬ LÝ SỬA TÀI LIỆU
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'edit'
) {
    $id = (int)($_POST['id'] ?? 0);
    $topic = trim((string)($_POST['topic'] ?? ''));

    $stmtOld = $db->prepare("
        SELECT id, content, topic, file_path
        FROM learning_materials
        WHERE id = ?
    ");
    $stmtOld->execute([$id]);
    $oldMaterial = $stmtOld->fetch(PDO::FETCH_ASSOC);

    if (!$oldMaterial) {
        $message = 'Không tìm thấy tài liệu!';
    } elseif (!canManageMaterial($user, $topics, $oldMaterial)) {
        $message = 'Bạn không có quyền sửa tài liệu này!';
    } elseif ($topic === '') {
        $message = 'Vui lòng chọn chủ đề!';
    } elseif (!canManageTopic($user, $topics, $topic)) {
        $message = 'Bạn không có quyền chuyển tài liệu sang chủ đề này!';
    } else {
        // Mặc định giữ nguyên nội dung và danh sách file hiện tại.
        $content = (string)($oldMaterial['content'] ?? '');
        $filePathJson = $oldMaterial['file_path'];
        $hasNewFiles = isset($_FILES['documents'])
            && isset($_FILES['documents']['name'])
            && is_array($_FILES['documents']['name'])
            && !empty($_FILES['documents']['name'][0]);

        if ($hasNewFiles) {
            $uploadedFiles = [];
            $autoExtractedText = '';
            $uploadDir = __DIR__ . '/../uploads/';

            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                $message = 'Không thể tạo thư mục tải lên!';
            } else {
                foreach ($_FILES['documents']['name'] as $key => $name) {
                    $error = $_FILES['documents']['error'][$key] ?? UPLOAD_ERR_NO_FILE;

                    if ($error === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }

                    if ($error !== UPLOAD_ERR_OK) {
                        continue;
                    }

                    $originalName = basename((string)$name);
                    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

                    if (!in_array($extension, ['pdf', 'docx', 'txt'], true)) {
                        continue;
                    }

                    $safeOriginalName = preg_replace('/[^a-zA-Z0-9._-]/', '', $originalName);
                    if ($safeOriginalName === '') {
                        $safeOriginalName = 'tai_lieu.' . $extension;
                    }

                    $tmpName = $_FILES['documents']['tmp_name'][$key];
                    $fileName = time() . '_' . bin2hex(random_bytes(6)) . '_' . $key . '_' . $safeOriginalName;
                    $fullPath = $uploadDir . $fileName;

                    if (move_uploaded_file($tmpName, $fullPath)) {
                        $uploadedFiles[] = $fileName;
                        $autoExtractedText .= "\n--- TỪ FILE: " . $originalName . " ---\n"
                            . extractUploadedText($extension, $fullPath);
                    }
                }

                if (!empty($uploadedFiles)) {
                    // Giữ đúng hành vi cũ: có file mới thì thay danh sách file đính kèm.
                    $filePathJson = json_encode($uploadedFiles, JSON_UNESCAPED_UNICODE);
                    if ($autoExtractedText !== '') {
                        $content = "NỘI DUNG TRÍCH XUẤT TỪ CÁC FILE MỚI:\n" . $autoExtractedText;
                    }
                }
            }
        }

        if ($message === '') {
            $stmt = $db->prepare("
                UPDATE learning_materials
                SET content = ?, file_path = ?, topic = ?
                WHERE id = ?
            ");
            $stmt->execute([$content, $filePathJson, $topic, $id]);
            $message = 'Đã cập nhật tài liệu thành công!';
        }
    }
}

// ==========================================
// 5. XỬ LÝ XÓA RIÊNG TỆP ĐÍNH KÈM
// ==========================================
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete_attachment'
) {
    $id = (int)($_POST['id'] ?? 0);
    $fileToDelete = basename(trim((string)($_POST['file_name'] ?? '')));

    if ($id <= 0 || $fileToDelete === '') {
        $message = 'Thông tin tệp không hợp lệ!';
    } else {
        $stmt = $db->prepare("
            SELECT id, topic, file_path
            FROM learning_materials
            WHERE id = ?
        ");
        $stmt->execute([$id]);
        $material = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$material) {
            $message = 'Không tìm thấy tài liệu!';
        } elseif (!canManageMaterial($user, $topics, $material)) {
            $message = 'Bạn không có quyền xóa tệp này!';
        } else {
            $files = getStoredFiles($material['file_path']);
            $found = false;
            $remainingFiles = [];

            foreach ($files as $file) {
                if (basename($file) === $fileToDelete && !$found) {
                    $found = true;
                    continue;
                }
                $remainingFiles[] = $file;
            }

            if (!$found) {
                $message = 'Tệp không tồn tại trong tài liệu này!';
            } else {
                $newFilePath = !empty($remainingFiles)
                    ? json_encode(array_values($remainingFiles), JSON_UNESCAPED_UNICODE)
                    : null;

                $stmtUpdate = $db->prepare("
                    UPDATE learning_materials
                    SET file_path = ?
                    WHERE id = ?
                ");
                $stmtUpdate->execute([$newFilePath, $id]);

                // Chỉ xóa file vật lý nếu không còn tài liệu nào tham chiếu đến file đó.
                $stmtCheck = $db->query("
                    SELECT file_path
                    FROM learning_materials
                    WHERE file_path IS NOT NULL
                ");

                $stillUsed = false;
                foreach ($stmtCheck->fetchAll(PDO::FETCH_COLUMN) as $storedPaths) {
                    foreach (getStoredFiles($storedPaths) as $path) {
                        if (basename($path) === $fileToDelete) {
                            $stillUsed = true;
                            break 2;
                        }
                    }
                }

                $fullPath = __DIR__ . '/../uploads/' . $fileToDelete;

                if (!$stillUsed && is_file($fullPath)) {
                    $message = unlink($fullPath)
                        ? 'Đã xóa tệp đính kèm thành công!'
                        : 'Đã gỡ tệp khỏi tài liệu nhưng chưa xóa được file trên máy chủ.';
                } else {
                    $message = 'Đã gỡ tệp khỏi tài liệu thành công!';
                }
            }
        }
    }
}

// ==========================================
// 6. LẤY DANH SÁCH TÀI LIỆU
// ==========================================
if ($user['role'] === 'admin' || empty($topics)) {
    $materials = $db
        ->query("SELECT * FROM learning_materials ORDER BY id DESC")
        ->fetchAll(PDO::FETCH_ASSOC);
} else {
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmtMat = $db->prepare("
        SELECT *
        FROM learning_materials
        WHERE topic IN ($inQuery)
        ORDER BY id DESC
    ");
    $stmtMat->execute($topics);
    $materials = $stmtMat->fetchAll(PDO::FETCH_ASSOC);
}

$totalTopics = count(array_unique(array_filter(array_column($materials, 'topic'))));
$totalFiles = 0;
foreach ($materials as $material) {
    $totalFiles += count(getStoredFiles($material['file_path'] ?? null));
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kho tài liệu - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        
:root {
    --edura-primary: #4361ee;
    --edura-primary-dark: #3048c5;
    --edura-bg: #f1f5f9;
    --edura-text: #1e293b;
    --edura-muted: #64748b;
    --edura-border: #e2e8f0;
    --edura-shadow: 0 5px 20px rgba(15, 23, 42, .045);
}

/* ===== NỀN VÀ BỐ CỤC ===== */
body {
    background: var(--edura-bg);
    font-family: 'Segoe UI', sans-serif;
    color: var(--edura-text);
    overflow-x: hidden;
    margin: 0;
}

.wrapper {
    display: flex;
    width: 100%;
    min-height: calc(100vh - 64px);
}

.main-content {
    flex: 1;
    min-width: 0;
    padding: 32px;
    overflow-x: auto;
}

/* ===== TIÊU ĐỀ TRANG ===== */
.page-heading {
    margin-bottom: 28px;
    padding: 25px 28px;
    background: linear-gradient(120deg, #ffffff 0%, #f5f8ff 100%);
    border: 1px solid #e5eaf5;
    border-radius: 18px;
    box-shadow: var(--edura-shadow);
}

.page-heading h2 {
    font-size: 25px;
    font-weight: 750;
    letter-spacing: -.5px;
    color: var(--edura-text);
    margin-bottom: 0;
}

.page-heading p {
    color: var(--edura-muted);
    margin: 7px 0 0;
    font-size: 14px;
    line-height: 1.6;
}

/* ===== THẺ THỐNG KÊ ===== */
.stat-card {
    height: 100%;
    min-height: 155px;
    padding: 22px;
    background: #fff;
    border: 1px solid var(--edura-border);
    border-radius: 17px;
    box-shadow: var(--edura-shadow);
    transition: transform .2s ease, box-shadow .2s ease;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(15, 23, 42, .09);
}

.stat-icon,
.material-icon {
    width: 48px;
    height: 48px;
    min-width: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    font-size: 20px;
}

.stat-number {
    font-size: 29px;
    font-weight: 800;
    margin: 12px 0 2px;
    color: var(--edura-text);
    line-height: 1.2;
}

.stat-label {
    color: var(--edura-muted);
    font-size: 13px;
    font-weight: 500;
}

/* ===== KHUNG NỘI DUNG ===== */
.content-card {
    background: #fff;
    border: 1px solid var(--edura-border);
    border-radius: 18px;
    box-shadow: var(--edura-shadow);
    overflow: hidden;
    margin-bottom: 24px;
    transition: box-shadow .2s ease;
}

.content-card-header {
    padding: 23px 25px;
    border-bottom: 1px solid #edf0f5;
    background: #fff;
}

.content-card-header h5 {
    font-size: 17px;
    font-weight: 750;
    color: var(--edura-text);
    margin: 0;
}

.content-card-header small {
    display: inline-block;
    margin-top: 6px;
    color: var(--edura-muted);
}

.content-card-body {
    padding: 25px;
}

/* ===== FORM ===== */
.form-label {
    color: #334155;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 8px;
}

.form-control,
.form-select {
    border: 1px solid #dce3ed;
    border-radius: 10px;
    padding: 11px 13px;
    font-size: 14px;
    color: #334155;
    background-color: #fff;
    transition: border-color .2s, box-shadow .2s;
}

.form-control::placeholder {
    color: #a0aaba;
}

.form-control:focus,
.form-select:focus {
    border-color: var(--edura-primary);
    box-shadow: 0 0 0 3px rgba(67, 97, 238, .11);
}

/* ===== KHU VỰC UPLOAD ===== */
.upload-zone {
    display: block;
    border: 2px dashed #c5d2f5;
    background: linear-gradient(145deg, #f8faff, #f2f6ff);
    border-radius: 16px;
    padding: 32px 15px;
    text-align: center;
    cursor: pointer;
    transition: all .2s ease;
}

.upload-zone:hover,
.upload-zone.dragover {
    border-color: var(--edura-primary);
    background: #edf3ff;
    transform: translateY(-2px);
}

.upload-icon {
    font-size: 38px;
    color: var(--edura-primary);
    margin-bottom: 13px;
}

.upload-zone strong {
    display: block;
    color: var(--edura-text);
    margin-bottom: 7px;
    font-size: 14px;
}

.upload-zone small {
    color: var(--edura-muted);
    font-size: 12px;
}

.upload-zone .badge {
    padding: 6px 10px;
    border-radius: 7px;
}

/* ===== NÚT CHÍNH ===== */
.btn-edura {
    background: linear-gradient(135deg, #4361ee, #3653d9);
    color: #fff;
    border: none;
    border-radius: 11px;
    padding: 12px 18px;
    font-weight: 650;
    font-size: 14px;
    box-shadow: 0 4px 10px rgba(67, 97, 238, .18);
    transition: all .2s ease;
}

.btn-edura:hover {
    background: linear-gradient(135deg, #3653d9, #3048c5);
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 7px 15px rgba(67, 97, 238, .25);
}

.btn-edura:disabled {
    opacity: .7;
    transform: none;
}

/* ===== DANH SÁCH TÀI LIỆU ===== */
.material-card {
    border: 1px solid var(--edura-border);
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 14px;
    background: #fff;
    transition: all .2s ease;
}

.material-card:hover {
    border-color: #bdccfa;
    box-shadow: 0 8px 22px rgba(35, 48, 80, .07);
    transform: translateY(-2px);
}

.material-icon {
    background: #edf2ff;
    color: var(--edura-primary);
}

.material-topic {
    display: inline-block;
    background: #edf2ff;
    color: #3655cc;
    border-radius: 7px;
    padding: 5px 10px;
    font-size: 12px;
    font-weight: 700;
}

.material-id {
    color: var(--edura-muted);
    font-size: 12px;
}

.material-card h6 {
    color: #26344d;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.material-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 17px;
    padding-top: 14px;
    border-top: 1px solid #f0f2f6;
}

.material-actions .btn {
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    padding: 7px 11px;
}

/* ===== TỆP ĐÍNH KÈM ===== */
.file-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 11px 13px;
    background: #f8fafc;
    border: 1px solid var(--edura-border);
    border-radius: 10px;
    margin-bottom: 8px;
    font-size: 13px;
}

.file-item span:first-child {
    overflow-wrap: anywhere;
}

.file-item.loading {
    background: #fffbeb;
    border-color: #fde68a;
}

.file-item.done {
    background: #f0fdf4;
    border-color: #bbf7d0;
}

.file-item.error {
    background: #fef2f2;
    border-color: #fecaca;
}

.file-dropdown-menu {
    max-height: 250px;
    overflow-y: auto;
    min-width: 320px;
    border: 1px solid var(--edura-border);
    border-radius: 11px;
}

.file-dropdown-item {
    white-space: normal;
    word-break: break-word;
    font-size: 13px;
}

.file-dropdown-item:hover {
    background: #f1f5f9;
}

.attachment-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px;
}

.attachment-row form {
    margin: 0;
    flex-shrink: 0;
}

/* ===== TÌM KIẾM ===== */
.search-box {
    position: relative;
}

.search-box input {
    padding-left: 39px;
}

.search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    z-index: 2;
}

/* ===== TRẠNG THÁI TRỐNG ===== */
.empty-state {
    text-align: center;
    padding: 55px 15px;
    color: var(--edura-muted);
}

.empty-state > i {
    font-size: 46px;
    color: #cbd5e1;
    margin-bottom: 17px;
}

.empty-state h5,
.empty-state h6 {
    color: #334155;
    font-weight: 700;
}

.empty-state p {
    font-size: 13px;
    margin-bottom: 0;
}

/* ===== THÔNG BÁO ===== */
.alert {
    border: none;
    border-radius: 12px;
    box-shadow: var(--edura-shadow);
    padding: 15px 18px;
}

/* ===== MODAL ===== */
.modal-content {
    border: none;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 18px 50px rgba(15, 23, 42, .16);
}

.modal-header,
.modal-footer {
    padding: 19px 23px;
}

.modal-header .modal-title {
    font-weight: 700;
}

.modal-body {
    padding: 24px;
}

.modal-footer {
    border-top: 1px solid #edf0f5;
}

.modal-footer .btn {
    border-radius: 9px;
    padding: 9px 15px;
    font-weight: 600;
}

/* ===== BADGE ===== */
.badge {
    font-weight: 650;
    letter-spacing: .1px;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1199px) {
    .main-content {
        padding: 25px;
    }
}

@media (max-width: 991px) {
    .main-content {
        padding: 20px;
    }

    .page-heading {
        padding: 22px;
    }
}

@media (max-width: 576px) {
    .main-content {
        padding: 14px;
    }

    .page-heading {
        padding: 19px;
        margin-bottom: 20px;
    }

    .page-heading h2 {
        font-size: 21px;
    }

    .content-card-body,
    .content-card-header {
        padding: 17px;
    }

    .stat-card {
        min-height: 135px;
        padding: 17px;
    }

    .stat-number {
        font-size: 25px;
    }

    .material-card {
        padding: 15px;
    }

    .material-card > .d-flex {
        align-items: flex-start !important;
    }

    .file-dropdown-menu {
        min-width: min(320px, 85vw);
    }

    .material-actions .btn {
        font-size: 11px;
    }
}

    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="main-content">

        <?php if ($message !== ''): ?>
            <div class="alert alert-info alert-dismissible fade show fw-semibold" role="alert">
                <i class="fas fa-circle-info me-2"></i><?= e($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- TIÊU ĐỀ TRANG -->
        <div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2><i class="fas fa-folder-open text-primary me-2"></i>Kho tài liệu học tập</h2>
                <p>Quản lý tài liệu giảng dạy và nguồn kiến thức cho hệ thống Edura AI.</p>
            </div>

            <span class="badge rounded-pill text-bg-primary px-3 py-2">
                <i class="fas fa-robot me-1"></i> AI Knowledge Base
            </span>
        </div>

        <!-- THỐNG KÊ -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#edf2ff;color:#4361ee;">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="stat-number"><?= count($materials) ?></div>
                    <div class="stat-label">Tổng số tài liệu</div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#e9f9f1;color:#16a36a;">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="stat-number"><?= $totalTopics ?></div>
                    <div class="stat-label">Môn học có tài liệu</div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background:#fff4e8;color:#ed9236;">
                        <i class="fas fa-paperclip"></i>
                    </div>
                    <div class="stat-number"><?= $totalFiles ?></div>
                    <div class="stat-label">Tổng tệp đính kèm</div>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <!-- KHU VỰC UPLOAD -->
            <div class="col-xl-4 col-lg-5">
                <section class="content-card">
                    <div class="content-card-header">
                        <h5><i class="fas fa-cloud-upload-alt text-primary me-2"></i>Thêm tài liệu mới</h5>
                        <small class="text-muted">Tải tài liệu lên kho kiến thức Edura AI</small>
                    </div>

                    <div class="content-card-body">
                        <form id="uploadForm">
                            <div class="mb-4">
                                <label class="form-label">Chủ đề / Môn học</label>

                                <?php if (!empty($topics)): ?>
                                    <select name="topic" id="topicInput" class="form-select" required>
                                        <option value="">-- Chọn môn học --</option>
                                        <?php foreach ($topics as $topic): ?>
                                            <option value="<?= e($topic) ?>"><?= e($topic) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted d-block mt-2">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Danh sách môn học được lấy theo bộ môn của bạn.
                                    </small>
                                <?php else: ?>
                                    <input type="text" name="topic" id="topicInput"
                                           class="form-control" required
                                           placeholder="Ví dụ: Cơ sở dữ liệu">
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Tệp tài liệu</label>

                                <label for="fileInput" class="upload-zone w-100">
                                    <div class="upload-icon">
                                        <i class="fas fa-cloud-arrow-up"></i>
                                    </div>
                                    <strong>Kéo thả tài liệu vào đây</strong>
                                    <small>Hoặc nhấn để chọn file từ máy tính</small>

                                    <div class="mt-3">
                                        <span class="badge bg-danger-subtle text-danger">PDF</span>
                                        <span class="badge bg-primary-subtle text-primary">DOCX</span>
                                        <span class="badge bg-success-subtle text-success">TXT</span>
                                    </div>

                                    <input type="file" id="fileInput" class="d-none"
                                           accept=".docx,.pdf,.txt" multiple>
                                </label>

                                <small class="text-muted d-block mt-2">
                                    Có thể chọn nhiều tệp cùng lúc.
                                </small>
                            </div>

                            <div id="selectedFileInfo" class="small text-muted mb-3">
                                Chưa chọn tệp nào.
                            </div>

                            <div id="fileListContainer" class="mb-3"></div>

                            <button type="submit" class="btn btn-edura w-100" id="btnSubmit">
                                <i class="fas fa-upload me-2"></i>Tải lên tài liệu
                            </button>
                        </form>
                    </div>
                </section>

                <section class="content-card">
                    <div class="content-card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="material-icon">
                                <i class="fas fa-brain"></i>
                            </div>
                            <div>
                                <strong>Edura AI Knowledge Base</strong>
                                <p class="small text-muted mb-0">
                                    Nội dung PDF, DOCX và TXT được trích xuất để hỗ trợ truy xuất kiến thức.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- DANH SÁCH TÀI LIỆU -->
            <div class="col-xl-8 col-lg-7">
                <section class="content-card">
                    <div class="content-card-header">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h5><i class="fas fa-layer-group text-primary me-2"></i>Danh sách tài liệu</h5>
                                <small class="text-muted">Quản lý các tài liệu đã được tải lên</small>
                            </div>

                            <span class="badge bg-primary rounded-pill px-3 py-2">
                                <?= count($materials) ?> tài liệu
                            </span>
                        </div>

                        <div class="row g-2 mt-3">
                            <div class="col-md-7">
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" id="materialSearch" class="form-control"
                                           placeholder="Tìm theo tên, môn học hoặc mã tài liệu...">
                                </div>
                            </div>

                            <div class="col-md-5">
                                <select id="topicFilter" class="form-select">
                                    <option value="">Tất cả môn học</option>
                                    <?php
                                    $uniqueTopics = array_unique(array_filter(array_column($materials, 'topic')));
                                    foreach ($uniqueTopics as $topic):
                                    ?>
                                        <option value="<?= e($topic) ?>"><?= e($topic) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="content-card-body">
                        <?php if (empty($materials)): ?>
                            <div class="empty-state">
                                <i class="fas fa-folder-open d-block"></i>
                                <h5>Chưa có tài liệu nào</h5>
                                <p>Hãy tải tài liệu đầu tiên lên kho kiến thức của bạn.</p>
                            </div>
                        <?php else: ?>
                            <div id="materialList">
                                <?php foreach ($materials as $m): ?>
                                    <?php
                                    $materialId = (int)$m['id'];
                                    $materialTopic = (string)($m['topic'] ?? '');
                                    $validFiles = getStoredFiles($m['file_path'] ?? null);
                                    $fileCount = count($validFiles);
                                    $materialTitle = (string)($m['title'] ?? $materialTopic);
                                    $searchText = mb_strtolower($materialTitle . ' ' . $materialTopic . ' ' . $materialId, 'UTF-8');
                                    ?>

                                    <article class="material-card"
                                             data-topic="<?= e($materialTopic) ?>"
                                             data-search="<?= e($searchText) ?>">

                                        <div class="d-flex justify-content-between align-items-start gap-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="material-icon">
                                                    <i class="fas fa-file-lines"></i>
                                                </div>

                                                <div>
                                                    <h6 class="fw-bold mb-2"><?= e($materialTitle) ?></h6>
                                                    <span class="material-topic">
                                                        <i class="fas fa-book me-1"></i><?= e($materialTopic) ?>
                                                    </span>
                                                    <div class="material-id mt-2">
                                                        Mã tài liệu: #<?= $materialId ?>
                                                    </div>
                                                </div>
                                            </div>

                                            <span class="badge bg-light text-dark border">
                                                <?= $fileCount ?> tệp
                                            </span>
                                        </div>

                                        <div class="material-actions">
                                            <?php if ($fileCount > 0): ?>
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-success dropdown-toggle"
                                                            type="button" data-bs-toggle="dropdown"
                                                            aria-expanded="false">
                                                        <i class="fas fa-paperclip me-1"></i>
                                                        Tệp đính kèm (<?= $fileCount ?>)
                                                    </button>

                                                    <ul class="dropdown-menu file-dropdown-menu shadow p-2">
                                                        <?php foreach ($validFiles as $file): ?>
                                                            <?php
                                                            $safeFile = basename($file);
                                                            $originalName = getOriginalFileName($safeFile);
                                                            $fullTitle = e($originalName);
                                                            ?>
                                                            <li>
                                                                <div class="attachment-row">
                                                                    <a class="dropdown-item file-dropdown-item flex-grow-1"
                                                                       href="../uploads/<?= rawurlencode($safeFile) ?>"
                                                                       target="_blank" rel="noopener"
                                                                       title="<?= $fullTitle ?>">
                                                                        <i class="fas fa-file-download text-success me-2"></i>
                                                                        <?= displayFileName($safeFile, 40) ?>
                                                                    </a>

                                                                    <form method="POST"
                                                                          onsubmit="return confirm('Bạn có chắc chắn muốn xóa tệp này không?');">
                                                                        <input type="hidden" name="action" value="delete_attachment">
                                                                        <input type="hidden" name="id" value="<?= $materialId ?>">
                                                                        <input type="hidden" name="file_name" value="<?= e($safeFile) ?>">

                                                                        <button type="submit"
                                                                                class="btn btn-sm btn-outline-danger"
                                                                                title="Xóa tệp">
                                                                            <i class="fas fa-trash-alt"></i>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>

                                            <button type="button" class="btn btn-sm btn-outline-info"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#viewModal<?= $materialId ?>">
                                                <i class="fas fa-eye me-1"></i>Xem nội dung
                                            </button>

                                            <button type="button" class="btn btn-sm btn-outline-warning"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal<?= $materialId ?>">
                                                <i class="fas fa-edit me-1"></i>Chỉnh sửa
                                            </button>
                                        </div>
                                    </article>

                                    <!-- MODAL XEM NỘI DUNG -->
                                    <div class="modal fade" id="viewModal<?= $materialId ?>" tabindex="-1"
                                         aria-labelledby="viewModalLabel<?= $materialId ?>" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <div>
                                                        <h5 class="modal-title" id="viewModalLabel<?= $materialId ?>">
                                                            <i class="fas fa-file-lines me-2"></i><?= e($materialTitle) ?>
                                                        </h5>
                                                        <small><?= e($materialTopic) ?> · Mã #<?= $materialId ?></small>
                                                    </div>
                                                    <button type="button" class="btn-close btn-close-white"
                                                            data-bs-dismiss="modal" aria-label="Đóng"></button>
                                                </div>

                                                <div class="modal-body">
                                                    <div class="p-3 bg-light rounded border"
                                                         style="white-space:pre-wrap;line-height:1.7;max-height:500px;overflow-y:auto;"><?= e($m['content'] ?? '') ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- MODAL CHỈNH SỬA -->
                                    <div class="modal fade" id="editModal<?= $materialId ?>" tabindex="-1"
                                         aria-labelledby="editModalLabel<?= $materialId ?>" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="POST" enctype="multipart/form-data">
                                                    <input type="hidden" name="action" value="edit">
                                                    <input type="hidden" name="id" value="<?= $materialId ?>">

                                                    <div class="modal-header bg-warning">
                                                        <h5 class="modal-title" id="editModalLabel<?= $materialId ?>">
                                                            <i class="fas fa-edit me-2"></i>Chỉnh sửa tài liệu
                                                        </h5>
                                                        <button type="button" class="btn-close"
                                                                data-bs-dismiss="modal" aria-label="Đóng"></button>
                                                    </div>

                                                    <div class="modal-body">
                                                        <div class="mb-3">
                                                            <label class="form-label">Chủ đề / Môn học</label>

                                                            <?php if (!empty($topics)): ?>
                                                                <select name="topic" class="form-select" required>
                                                                    <?php foreach ($topics as $topic): ?>
                                                                        <option value="<?= e($topic) ?>"
                                                                            <?= ($materialTopic === $topic) ? 'selected' : '' ?>>
                                                                            <?= e($topic) ?>
                                                                        </option>
                                                                    <?php endforeach; ?>

                                                                    <?php if (!in_array($materialTopic, $topics, true)): ?>
                                                                        <option value="<?= e($materialTopic) ?>" selected>
                                                                            <?= e($materialTopic) ?> (Cũ)
                                                                        </option>
                                                                    <?php endif; ?>
                                                                </select>
                                                            <?php else: ?>
                                                                <input type="text" name="topic" class="form-control"
                                                                       value="<?= e($materialTopic) ?>" required>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="mb-3 p-3 bg-light rounded border">
                                                            <label class="form-label">
                                                                <i class="fas fa-paperclip me-1"></i>Tải lên tệp mới (thay thế)
                                                            </label>

                                                            <input type="file" name="documents[]" class="form-control"
                                                                   accept=".docx,.pdf,.txt" multiple>

                                                            <small class="text-muted d-block mt-2">
                                                                Nếu tải tệp mới, danh sách tệp đính kèm hiện tại sẽ được thay thế.
                                                                Nếu không chọn tệp mới, tài liệu và tệp hiện tại được giữ nguyên.
                                                            </small>
                                                        </div>
                                                    </div>

                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-light"
                                                                data-bs-dismiss="modal">Hủy</button>
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="fas fa-save me-1"></i>Lưu thay đổi
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div id="noSearchResult" class="empty-state d-none">
                                <i class="fas fa-search d-block"></i>
                                <h6>Không tìm thấy tài liệu</h6>
                                <p>Thử thay đổi từ khóa hoặc bộ lọc môn học.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const uploadForm = document.getElementById('uploadForm');
    const fileInput = document.getElementById('fileInput');
    const fileListContainer = document.getElementById('fileListContainer');
    const selectedFileInfo = document.getElementById('selectedFileInfo');
    const btnSubmit = document.getElementById('btnSubmit');
    const uploadZone = document.querySelector('.upload-zone');

    let selectedFiles = [];

    function renderSelectedFiles() {
        if (!selectedFileInfo) return;
        selectedFileInfo.textContent = selectedFiles.length
            ? `Đã chọn ${selectedFiles.length} tệp.`
            : 'Chưa chọn tệp nào.';
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            selectedFiles = Array.from(this.files);
            renderSelectedFiles();
        });
    }

    if (uploadZone && fileInput) {
        uploadZone.addEventListener('dragover', function (event) {
            event.preventDefault();
            uploadZone.classList.add('dragover');
        });

        uploadZone.addEventListener('dragleave', function () {
            uploadZone.classList.remove('dragover');
        });

        uploadZone.addEventListener('drop', function (event) {
            event.preventDefault();
            uploadZone.classList.remove('dragover');

            const droppedFiles = Array.from(event.dataTransfer.files);
            const allowedFiles = droppedFiles.filter(file => /\.(pdf|docx|txt)$/i.test(file.name));

            if (allowedFiles.length !== droppedFiles.length) {
                alert('Một số tệp không hợp lệ đã bị bỏ qua. Chỉ chấp nhận PDF, DOCX và TXT.');
            }

            selectedFiles = allowedFiles;

            const transfer = new DataTransfer();
            selectedFiles.forEach(file => transfer.items.add(file));
            fileInput.files = transfer.files;

            renderSelectedFiles();
        });
    }

    if (uploadForm) {
        uploadForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            const topicInput = document.getElementById('topicInput');
            const topic = topicInput ? topicInput.value.trim() : '';

            if (!topic || selectedFiles.length === 0) {
                alert('Vui lòng chọn chủ đề và ít nhất một tệp!');
                return;
            }

            const invalidFile = selectedFiles.find(file => !/\.(pdf|docx|txt)$/i.test(file.name));
            if (invalidFile) {
                alert('Chỉ chấp nhận file PDF, DOCX và TXT.');
                return;
            }

            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang tải lên...';
            fileListContainer.innerHTML = '';

            let currentMaterialId = 0;
            let successCount = 0;
            const errors = [];

            for (const file of selectedFiles) {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item loading';

                const fileName = document.createElement('span');
                fileName.textContent = file.name;

                const status = document.createElement('span');
                status.className = 'spinner-border spinner-border-sm text-warning';

                fileItem.appendChild(fileName);
                fileItem.appendChild(status);
                fileListContainer.appendChild(fileItem);

                const formData = new FormData();
                formData.append('action', 'upload_single');
                formData.append('topic', topic);
                formData.append('material_id', String(currentMaterialId));
                formData.append('file', file);

                try {
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Lỗi máy chủ.');
                    }

                    fileItem.className = 'file-item done';
                    status.className = 'fas fa-check-circle text-success fs-5';

                    successCount++;

                    if (currentMaterialId === 0) {
                        currentMaterialId = Number(result.material_id);
                    }
                } catch (error) {
                    fileItem.className = 'file-item error';
                    status.className = 'fas fa-exclamation-circle text-danger fs-5';
                    errors.push(`${file.name}: ${error.message}`);
                }
            }

            if (successCount === selectedFiles.length) {
                alert(`Đã tải lên thành công ${successCount} tệp.`);
            } else {
                alert(`Đã tải lên thành công ${successCount}/${selectedFiles.length} tệp.\n\n${errors.join('\n')}`);
            }

            window.location.reload();
        });
    }

    // Tìm kiếm và lọc danh sách tài liệu
    const searchInput = document.getElementById('materialSearch');
    const topicFilter = document.getElementById('topicFilter');
    const materialCards = Array.from(document.querySelectorAll('.material-card'));
    const noSearchResult = document.getElementById('noSearchResult');

    function filterMaterials() {
        const keyword = (searchInput?.value || '').trim().toLocaleLowerCase('vi');
        const selectedTopic = topicFilter?.value || '';
        let visibleCount = 0;

        materialCards.forEach(card => {
            const text = (card.dataset.search || '').toLocaleLowerCase('vi');
            const topic = card.dataset.topic || '';

            const matchesKeyword = keyword === '' || text.includes(keyword);
            const matchesTopic = selectedTopic === '' || topic === selectedTopic;
            const visible = matchesKeyword && matchesTopic;

            card.classList.toggle('d-none', !visible);
            visibleCount += visible ? 1 : 0;
        });

        if (noSearchResult) {
            noSearchResult.classList.toggle('d-none', visibleCount > 0);
        }
    }

    searchInput?.addEventListener('input', filterMaterials);
    topicFilter?.addEventListener('change', filterMaterials);
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
