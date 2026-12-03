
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

    <style>
        body {
            background: #f3f6f9;
            font-family: 'Segoe UI', sans-serif;
            overflow-x: hidden;
            margin: 0;
        }

        .wrapper {
            display: flex;
            width: 100%;
            min-height: calc(100vh - 64px);
        }

        .admin-home-content {
            flex: 1;
            min-width: 0;
            padding: 35px;
        }

        .welcome-card {
            background: linear-gradient(135deg, #4e54c8, #8f94fb);
            color: white;
            border-radius: 20px;
            padding: 40px;
            min-height: 280px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(78, 84, 200, 0.18);
        }

        .welcome-icon {
            font-size: 42px;
            margin-bottom: 22px;
        }

        .welcome-card h2 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 18px;
        }

        .welcome-card .welcome-description {
            font-size: 21px;
            margin-bottom: 12px;
        }

        .welcome-card .welcome-subtitle {
            font-size: 17px;
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .admin-home-content {
                padding: 20px;
            }

            .welcome-card {
                padding: 25px;
                min-height: 240px;
            }

            .welcome-card h2 {
                font-size: 25px;
            }

            .welcome-card .welcome-description {
                font-size: 18px;
            }
        }
    </style>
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

</body>
</html>
