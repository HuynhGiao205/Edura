<?php
// Chặn trình duyệt lưu cache trang này
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/BaiNopRepository.php';

Auth::require();
if (!in_array(Auth::user()['role'], ['teacher', 'admin'])) {
    die("Bạn không có quyền truy cập trang này.");
}

$repo = new BaiNopRepository();
$submissions = $repo->layTatCa();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Bài nộp</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<script>
    // Ép trình duyệt tải lại trang nếu nó được lấy từ bộ nhớ đệm (khi bấm nút Back)
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>

<body class="bg-light">
    <div class="container mt-5">
        <a href="../trang_chu.php" class="text-decoration-none mb-3 d-inline-block">← Về Trang chủ</a>
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="m-0">Danh sách bài nộp của Học viên</h3>
                    <!-- Nút Chấm điểm hàng loạt -->
                    <button id="btn-cham-hang-loat" class="btn btn-warning fw-bold" onclick="chamHangLoat()">
                        ⚡ Chấm tất cả bài chưa có điểm
                    </button>
                </div>
                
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
                            <tr><td colspan="5" class="text-center py-4">Chưa có học viên nào nộp bài.</td></tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $s): ?>
                                <tr>
                                    <td>#<?= $s['id'] ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($s['student_name']) ?></td>
                                    <td><?= htmlspecialchars($s['topic']) ?></td>
                                    <td>
                                        <?php if ($s['score'] !== null): ?>
                                            <span class="badge bg-success fs-6"><?= $s['score'] ?>/10</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Chưa chấm</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../hoc_vien/ket_qua.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">Xem bài</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        async function chamHangLoat() {
            if (!confirm("Hệ thống sẽ dùng AI để chấm tất cả bài nộp chưa có điểm. Bạn có chắc chắn muốn tiếp tục?")) return;
            
            const btn = document.getElementById('btn-cham-hang-loat');
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm"></span> AI đang chấm, vui lòng đợi...`;

            try {
                const response = await fetch('../api/cham_diem_hang_loat.php', { method: 'POST' });
                const result = await response.json();
                
                if (result.success) {
                    alert(result.message);
                    // Xóa cache khi reload trang để cập nhật điểm mới
                    window.location.href = window.location.pathname + '?t=' + new Date().getTime();
                } else {
                    alert("Lỗi: " + result.error);
                    btn.disabled = false;
                    btn.innerHTML = "⚡ Chấm tất cả";
                }
            } catch (error) {
                alert("Lỗi kết nối đến server!");
                btn.disabled = false;
                btn.innerHTML = "⚡ Chấm tất cả";
            }
        }
    </script>
</body>
</html>