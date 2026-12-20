
<?php
// =====================================================
// 1. KIỂM TRA VÀ NẠP AUTH
// =====================================================
if (!class_exists('Auth')) {
    require_once dirname(__DIR__, 2) . '/Auth.php';
}

if (!isset($user) || !is_array($user)) {
    $user = Auth::user();
}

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
// 3. ĐƯỜNG DẪN
// =====================================================
$baseUrl = '/Edura/public';
$logoutPath = $baseUrl . '/dang_xuat.php';

if (($user['role'] ?? '') === 'admin') {
    $homePath = $baseUrl . '/admin/index.php';
} else {
    $homePath = $baseUrl . '/trang_chu.php';
}
?>

<!-- FONT CHỮ -->
<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<style>

.navbar-custom .btn-settings {
    width: 40px;
    height: 40px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 10px;
    text-decoration: none;
    transition: .2s ease;
}

.navbar-custom .btn-settings:hover {
    color: #5142C5;
    background: #fff;
}

/* =========================================
   EDURA AI - MODERN LAVENDER NAVBAR
========================================= */

.navbar-custom {
    min-height: 72px;
    padding: 10px 30px;
    background: linear-gradient(
        110deg,
        #373078 0%,
        #5144B8 55%,
        #6D5CE8 100%
    );
    box-shadow: 0 4px 18px rgba(66, 52, 150, 0.18);
    position: sticky;
    top: 0;
    z-index: 1030;
}

.navbar-brand-custom {
    color: #fff !important;
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: .7px;
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}

.navbar-brand-custom i {
    color: #DDD6FE;
    font-size: 1.8rem;
}

.navbar-custom .user-profile {
    display: flex;
    align-items: center;
    gap: 14px;
    color: #fff;
}

.navbar-custom .user-info {
    text-align: right;
    line-height: 1.4;
}

.navbar-custom .user-name {
    font-size: .94rem;
    font-weight: 700;
    color: #fff;
}

.navbar-custom .user-role {
    font-size: .7rem;
    font-weight: 600;
    letter-spacing: 1.2px;
    color: #DDD6FE;
    margin-top: 3px;
}

.navbar-custom .avatar-circle {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    border-radius: 14px;
    background: #F1EEFF;
    color: #5142C5;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    font-weight: 800;
    box-shadow: 0 3px 10px rgba(0,0,0,.12);
}

.navbar-custom .btn-logout {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 9px 16px;
    color: #fff;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.35);
    border-radius: 10px;
    font-size: .85rem;
    font-weight: 600;
    text-decoration: none;
    transition: .25s ease;
}

.navbar-custom .btn-logout:hover {
    color: #5142C5;
    background: #fff;
    border-color: #fff;
    transform: translateY(-1px);
}

.navbar-custom .navbar-toggler {
    border: 1px solid rgba(255,255,255,.4) !important;
    padding: 7px 10px;
}

@media (max-width: 768px) {
    .navbar-custom {
        padding: 10px 15px;
    }

    .navbar-brand-custom {
        font-size: 1.2rem;
    }

    .navbar-custom .user-profile {
        padding: 12px 0;
        justify-content: flex-end;
    }
}

</style>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container-fluid">

        <a
            class="navbar-brand navbar-brand-custom"
            href="<?= htmlspecialchars($homePath, ENT_QUOTES, 'UTF-8') ?>"
        >
            <i class="fas fa-graduation-cap fa-lg"></i>
            EDURA AI
        </a>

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

        <div
            class="collapse navbar-collapse justify-content-end"
            id="navbarNav"
        >
            <div class="user-profile mt-3 mt-lg-0">

            <?php if (($user['role'] ?? '') === 'admin'): ?>
    <a
        href="<?= $baseUrl ?>/admin/cau_hinh.php"
        class="btn-settings"
        title="Cấu hình hệ thống"
        aria-label="Cấu hình hệ thống"
    >
        <i class="fas fa-cog"></i>
    </a>
<?php endif; ?>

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

                <div class="avatar-circle">
                    <?= htmlspecialchars(
                        mb_strtoupper($firstLetter, 'UTF-8'),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>

                <div class="ms-2 ms-lg-4">
                    <a
                        href="<?= htmlspecialchars($logoutPath, ENT_QUOTES, 'UTF-8') ?>"
                        class="btn-logout"
                    >
                        <i class="fas fa-sign-out-alt"></i>
                        <span class="d-none d-md-inline">Đăng xuất</span>
                    </a>
                </div>

            </div>
        </div>
    </div>
</nav>
