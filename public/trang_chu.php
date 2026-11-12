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
<<<<<<< HEAD
    <title>Trang chủ - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; }
        .navbar { background: linear-gradient(135deg, #4e54c8, #8f94fb); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .navbar-brand { font-weight: 800; letter-spacing: 1px; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: #fff; color: #4e54c8; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; margin-right: 10px; }
        .dashboard-card {
            background: white; border: none; border-radius: 16px; transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-decoration: none; color: inherit; display: block; overflow: hidden;
        }
        .dashboard-card:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.15); }
        .icon-box { width: 60px; height: 60px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 26px; margin: 0 auto 15px; }
        .bg-soft-primary { background: #e0e7ff; color: #4338ca; }
        .bg-soft-success { background: #d1fae5; color: #047857; }
        .bg-soft-warning { background: #fef3c7; color: #b45309; }
        .bg-soft-info { background: #cffafe; color: #0e7490; }
        .bg-soft-secondary { background: #f1f5f9; color: #475569; }
        .bg-soft-danger { background: #ffe4e6; color: #be123c; }
        .card-title { font-weight: 700; font-size: 18px; margin-bottom: 8px; }
        .card-desc { font-size: 14px; color: #64748b; line-height: 1.5; }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top mb-5">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-graduation-cap me-2"></i>EDURA AI</a>
            <div class="d-flex align-items-center">
                <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
                <div class="text-white me-4 d-none d-md-block">
                    <div class="fw-bold lh-1"><?= htmlspecialchars($user['full_name']) ?></div>
                    <small class="text-white-50"><?= strtoupper($user['role']) ?></small>
                </div>
                <a href="dang_xuat.php" class="btn btn-outline-light btn-sm rounded-pill px-3"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
=======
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
>>>>>>> origin/main
            </div>
        </div>
    </nav>

<<<<<<< HEAD
    <!-- DASHBOARD CONTENT -->
    <div class="container mb-5">
        <h3 class="fw-bold mb-4 text-dark">Bảng điều khiển</h3>
        <div class="row g-4">
            
            <!-- KHU VỰC ADMIN -->
            <?php if ($user['role'] === 'admin'): ?>
                <div class="col-md-12">
                    <a href="admin/quan_ly_nguoi_dung.php" class="dashboard-card p-5 text-center">
                        <div class="icon-box bg-soft-danger mx-auto" style="width: 80px; height: 80px; font-size: 36px;"><i class="fas fa-users-cog"></i></div>
                        <h3 class="card-title mt-3 fs-4">Quản trị Hệ thống</h3>
                        <p class="card-desc fs-6">Quản lý tài khoản, phân quyền và trạng thái hoạt động của toàn bộ hệ thống.</p>
                        <span class="btn btn-danger mt-3 rounded-pill px-4">Truy cập ngay</span>
                    </a>
                </div>

            <!-- KHU VỰC GIÁO VIÊN -->
            <?php elseif ($user['role'] === 'teacher'): ?>
                <div class="col-md-6 col-lg-4">
                    <a href="giao_vien/danh_sach_cau_hoi.php" class="dashboard-card p-4 text-center h-100">
                        <div class="icon-box bg-soft-primary"><i class="fas fa-book-open"></i></div>
                        <h5 class="card-title">Quản lý Câu hỏi</h5>
                        <p class="card-desc">Tạo đề thi, thiết lập Rubric và hạn chót nộp bài.</p>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="giao_vien/quan_ly_bai_nop.php" class="dashboard-card p-4 text-center h-100">
                        <div class="icon-box bg-soft-success"><i class="fas fa-robot"></i></div>
                        <h5 class="card-title">Chấm điểm AI</h5>
                        <p class="card-desc">Xem bài nộp, chấm điểm tự động bằng Agentic RAG.</p>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="giao_vien/quan_ly_hoc_vien.php" class="dashboard-card p-4 text-center h-100">
                        <div class="icon-box bg-soft-warning"><i class="fas fa-user-graduate"></i></div>
                        <h5 class="card-title">Quản lý Học viên</h5>
                        <p class="card-desc">Thêm mới hoặc Import danh sách lớp từ file Excel.</p>
                    </a>
                </div>
                
                <!-- THẺ MỚI: QUẢN LÝ LỚP HỌC -->
                <div class="col-md-6 col-lg-4">
                    <a href="giao_vien/quan_ly_lop.php" class="dashboard-card p-4 text-center h-100">
                        <div class="icon-box bg-soft-primary" style="background:#ede9fe; color:#6d28d9;"><i class="fas fa-chalkboard-teacher"></i></div>
                        <h5 class="card-title">Quản lý Lớp học</h5>
                        <p class="card-desc">Tạo các lớp học phần và gán học viên vào lớp.</p>
                    </a>
                </div>

                <div class="col-md-6 col-lg-4">
                    <a href="giao_vien/thong_ke.php" class="dashboard-card p-4 text-center h-100">
                        <div class="icon-box bg-soft-info"><i class="fas fa-chart-pie"></i></div>
                        <h5 class="card-title">Thống kê Năng lực</h5>
                        <p class="card-desc">Xem biểu đồ đánh giá học lực của lớp học phần.</p>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="giao_vien/quan_ly_tai_lieu.php" class="dashboard-card p-4 text-center h-100">
                        <div class="icon-box bg-soft-secondary"><i class="fas fa-database"></i></div>
                        <h5 class="card-title">Tài liệu RAG</h5>
                        <p class="card-desc">Quản lý kho dữ liệu tri thức cung cấp cho AI.</p>
                    </a>
                </div>

            <!-- KHU VỰC HỌC VIÊN -->
            <?php else: ?>
                <div class="col-md-6">
                    <a href="hoc_vien/danh_sach_bai_kiem_tra.php" class="dashboard-card p-5 text-center h-100">
                        <div class="icon-box bg-soft-primary mx-auto" style="width: 80px; height: 80px; font-size: 36px;"><i class="fas fa-pen-alt"></i></div>
                        <h3 class="card-title mt-3 fs-4">Phòng thi trực tuyến</h3>
                        <p class="card-desc fs-6">Xem danh sách các bài kiểm tra đang mở và bắt đầu làm bài.</p>
                        <span class="btn btn-primary mt-3 rounded-pill px-4">Vào thi ngay</span>
                    </a>
                </div>
                <div class="col-md-6">
                    <a href="hoc_vien/lich_su.php" class="dashboard-card p-5 text-center h-100">
                        <div class="icon-box bg-soft-info mx-auto" style="width: 80px; height: 80px; font-size: 36px;"><i class="fas fa-history"></i></div>
                        <h3 class="card-title mt-3 fs-4">Lịch sử & Điểm số</h3>
                        <p class="card-desc fs-6">Xem lại kết quả, nhận xét của AI và trao đổi với Trợ lý ảo.</p>
                        <span class="btn btn-info text-white mt-3 rounded-pill px-4">Xem kết quả</span>
                    </a>
                </div>
            <?php endif; ?>
            
=======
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
>>>>>>> origin/main
        </div>
    </div>
</body>
</html>