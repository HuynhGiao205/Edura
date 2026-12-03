
<?php
$currentUser = Auth::user();
$role = $currentUser['role'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$homeLink = ($role === 'admin')
    ? '/Edura/public/admin/index.php'
    : '/Edura/public/trang_chu.php';
?>

<div class="sidebar d-flex flex-column flex-shrink-0 p-3">

    <a href="<?= $homeLink ?>" class="d-flex align-items-center mb-4 text-decoration-none text-dark">
        <i class="fas fa-graduation-cap fa-2x me-2 text-primary"></i>
        <span class="fs-5 fw-bold">EDURA AI</span>
    </a>

    <hr class="mt-0">

    <ul class="nav nav-pills flex-column mb-auto">

        <?php if ($role === 'admin'): ?>

            <!-- THỐNG KÊ HỆ THỐNG -->
            <li class="nav-item mb-2">
                <a href="/Edura/public/admin/thong_ke.php"
                   class="nav-link text-dark <?= $currentPage === 'thong_ke.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line me-2"></i>
                    Thống kê hệ thống
                </a>
            </li>

            <!-- QUẢN LÝ GIẢNG VIÊN -->
            <li class="nav-item mb-2">
                <a href="/Edura/public/admin/quan_ly_giang_vien.php"
                   class="nav-link text-dark <?= $currentPage === 'quan_ly_giang_vien.php' ? 'active' : '' ?>">
                    <i class="fas fa-chalkboard-teacher me-2"></i>
                    Quản lý Giảng viên
                </a>
            </li>

            <!-- QUẢN LÝ HỌC VIÊN -->
            <li class="nav-item mb-2">
                <a href="/Edura/public/admin/quan_ly_hoc_vien_admin.php"
                   class="nav-link text-dark <?= $currentPage === 'quan_ly_hoc_vien_admin.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-graduate me-2"></i>
                    Quản lý Học viên
                </a>
            </li>

        <?php elseif ($role === 'teacher'): ?>

            <li class="nav-item mb-2">
                <a href="/Edura/public/giao_vien/danh_sach_cau_hoi.php"
                   class="nav-link text-dark <?= $currentPage === 'danh_sach_cau_hoi.php' ? 'active' : '' ?>">
                    <i class="fas fa-book-open me-2"></i>
                    Quản lý Câu hỏi
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="/Edura/public/giao_vien/quan_ly_bai_nop.php"
                   class="nav-link text-dark <?= $currentPage === 'quan_ly_bai_nop.php' ? 'active' : '' ?>">
                    <i class="fas fa-robot me-2"></i>
                    Chấm điểm
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="/Edura/public/giao_vien/quan_ly_hoc_vien.php"
                   class="nav-link text-dark <?= $currentPage === 'quan_ly_hoc_vien.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-graduate me-2"></i>
                    Quản lý Học viên
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="/Edura/public/giao_vien/quan_ly_lop.php"
                   class="nav-link text-dark <?= $currentPage === 'quan_ly_lop.php' ? 'active' : '' ?>">
                    <i class="fas fa-chalkboard me-2"></i>
                    Quản lý Lớp học
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="/Edura/public/giao_vien/thong_ke.php"
                   class="nav-link text-dark <?= $currentPage === 'thong_ke.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie me-2"></i>
                    Thống kê Năng lực
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="/Edura/public/giao_vien/quan_ly_tai_lieu.php"
                   class="nav-link text-dark <?= $currentPage === 'quan_ly_tai_lieu.php' ? 'active' : '' ?>">
                    <i class="fas fa-database me-2"></i>
                    Kho tài liệu
                </a>
            </li>

        <?php elseif ($role === 'student'): ?>

            <li class="nav-item mb-2">
                <a href="/Edura/public/hoc_vien/danh_sach_bai_kiem_tra.php"
                   class="nav-link text-dark <?= $currentPage === 'danh_sach_bai_kiem_tra.php' ? 'active' : '' ?>">
                    <i class="fas fa-pen-alt me-2"></i>
                    Phòng thi trực tuyến
                </a>
            </li>

            <li class="nav-item mb-2">
                <a href="/Edura/public/hoc_vien/lich_su.php"
                   class="nav-link text-dark <?= $currentPage === 'lich_su.php' ? 'active' : '' ?>">
                    <i class="fas fa-history me-2"></i>
                    Lịch sử & Điểm số
                </a>
            </li>

        <?php endif; ?>

    </ul>
</div>

<style>
    .sidebar {
        width: 260px;
        height: 100vh;
        min-height: 100vh;
        position: sticky;
        top: 0;
        align-self: flex-start;
        overflow-y: auto;
        overflow-x: hidden;
        flex: 0 0 260px;
        background: #fff;
        border-right: 1px solid #e2e8f0;
        box-shadow: 2px 0 10px rgba(0,0,0,0.02);
        z-index: 100;
    }

    .nav-pills .nav-link {
        font-weight: 500;
        color: #475569;
        transition: all 0.2s;
    }

    .nav-pills .nav-link:hover {
        background-color: #f1f5f9;
    }

    .nav-pills .nav-link.active {
        background-color: #e0e7ff;
        color: #4338ca !important;
        font-weight: 600;
    }
</style>
