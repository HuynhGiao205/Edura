
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';

Auth::require('admin');

$user = Auth::user();

$fullName = htmlspecialchars(
    $user['full_name'] ?? 'Quản trị viên',
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trang chủ Admin - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/admin_home.css">
</head>

<body>

    <?php require __DIR__ . '/../../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

        <main class="admin-home-content">

            <!-- TRANG CHỦ RIÊNG CỦA ADMIN -->
            <section class="welcome-card">

                <div class="welcome-icon">
                    <i class="fas fa-user-shield"></i>
                </div>

                <h2>
                    Xin chào, <?= $fullName ?>! 👋
                </h2>

                <p class="welcome-description">
                    Chào mừng bạn quay trở lại với hệ thống Edura AI.
                </p>

                <p class="welcome-subtitle">
                    Hãy bắt đầu quản lý và theo dõi hoạt động của toàn bộ hệ thống.
                </p>

            </section>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


    <?php require __DIR__ . '/../../src/View/layout/Footer.php'; ?>
</body>
</html>
