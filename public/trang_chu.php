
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

// Chỉ cho phép Giảng viên và Sinh viên sử dụng trang chủ này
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
        
/* ===== TỔNG THỂ ===== */
body {
    background: linear-gradient(
        135deg,
        #f8f7ff 0%,
        #f0edff 45%,
        #f8f5ff 100%
    );
    font-family: 'Segoe UI', sans-serif;
    overflow-x: hidden;
    min-height: 100vh;
}

/* ===== BỐ CỤC ===== */
.wrapper {
    display: flex;
    width: 100%;
    min-height: calc(100vh - 60px);
}

.main-content {
    width: 100%;
    padding: 40px;
    position: relative;
}

/* ===== KHUNG CHÀO MỪNG ===== */
.welcome-card {
    color: white;
    border-radius: 22px;
    padding: 40px;
    box-shadow: 0 12px 30px rgba(79, 70, 229, 0.16);
    position: relative;
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.welcome-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 35px rgba(79, 70, 229, 0.2);
}

/* Hiệu ứng trang trí */
.welcome-card::after {
    content: "";
    position: absolute;
    width: 220px;
    height: 220px;
    right: -55px;
    top: -85px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.12);
    pointer-events: none;
}

.welcome-icon {
    font-size: 42px;
    margin-bottom: 18px;
    position: relative;
    z-index: 1;
}

.welcome-card h2,
.welcome-card p {
    position: relative;
    z-index: 1;
}

/* ===== GIẢNG VIÊN ===== */
.teacher-welcome {
    background: linear-gradient(135deg, #4f46e5, #818cf8);
}

/* ===== SINH VIÊN ===== */
.student-welcome {
    background: linear-gradient(135deg, #059669, #34d399);
}

/* ===== RESPONSIVE ===== */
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
                        Hãy bắt đầu quản lý học phần, bài tập và đánh giá năng lực sinh viên.
                    </p>
                </div>

            <?php elseif ($role === 'student'): ?>

                <!-- KHU VỰC CHÀO MỪNG RIÊNG CỦA SINH VIÊN -->
                <div class="welcome-card student-welcome">
                    <div class="welcome-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>

                    <h2 class="fw-bold mb-3">
                        Xin chào <?= $fullName ?>!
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

    <?php require __DIR__ . '/../src/View/layout/Footer.php'; ?>
</body>
</html>
