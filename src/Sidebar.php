
<?php
// =====================================================
// 1. THÔNG TIN NGƯỜI DÙNG
// =====================================================
if (!class_exists('Auth')) {
    require_once __DIR__ . '/Auth.php';
}

$currentUser = Auth::user();
$role = $currentUser['role'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

$homeLink = ($role === 'admin')
    ? '/Edura/public/admin/index.php'
    : '/Edura/public/trang_chu.php';
?>

<style>

/* =========================================
   EDURA AI - MODERN LAVENDER SIDEBAR
========================================= */

.sidebar {
    width: 270px;
    min-width: 270px;
    height: calc(100vh - 72px);
    position: sticky;
    top: 72px;
    align-self: flex-start;
    overflow-y: auto;
    overflow-x: hidden;
    flex: 0 0 270px;
    padding: 25px 18px !important;

    background: linear-gradient(
        180deg,
        #FFFFFF 0%,
        #FCFBFF 55%,
        #F8F6FF 100%
    );

    border-right: 1px solid #EAE6FA;
    box-shadow: 3px 0 18px rgba(79, 70, 150, .035);
    z-index: 100;
}

.sidebar-brand {
    gap: 12px;
    padding: 8px 10px;
    color: #29234D !important;
    font-size: 1.2rem;
    font-weight: 800;
    letter-spacing: .4px;
}

.sidebar-brand i {
    color: #6D5CE8 !important;
}

.sidebar hr {
    border-color: #EAE6FA;
    opacity: 1;
    margin: 10px 0 22px;
}

.sidebar .nav {
    gap: 7px;
}

.sidebar .nav-item {
    margin-bottom: 0 !important;
}

.sidebar .nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 46px;
    padding: 11px 14px;
    border-radius: 11px;

    color: #77738F !important;
    font-size: .9rem;
    font-weight: 600;

    transition: all .22s ease;
}

.sidebar .nav-link i {
    width: 21px;
    text-align: center;
    font-size: 1rem;
    color: #A5A0BD;
    transition: .22s ease;
}

.sidebar .nav-link:hover {
    color: #5142C5 !important;
    background: #F1EEFF;
    transform: translateX(3px);
}

.sidebar .nav-link:hover i {
    color: #6D5CE8;
}

.sidebar .nav-link.active {
    color: #5142C5 !important;
    background: linear-gradient(
        100deg,
        #EDE9FF,
        #F4F1FF
    );
    font-weight: 700;
    box-shadow: inset 3px 0 0 #6D5CE8;
}

.sidebar .nav-link.active i {
    color: #6D5CE8;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: #D9D2F4;
    border-radius: 10px;
}

.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        min-width: 100%;
        height: auto;
        min-height: auto;
        max-height: 420px;
        position: relative;
        top: 0;
        flex: 0 0 100%;
        border-right: none;
        border-bottom: 1px solid #EAE6FA;
    }
}

</style>

<!-- SIDEBAR -->
<div class="sidebar d-flex flex-column flex-shrink-0">

    <a
        href="<?= htmlspecialchars($homeLink, ENT_QUOTES, 'UTF-8') ?>"
        class="sidebar-brand d-flex align-items-center mb-4 text-decoration-none"
    >
        <i class="fas fa-graduation-cap fa-2x"></i>
        <span>EDURA AI</span>
    </a>

    <hr class="mt-0">

    <ul class="nav nav-pills flex-column mb-auto">

        <?php if ($role === 'admin'): ?>

            <li class="nav-item">
                <a
                    href="/Edura/public/admin/thong_ke.php"
                    class="nav-link <?= $currentPage === 'thong_ke.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-chart-line"></i>
                    Thống kê hệ thống
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/admin/quan_ly_giang_vien.php"
                    class="nav-link <?= $currentPage === 'quan_ly_giang_vien.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-chalkboard-teacher"></i>
                    Quản lý Giảng viên
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/admin/quan_ly_hoc_vien_admin.php"
                    class="nav-link <?= $currentPage === 'quan_ly_hoc_vien_admin.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-user-graduate"></i>
                    Quản lý Học viên
                </a>
            </li>

        <?php elseif ($role === 'teacher'): ?>

            <li class="nav-item">
                <a
                    href="/Edura/public/giao_vien/danh_sach_cau_hoi.php"
                    class="nav-link <?= $currentPage === 'danh_sach_cau_hoi.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-book-open"></i>
                    Quản lý Câu hỏi
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/giao_vien/quan_ly_bai_nop.php"
                    class="nav-link <?= $currentPage === 'quan_ly_bai_nop.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-robot"></i>
                    Chấm điểm
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/giao_vien/quan_ly_hoc_vien.php"
                    class="nav-link <?= $currentPage === 'quan_ly_hoc_vien.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-user-graduate"></i>
                    Quản lý Học viên
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/giao_vien/quan_ly_lop.php"
                    class="nav-link <?= $currentPage === 'quan_ly_lop.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-chalkboard"></i>
                    Quản lý Lớp học
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/giao_vien/thong_ke.php"
                    class="nav-link <?= $currentPage === 'thong_ke.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-chart-pie"></i>
                    Thống kê Năng lực
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/giao_vien/quan_ly_tai_lieu.php"
                    class="nav-link <?= $currentPage === 'quan_ly_tai_lieu.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-database"></i>
                    Kho tài liệu
                </a>
            </li>

        <?php elseif ($role === 'student'): ?>

            <li class="nav-item">
                <a
                    href="/Edura/public/hoc_vien/danh_sach_bai_kiem_tra.php"
                    class="nav-link <?= $currentPage === 'danh_sach_bai_kiem_tra.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-pen-alt"></i>
                    Phòng thi trực tuyến
                </a>
            </li>

            <li class="nav-item">
                <a
                    href="/Edura/public/hoc_vien/lich_su.php"
                    class="nav-link <?= $currentPage === 'lich_su.php' ? 'active' : '' ?>"
                >
                    <i class="fas fa-history"></i>
                    Lịch sử & Điểm số
                </a>
            </li>

        <?php endif; ?>

    </ul>
</div>
