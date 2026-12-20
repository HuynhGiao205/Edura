<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/CauHoi/Controller/CauHoiController.php';

Auth::require();
$user = Auth::user();
if (!in_array($user['role'], ['teacher', 'admin'], true)) {
    die("Bạn không có quyền truy cập trang này.");
}

$csrfToken = Auth::csrfToken();

$service = new CauHoiController();
$existingTopics = $service->layDanhSachChuDe();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $service = new CauHoiController();
    
    // Xử lý upload tệp đính kèm.
$attachmentName = null;

if (isset($_FILES['attachment'])) {
    $file = $_FILES['attachment'];

    if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowedExtensions = [
            'pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip', 'rar', 'txt'
        ];

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Có lỗi xảy ra khi tải tệp lên.';
        } elseif ($file['size'] > 5 * 1024 * 1024 || $file['size'] <= 0) {
            $error = 'Tệp phải có dung lượng lớn hơn 0 và không vượt quá 5MB.';
        } elseif (!in_array($extension, $allowedExtensions, true)) {
            $error = 'Định dạng file không hợp lệ.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedMimes = [
                'pdf'  => ['application/pdf'],
                'doc'  => ['application/msword', 'application/x-ole-storage'],
                'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
                'png'  => ['image/png'],
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'zip'  => ['application/zip', 'application/x-zip-compressed'],
                'rar'  => ['application/vnd.rar', 'application/x-rar'],
                'txt'  => ['text/plain']
            ];

           if (
    !is_uploaded_file($file['tmp_name']) ||
    !is_string($mime) ||
    !in_array($mime, $allowedMimes[$extension] ?? [], true)
) {
                $error = 'Nội dung tệp không khớp với định dạng được chọn.';
            } else {
                $uploadFileDir = __DIR__ . '/../uploads/';

                if (!is_dir($uploadFileDir) && !mkdir($uploadFileDir, 0755, true)) {
                    $error = 'Không thể tạo thư mục lưu tệp.';
                } else {
                    $newFileName = bin2hex(random_bytes(16)) . '.' . $extension;

                    if (move_uploaded_file($file['tmp_name'], $uploadFileDir . $newFileName)) {
                        $attachmentName = $newFileName;
                    } else {
                        $error = 'Có lỗi xảy ra khi lưu file.';
                    }
                }
            }
        }
    }
}

    if (empty($error)) {
        $data = [
            'content' => trim($_POST['content'] ?? ''),
            'type' => $_POST['type'] ?? 'essay',
            'topic' => trim($_POST['topic'] ?? ''),
            'difficulty' => (int)($_POST['difficulty'] ?? 1),
            'rubric' => trim($_POST['rubric'] ?? ''),
            'deadline' => !empty($_POST['deadline']) ? date('Y-m-d H:i:s', strtotime($_POST['deadline'])) : null,
            'duration' => !empty($_POST['duration']) ? (int)$_POST['duration'] : null,
            'max_attempts' => max(1, min(100, (int)($_POST['max_attempts'] ?? 1))),
            'correct_answer' => null,
            'options' => null,
            'attachment' => $attachmentName,
            'created_by' => $user['id']
        ];

        if (empty($data['content']) || empty($data['topic'])) {
            $error = 'Vui lòng nhập đầy đủ nội dung và chủ đề.';
        } else {
            try {
    $service->taoMoi($data, $user);
    header('Location: danh_sach_cau_hoi.php?status=created');
    exit;
} catch (Throwable $e) {
    $error = $e->getMessage();
}
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm Câu hỏi mới - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/them_cau_hoi.css">
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">
        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>
        
        <div class="main-content">
            <div class="card p-4" style="max-width: 800px; margin: 0 auto;">
                <h3 class="fw-bold mb-4 text-primary"><i class="fas fa-plus-circle"></i> Thêm Câu hỏi mới</h3>
                
                <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
    >
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Chủ đề (Topic)</label>
                        <input type="text" name="topic" class="form-control" list="topic-list" placeholder="Nhập hoặc chọn chủ đề..." required>
                        <datalist id="topic-list">
                            <?php foreach ($existingTopics as $t): ?>
                                <option value="<?= htmlspecialchars($t) ?>">
                            <?php endforeach; ?>
                            <option value="Lập trình">
                            <option value="Cơ sở dữ liệu">
                            <option value="Mạng máy tính">
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Nội dung câu hỏi</label>
                        <textarea name="content" class="form-control" rows="4" placeholder="Nhập đề bài cho sinh viên..." required></textarea>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded border">
                        <label class="form-label fw-bold text-success"><i class="fas fa-paperclip"></i> Tệp đính kèm (Không bắt buộc)</label>
                        <input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.zip,.rar,.txt">
                        <small class="text-muted">Hỗ trợ: PDF, Word, Ảnh, ZIP, TXT. Dung lượng tối đa 5MB.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Loại câu hỏi</label>
                            <select name="type" class="form-select">
                                <option value="essay">📝 Tự luận</option>
                                <option value="code">💻 Viết Code</option>
                                <option value="multiple_choice">🔘 Trắc nghiệm</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Độ khó</label>
                            <select name="difficulty" class="form-select">
                                <option value="1">1 - Rất dễ</option>
                                <option value="2">2 - Dễ</option>
                                <option value="3" selected>3 - Trung bình</option>
                                <option value="4">4 - Khó</option>
                                <option value="5">5 - Rất khó</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Hạn chót nộp bài (Không bắt buộc)</label>
                            <input type="datetime-local" name="deadline" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
    <label class="form-label fw-bold">Thời gian làm bài (Phút)</label>
    <input type="number" name="duration" class="form-control" min="1" placeholder="VD: 15">
    <small class="text-muted">Để trống nếu không giới hạn.</small>
</div>

<div class="col-md-4 mb-3">
    <label class="form-label fw-bold">Số lần được nộp</label>
    <input type="number" name="max_attempts" class="form-control" min="1" max="100" value="1" required>
    <small class="text-muted">Mặc định 1 lần, tối đa 100 lần.</small>
</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-primary">Tiêu chí chấm điểm (Rubric)</label>
                        <textarea name="rubric" class="form-control" rows="4" placeholder="VD: 1) Đúng thuật toán (4đ); 2) Code sạch (2đ); 3) ..."></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="danh_sach_cau_hoi.php" class="btn btn-secondary w-50 py-2 fw-bold">Hủy</a>
                        <button type="submit" class="btn btn-primary w-50 py-2 fw-bold"><i class="fas fa-save"></i> Lưu Câu hỏi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>