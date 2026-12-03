
<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

Auth::require();

$user = Auth::user();
$role = $user['role'] ?? '';

// Admin luôn sử dụng Dashboard riêng
if ($role === 'admin') {
    header('Location: admin/index.php');
    exit;
}

// Chỉ cho phép Giảng viên và Học viên sử dụng trang chủ này
if (!in_array($role, ['teacher', 'student'], true)) {
    header('Location: dang_nhap.php');
    exit;
}

$fullName = htmlspecialchars(
    $user['full_name'] ?? 'Người dùng',
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f3f6f9;
            font-family: 'Segoe UI', sans-serif;
            overflow-x: hidden;
        }

        .wrapper {
            display: flex;
            width: 100%;
            min-height: calc(100vh - 60px);
        }

        .main-content {
            width: 100%;
            padding: 40px;
        }

        .welcome-card {
            color: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        /* Giao diện riêng của Giảng viên */
        .teacher-welcome {
            background: linear-gradient(135deg, #2563eb, #60a5fa);
        }

        /* Giao diện riêng của Học viên */
        .student-welcome {
            background: linear-gradient(135deg, #059669, #34d399);
        }

        .welcome-icon {
            font-size: 42px;
            margin-bottom: 18px;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .welcome-card {
                padding: 25px;
            }
        }
    </style>
</head>

<body>

    <?php require __DIR__ . '/../src/Navbar.php'; ?>

    <div class="wrapper">

        <?php require __DIR__ . '/../src/Sidebar.php'; ?>

        <main class="main-content">

            <?php if ($role === 'teacher'): ?>

                <!-- KHU VỰC CHÀO MỪNG RIÊNG CỦA GIẢNG VIÊN -->
                <div class="welcome-card teacher-welcome">
                    <div class="welcome-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>

                    <h2 class="fw-bold mb-3">
                        Xin chào Giảng viên <?= $fullName ?>!
                    </h2>

                    <p class="fs-5 mb-2">
                        Chào mừng thầy/cô quay trở lại với Edura AI.
                    </p>

                    <p class="mb-0">
                        Hãy bắt đầu quản lý học phần, bài tập và đánh giá năng lực học viên.
                    </p>
                </div>

            <?php elseif ($role === 'student'): ?>

                <!-- KHU VỰC CHÀO MỪNG RIÊNG CỦA HỌC VIÊN -->
                <div class="welcome-card student-welcome">
                    <div class="welcome-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>

                    <h2 class="fw-bold mb-3">
                        Xin chào Học viên <?= $fullName ?>!
                    </h2>

                    <p class="fs-5 mb-2">
                        Chào mừng bạn quay trở lại với Edura AI.
                    </p>

                    <p class="mb-0">
                        Hãy tiếp tục học tập, hoàn thành bài tập và theo dõi kết quả đánh giá năng lực của mình.
                    </p>
                </div>

            <?php endif; ?>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
