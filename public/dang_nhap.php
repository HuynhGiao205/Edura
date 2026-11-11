<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

if (Auth::check()) {
    header('Location: trang_chu.php');
    exit;
}

$error = '';
// Lấy lỗi từ session ra (nếu có) và xóa đi
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (Auth::login($username, $password)) {
        header('Location: trang_chu.php');
        exit;
    } else {
        // Lấy lỗi cụ thể từ hàm login truyền ra
        $error = $_SESSION['login_error'] ?? 'Đăng nhập thất bại.';
        unset($_SESSION['login_error']);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Hệ thống Đánh giá Năng lực AI</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); width: 100%; max-width: 400px; }
        h2 { text-align: center; color: #333; margin-bottom: 30px; margin-top: 0; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        .form-group input:focus { border-color: #667eea; outline: none; }
        .btn-submit { width: 100%; padding: 12px; background: #667eea; color: white; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .btn-submit:hover { background: #5a6fd6; }
        .error { color: #e53e3e; text-align: center; margin-bottom: 15px; font-size: 14px; font-weight: bold; }
        .demo-accounts { margin-top: 20px; font-size: 13px; color: #666; text-align: center; border-top: 1px solid #eee; padding-top: 15px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Hệ thống Đánh giá AI</h2>
        <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Tên đăng nhập</label>
                <input type="text" name="username" required placeholder="Nhập tên đăng nhập...">
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <input type="password" name="password" required placeholder="Nhập mật khẩu...">
            </div>
            <button type="submit" class="btn-submit">Đăng nhập</button>
        </form>
        <div class="demo-accounts">
            <p><b>Tài khoản demo:</b></p>
            <p>Giáo viên: teacher1 / Teacher@123</p>
            <p>Học viên: student1 / Student@123</p>
        </div>
    </div>
</body>
</html>