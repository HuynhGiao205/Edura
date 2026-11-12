<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

if (Auth::check()) {
    header('Location: trang_chu.php');
    exit;
}

$error = '';
<<<<<<< HEAD
=======
// Lấy lỗi từ session ra (nếu có) và xóa đi
>>>>>>> origin/main
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
<<<<<<< HEAD
    if (Auth::login($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        header('Location: trang_chu.php');
        exit;
    } else {
=======
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (Auth::login($username, $password)) {
        header('Location: trang_chu.php');
        exit;
    } else {
        // Lấy lỗi cụ thể từ hàm login truyền ra
>>>>>>> origin/main
        $error = $_SESSION['login_error'] ?? 'Đăng nhập thất bại.';
        unset($_SESSION['login_error']);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
<<<<<<< HEAD
    <title>Đăng nhập - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            color: white;
        }
        .glass-panel h2 { text-align: center; font-weight: 700; margin-bottom: 30px; }
        .form-control {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            border-radius: 10px;
            padding: 12px 15px;
        }
        .form-control::placeholder { color: rgba(255,255,255,0.7); }
        .form-control:focus {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            box-shadow: none;
            border: 1px solid rgba(255,255,255,0.5);
        }
        .input-group-text {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            border-radius: 10px 0 0 10px;
        }
        .btn-login {
            background: white;
            color: #764ba2;
            font-weight: 700;
            border-radius: 10px;
            padding: 12px;
            width: 100%;
            transition: all 0.3s;
            border: none;
            margin-top: 10px;
        }
        .btn-login:hover { background: #f0f0f0; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .demo-accounts { text-align: center; margin-top: 25px; font-size: 13px; color: rgba(255,255,255,0.8); }
        .error-msg { background: rgba(220, 53, 69, 0.8); padding: 10px; border-radius: 8px; text-align: center; margin-bottom: 20px; }
        
        /* CSS cho link quên mật khẩu */
        .forgot-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }
        .forgot-link:hover { color: white; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="glass-panel">
        <h2><i class="fas fa-graduation-cap me-2"></i>Edura AI</h2>
        
        <?php if ($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3 input-group">
                <span class="input-group-text"><i class="fas fa-user"></i></span>
                <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập" required>
            </div>
            <div class="mb-3 input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="Mật khẩu" required>
            </div>
            
            <!-- Thêm dòng chứa link Quên mật khẩu -->
            <div class="d-flex justify-content-end mb-2">
                <a href="quen_mat_khau.php" class="forgot-link">Quên mật khẩu?</a>
            </div>

            <button type="submit" class="btn-login">Đăng nhập ngay</button>
        </form>
        
        <div class="demo-accounts">
            <p class="mb-1"><i class="fas fa-info-circle"></i> Tài khoản Demo:</p>
            <span class="badge bg-light text-dark me-1">Admin: admin</span>
            <span class="badge bg-light text-dark me-1">GV: teacher1</span>
            <span class="badge bg-light text-dark">HV: student1</span><br>
            <small>(Mật khẩu: Admin@123 / Teacher@123 / Student@123)</small>
=======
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
>>>>>>> origin/main
        </div>
    </div>
</body>
</html>