
<?php
// =====================================================
// 1. KIỂM TRA VÀ NẠP AUTH
// =====================================================
if (!class_exists('Auth')) {
    require_once __DIR__ . '/Auth.php';
}

// Lấy thông tin người dùng nếu chưa được truyền vào
if (!isset($user) || !is_array($user)) {
    $user = Auth::user();
}

// Nếu chưa đăng nhập thì không hiển thị Navbar
if (!$user) {
    header('Location: /Edura/public/dang_nhap.php');
    exit;
}

// =====================================================
// 2. THÔNG TIN NGƯỜI DÙNG
// =====================================================
$firstLetter = mb_substr(
    $user['full_name'] ?? 'U',
    0,
    1,
    'UTF-8'
);

$roleName = 'STUDENT';

if (($user['role'] ?? '') === 'teacher') {
    $roleName = 'TEACHER';
} elseif (($user['role'] ?? '') === 'admin') {
    $roleName = 'ADMIN';
}

// =====================================================
// 3. ĐƯỜNG DẪN CỐ ĐỊNH
// Không phụ thuộc trang đang nằm trong thư mục nào
// =====================================================
$baseUrl = '/Edura/public';

$logoutPath = $baseUrl . '/dang_xuat.php';

// Phân chia trang chủ theo vai trò
if (($user['role'] ?? '') === 'admin') {
    $homePath = $baseUrl . '/admin/index.php';
} else {
    $homePath = $baseUrl . '/trang_chu.php';
}
?>

<!-- =====================================================
     4. FONT CHỮ
===================================================== -->
<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<style>
    /* ====================================================
       CSS TOÀN CỤC
    ==================================================== */

    body {
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        background-color: #f4f7f6 !important;
        color: #1e293b;
    }

    .wrapper {
        display: flex;
        width: 100%;
        min-height: calc(100vh - 64px);
    }

    .main-content {
        flex: 1;
        padding: 30px 40px;
        overflow-x: auto;
    }

    /* Card */
    .card {
        border: none !important;
        border-radius: 16px !important;
        box-shadow: 0 5px 20px rgba(0,0,0,0.04) !important;
        transition: all 0.3s ease;
    }

    /* Table */
    .table {
        margin-bottom: 0;
    }

    .table thead th {
        background-color: #f8fafc !important;
        color: #64748b !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e2e8f0 !important;
    }

    .table-hover tbody tr:hover {
        background-color: #f8fafc !important;
        transform: scale(1.002);
        transition: all 0.2s;
    }

    /* Button */
    .btn-primary {
        background: linear-gradient(135deg, #4e54c8, #8f94fb) !important;
        border: none !important;
        border-radius: 10px !important;
        font-weight: 600 !important;
        padding: 8px 20px !important;
        box-shadow: 0 4px 10px rgba(78, 84, 200, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(78, 84, 200, 0.3);
    }

    /* ====================================================
       NAVBAR
    ==================================================== */

    .navbar-custom {
        background: linear-gradient(135deg, #4e54c8, #8f94fb);
        padding: 12px 24px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        z-index: 1030;
        height: 64px;
    }

    .navbar-brand-custom {
        color: #fff !important;
        font-weight: 800;
        font-size: 1.4rem;
        display: flex;
        align-items: center;
        gap: 10px;
        letter-spacing: 0.5px;
        text-decoration: none;
    }

    .user-profile {
        display: flex;
        align-items: center;
        gap: 15px;
        color: #fff;
    }

    .user-info {
        text-align: right;
        line-height: 1.2;
    }

    .user-name {
        font-weight: 700;
        font-size: 0.95rem;
    }

    .user-role {
        font-size: 0.75rem;
        opacity: 0.8;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Avatar */
    .avatar-circle {
        width: 40px;
        height: 40px;
        background-color: #fff;
        color: #4e54c8;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.2rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    /* Nút đăng xuất */
    .btn-logout {
        color: #fff;
        border: 2px solid rgba(255, 255, 255, 0.5);
        border-radius: 30px;
        padding: 6px 18px;
        font-weight: 600;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        text-decoration: none;
    }

    .btn-logout:hover {
        background-color: #fff;
        color: #4e54c8;
        border-color: #fff;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .main-content {
            padding: 20px 15px;
        }

        .navbar-custom {
            padding: 10px 15px;
        }
    }
</style>

<!-- =====================================================
     5. THANH NAVBAR
===================================================== -->
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container-fluid">

        <!-- Logo -->
        <a
            class="navbar-brand navbar-brand-custom"
            href="<?= htmlspecialchars($homePath, ENT_QUOTES, 'UTF-8') ?>"
        >
            <i class="fas fa-graduation-cap fa-lg"></i>
            EDURA AI
        </a>

        <!-- Toggle Mobile -->
        <button
            class="navbar-toggler border-0 shadow-none"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarNav"
            aria-controls="navbarNav"
            aria-expanded="false"
            aria-label="Mở menu"
        >
            <span
                class="navbar-toggler-icon"
                style="filter: invert(1);"
            ></span>
        </button>

        <!-- Thông tin người dùng -->
        <div
            class="collapse navbar-collapse justify-content-end"
            id="navbarNav"
        >
            <div class="user-profile mt-3 mt-lg-0">

                <!-- Tên và quyền -->
                <div class="user-info d-none d-sm-block">
                    <div class="user-name">
                        <?= htmlspecialchars(
                            $user['full_name'] ?? 'Người dùng',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                    <div class="user-role">
                        <?= htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>

                <!-- Avatar -->
                <div class="avatar-circle">
                    <?= htmlspecialchars(
                        mb_strtoupper($firstLetter, 'UTF-8'),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <!-- Đăng xuất -->
                <div class="ms-2 ms-lg-4">
                    <a
                        href="<?= htmlspecialchars($logoutPath, ENT_QUOTES, 'UTF-8') ?>"
                        class="btn-logout"
                    >
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="d-none d-md-inline">
                            Đăng xuất
                        </span>
                    </a>
                </div>

            </div>
        </div>
    </div>
</nav>
