<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require_once __DIR__ . '/../../src/Modules/ThongKe/Service/ThongKeAdminService.php';

Auth::require('admin');

$user = Auth::user();

$service = new ThongKeAdminService();
$stats = $service->layThongKe();

function adminNumber($value): string
{
    return number_format((int)$value, 0, ',', '.');
}
?><!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống kê hệ thống - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<link rel="stylesheet" href="../assets/css/thong_ke_admin.css">
</head>
<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <main class="main-content">

            <!-- 2. KHU VỰC THỐNG KÊ HỆ THỐNG RIÊNG BIỆT -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Thống kê hệ thống</h4>
                    <p class="text-muted mb-0">
                        Dữ liệu được lấy trực tiếp từ cơ sở dữ liệu.
                    </p>
                </div>

                <span class="badge bg-primary px-3 py-2">
                    <i class="fas fa-user-shield me-1"></i> ADMIN
                </span>
            </div>

            <!-- 3. CÁC THẺ THỐNG KÊ -->
            <div class="row g-4 mb-4">

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_teachers']) ?>
                        </div>
                        <div class="stat-label">Tổng số Giảng viên</div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_students']) ?>
                        </div>
                        <div class="stat-label">Tổng số Sinh viên</div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_courses']) ?>
                        </div>
                        <div class="stat-label">Tổng số Học phần</div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_submissions']) ?>
                        </div>
                        <div class="stat-label">Tổng số Bài nộp hợp lệ</div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-secondary bg-opacity-10 text-secondary">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['total_evaluations']) ?>
                        </div>
                        <div class="stat-label">Bài nộp đã được đánh giá</div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['published_evaluations']) ?>
                        </div>
                        <div class="stat-label">Kết quả đã công bố</div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="stat-card">
                        <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div class="stat-number">
                            <?= adminNumber($stats['locked_accounts']) ?>
                        </div>
                        <div class="stat-label">Tài khoản đang bị khóa</div>
                    </div>
                </div>

            </div>

            <!-- 4. QUẢN LÝ NGƯỜI DÙNG VÀ THÔNG TIN HỆ THỐNG -->
            <div class="row g-4">

                <div class="col-lg-6">
                    <div class="quick-card">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-users me-2 text-primary"></i>
                            Quản lý người dùng
                        </h5>

                        <a href="quan_ly_giang_vien.php" class="quick-link">
                            <i class="fas fa-chalkboard-teacher text-primary"></i>
                            <div>
                                <div class="fw-bold">Quản lý Giảng viên</div>
                                <small class="text-muted">
                                    Quản lý chuyên môn và trạng thái tài khoản
                                </small>
                            </div>
                            <i class="fas fa-chevron-right ms-auto"></i>
                        </a>

                        <a href="quan_ly_sinh_vien_admin.php" class="quick-link">
                            <i class="fas fa-user-graduate text-success"></i>
                            <div>
                                <div class="fw-bold">Quản lý Sinh viên</div>
                                <small class="text-muted">
                                    Theo dõi và quản lý tài khoản sinh viên
                                </small>
                            </div>
                            <i class="fas fa-chevron-right ms-auto"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="quick-card">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-info-circle me-2 text-primary"></i>
                            Thông tin hệ thống
                        </h5>

                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-muted">Tên hệ thống</span>
                            <strong>Edura AI</strong>
                        </div>

                        <div class="d-flex justify-content-between py-3 border-bottom">
                            <span class="text-muted">Vai trò hiện tại</span>
                            <strong>Quản trị viên</strong>
                        </div>

                        <div class="d-flex justify-content-between py-3">
                            <span class="text-muted">Năm hiện tại</span>
                            <strong><?= date('Y') ?></strong>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
