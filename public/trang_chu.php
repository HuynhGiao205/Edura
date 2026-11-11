<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

Auth::require();
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang chủ - Hệ thống Đánh giá AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { background-color: #f4f7f6; }</style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">🎓 Đánh giá Năng lực AI</a>
            <div class="d-flex align-items-center text-white">
                <span class="me-3">Xin chào, <b><?= htmlspecialchars($user['full_name']) ?></b> (<?= $user['role'] ?>)</span>
                <a href="dang_xuat.php" class="btn btn-danger btn-sm">Đăng xuất</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="row g-4">
            <?php if ($user['role'] === 'teacher' || $user['role'] === 'admin'): ?>
                <!-- KHU VỰC DÀNH CHO GIÁO VIÊN & ADMIN -->
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-primary">📚 Quản lý Câu hỏi</h3>
                        <p class="card-text text-muted mt-3">Tạo và quản lý các bài kiểm tra, rubric đánh giá.</p>
                        <a href="giao_vien/danh_sach_cau_hoi.php" class="btn btn-outline-primary mt-auto">Quản lý ngay</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-success">🤖 Chấm điểm bằng AI</h3>
                        <p class="card-text text-muted mt-3">Xem danh sách bài nộp và sử dụng AI để chấm điểm tự động.</p>
                        <a href="giao_vien/quan_ly_bai_nop.php" class="btn btn-outline-success mt-auto">Xem danh sách</a>
                    </div>
                </div>
                
                <!-- Thống kê & Quản lý tài liệu -->
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-warning">📊 Thống kê năng lực</h3>
                        <p class="card-text text-muted mt-3">Xem biểu đồ phân loại học lực (Giỏi, Khá, Trung bình) của học viên.</p>
                        <a href="giao_vien/thong_ke.php" class="btn btn-outline-warning mt-auto">Xem biểu đồ</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-info">📚 Quản lý Tài liệu RAG</h3>
                        <p class="card-text text-muted mt-3">Cung cấp thêm tiêu chí chấm điểm (Rubric) cho AI học tập.</p>
                        <a href="giao_vien/quan_ly_tai_lieu.php" class="btn btn-outline-info mt-auto">Quản lý tài liệu</a>
                    </div>
                </div>

                <!-- THÊM MỚI: Quản lý Học viên (Dành cho Giáo viên) -->
                <div class="col-md-12">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-secondary">👥 Quản lý Học viên</h3>
                        <p class="card-text text-muted mt-3">Tạo tài khoản cấp sẵn cho học viên trong lớp của bạn.</p>
                        <a href="giao_vien/quan_ly_hoc_vien.php" class="btn btn-outline-secondary mt-auto">Quản lý Học viên</a>
                    </div>
                </div>
                
                <!-- KHU VỰC DÀNH RIÊNG CHO ADMIN -->
                <?php if ($user['role'] === 'admin'): ?>
                <div class="col-md-12 mt-4">
                    <div class="card h-100 shadow-sm border-0 text-center p-4 bg-dark text-white">
                        <h3 class="card-title">⚙️ Quản trị hệ thống</h3>
                        <p class="card-text text-light mt-3">Quản lý tài khoản người dùng (Thêm/Khóa tài khoản Giáo viên, Học viên).</p>
                        <a href="admin/quan_ly_nguoi_dung.php" class="btn btn-light mt-auto fw-bold">Truy cập ngay</a>
                    </div>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- KHU VỰC DÀNH CHO HỌC VIÊN -->
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-primary">✍️ Làm bài kiểm tra</h3>
                        <p class="card-text text-muted mt-3">Danh sách các bài kiểm tra đang mở dành cho bạn.</p>
                        <a href="hoc_vien/danh_sach_bai_kiem_tra.php" class="btn btn-outline-primary mt-auto">Vào làm bài</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm border-0 text-center p-4">
                        <h3 class="card-title text-info">📊 Kết quả của tôi</h3>
                        <p class="card-text text-muted mt-3">Xem lại điểm số và nhận xét chi tiết từ AI.</p>
                        <a href="hoc_vien/lich_su.php" class="btn btn-outline-info mt-auto">Xem lịch sử</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>