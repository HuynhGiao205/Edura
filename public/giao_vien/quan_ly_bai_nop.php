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
// 1. LẤY BỘ MÔN CỦA GIẢNG VIÊN ĐỂ PHÂN QUYỀN
// ==========================================
$stmtUser = getDB()->prepare("SELECT department FROM users WHERE id = ?");
$stmtUser->execute([$user['id']]);
$teacherDept = trim((string)$stmtUser->fetchColumn());
$topics = array_filter(array_map('trim', preg_split('/[,;]/', $teacherDept)));

// ==========================================
// 2. LẤY DANH SÁCH BÀI NỘP (LỌC THEO CHUYÊN MÔN)
// ==========================================
if ($user['role'] === 'admin') {
    // Admin: Xem tất cả bài nộp
    $submissions = getDB()->query("
        SELECT s.*, q.content AS question_content, q.topic, u.full_name AS student_name, 
               (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        JOIN users u ON u.id = s.user_id
        ORDER BY s.id DESC
    ")->fetchAll();
} elseif (!empty($topics)) {
    // Giáo viên có chuyên môn: Chỉ lấy bài nộp thuộc môn mình dạy
    $inQuery = implode(',', array_fill(0, count($topics), '?'));
    $stmt = getDB()->prepare("
        SELECT s.*, q.content AS question_content, q.topic, u.full_name AS student_name, 
               (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
        FROM submissions s
        JOIN questions q ON q.id = s.question_id
        JOIN users u ON u.id = s.user_id
        WHERE q.topic IN ($inQuery)
        ORDER BY s.id DESC
    ");
    $stmt->execute($topics);
    $submissions = $stmt->fetchAll();
} else {
    // Giáo viên chưa cấu hình chuyên môn: Không hiển thị bài nào
    $submissions = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chấm điểm AI - Edura AI</title>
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
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="m-0 fw-bold">Danh sách bài nộp</h3>
                        <button id="btn-cham-hang-loat" class="btn btn-warning fw-bold" onclick="chamHangLoat()" <?= empty($topics) && $user['role'] !== 'admin' ? 'disabled' : '' ?>>
                            <i class="fas fa-bolt"></i> Chấm tất cả bài chưa có điểm
                        </button>
                    </div>

                    <!-- Cảnh báo nếu chưa cài đặt chuyên môn -->
                    <?php if ($user['role'] !== 'admin' && empty($topics)): ?>
                        <div class="alert alert-danger fw-bold">
                            <i class="fas fa-exclamation-triangle"></i> Tài khoản của bạn chưa được cấu hình Bộ môn / Chuyên môn. 
                            Vui lòng liên hệ Admin để cập nhật, nếu không bạn sẽ không thể xem hoặc chấm điểm.
                        </div>
                    <?php endif; ?>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã bài</th>
                                    <th>Học viên</th>
                                    <th>Chủ đề</th>
                                    <th>Điểm AI</th>
                                    <th>Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($submissions)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">
                                            <?= empty($topics) && $user['role'] !== 'admin' ? 'Vui lòng cập nhật chuyên môn để xem bài nộp.' : 'Chưa có học viên nào nộp bài thuộc chuyên môn của bạn.' ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($submissions as $s): ?>
                                        <tr>
                                            <td class="fw-bold text-secondary">#<?= $s['id'] ?></td>
                                            <td class="fw-bold"><?= htmlspecialchars($s['student_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($s['topic'] ?? 'N/A') ?></td>
                                            <td>
                                                <?php if ($s['score'] !== null): ?>
                                                    <span class="badge bg-success fs-6"><?= htmlspecialchars($s['score']) ?>/10</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Chưa chấm</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="../hoc_vien/ket_qua.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i> Xem chi tiết
                                                </a>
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

    <script>
        async function chamHangLoat() {
            if (!confirm("Hệ thống sẽ dùng AI để chấm tất cả bài nộp chưa có điểm thuộc chuyên môn của bạn. Bạn có chắc chắn muốn tiếp tục?")) return;
            
            const btn = document.getElementById('btn-cham-hang-loat');
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm"></span> AI đang chấm, vui lòng đợi...`;

            try {
                const response = await fetch('../api/cham_diem_hang_loat.php', { method: 'POST' });
                const result = await response.json();
                
                if (result.success) {
                    alert(result.message);
                    window.location.href = window.location.pathname + '?t=' + new Date().getTime();
                } else {
                    alert("Lỗi: " + result.error);
                    btn.disabled = false;
                    btn.innerHTML = `<i class="fas fa-bolt"></i> Chấm tất cả bài chưa có điểm`;
                }
            } catch (error) {
                alert("Lỗi kết nối đến server!");
                btn.disabled = false;
                btn.innerHTML = `<i class="fas fa-bolt"></i> Chấm tất cả bài chưa có điểm`;
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>