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
    <title>Trang chủ - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f3f6f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        .wrapper { display: flex; width: 100%; min-height: calc(100vh - 60px); } /* Trừ đi chiều cao Navbar */
        .main-content { width: 100%; padding: 40px; }
        .welcome-card { background: linear-gradient(135deg, #4e54c8, #8f94fb); color: white; border-radius: 20px; padding: 40px; box-shadow: 0 10px 25px rgba(78, 84, 200, 0.2); }
        .avatar { width: 35px; height: 35px; border-radius: 50%; background: #fff; color: #4e54c8; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; }
    </style>
</head>
<body>
    
    <!-- 1. THANH NAVBAR NGANG TRÊN CÙNG -->
    <?php require __DIR__ . '/../src/Navbar.php'; ?>

    <div class="wrapper">
        <!-- 2. THANH SIDEBAR BÊN TRÁI -->
        <?php require __DIR__ . '/../src/Sidebar.php'; ?>
        
        <!-- 3. NỘI DUNG CHÍNH -->
        <div class="main-content">
            <div class="welcome-card">
                <h2>Xin chào, <?= htmlspecialchars($user['full_name']) ?>! 👋</h2>
                <p class="mb-0 fs-5">Chào mừng bạn đến với hệ thống đánh giá năng lực thông minh Edura AI.</p>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>