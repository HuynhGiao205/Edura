<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Helpers/XuLyFile.php';
require_once __DIR__ . '/../../src/Modules/TaiLieu/Service/TaiLieuService.php';

// ==========================================
// 1. XÁC THỰC VÀ PHÂN QUYỀN
// ==========================================

Auth::require();

$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    http_response_code(403);
    die("Bạn không có quyền truy cập trang này.");
}

$service = new TaiLieuService();
$message = '';

$topics = $service->layBoMon((int)$user['id']);

// ==========================================
// 2. HÀM TƯƠNG THÍCH VỚI GIAO DIỆN CŨ
// ==========================================

function getOriginalFileName(string $storedName): string
{
    return XuLyFile::getOriginalFileName($storedName);
}

function shortenFileName(string $filename, int $maxLen = 40): string
{
    return XuLyFile::shortenFileName($filename, $maxLen);
}

function displayFileName(string $storedName, int $maxLen = 40): string
{
    return XuLyFile::displayFileName($storedName, $maxLen);
}

function getStoredFiles($filePath): array
{
    return XuLyFile::getStoredFiles($filePath);
}

function e($value): string
{
    return XuLyFile::escape($value);
}


// ==========================================
// 3. KHỞI TẠO SERVICE
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'upload_single'
) {
    header('Content-Type: application/json; charset=utf-8');

    try {
        $materialId = $service->uploadMotTep(
            $user,
            $topics,
            trim((string)($_POST['topic'] ?? '')),
            (int)($_POST['material_id'] ?? 0),
            $_FILES['file'] ?? []
        );

        echo json_encode([
            'success' => true,
            'material_id' => $materialId
        ], JSON_UNESCAPED_UNICODE);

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
// 4. CẬP NHẬT TÀI LIỆU
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'edit'
) {
    $message = $service->capNhatTaiLieu(
        $user,
        $topics,
        (int)($_POST['id'] ?? 0),
        trim((string)($_POST['topic'] ?? '')),
        $_FILES['documents'] ?? null
    );
}

// ==========================================
// 5. XÓA TỆP ĐÍNH KÈM
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete_attachment'
) {
    $message = $service->xoaTepDinhKem(
        $user,
        $topics,
        (int)($_POST['id'] ?? 0),
        (string)($_POST['file_name'] ?? '')
    );
}

// ==========================================
// 5.1. XÓA MỘT TÀI LIỆU
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'delete_material'
) {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $message = $service->xoaTaiLieu(
            $user,
            $topics,
            (int)($_POST['id'] ?? 0)
        );
    }
}

// ==========================================
// 6. LẤY DANH SÁCH VÀ THỐNG KÊ
// ==========================================

$materials = $service->layDanhSach($user, $topics);

$uniqueTopics = array_unique(array_filter(
    array_column($materials, 'topic')
));

$totalTopics = count($uniqueTopics);

$totalFiles = 0;

foreach ($materials as $material) {
    $totalFiles += count(
        getStoredFiles($material['file_path'] ?? null)
    );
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

    <link rel="stylesheet" href="/Edura/public/assets/css/quan_ly_tai_lieu.css?v=4">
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
        include __DIR__ . '/../../src/View/components/material/TheTaiLieu.php';

        $material = $m;

        include __DIR__ . '/../../src/View/components/modal/XemNoiDungTaiLieu.php';
        include __DIR__ . '/../../src/View/components/modal/ChinhSuaTaiLieu.php';
        ?>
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

<script src="../assets/js/quan_ly_tai_lieu.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
