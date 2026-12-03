<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

// Xử lý logic đăng nhập
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (Auth::login($username, $password)) {
        $role = Auth::user()['role'];
        
        // SỬA TẠI ĐÂY: Đưa tất cả về trang chủ (trang Xin chào) đầu tiên
        if ($role === 'admin') {
    header('Location: admin/index.php');
} elseif ($role === 'teacher' || $role === 'student') {
    header('Location: trang_chu.php');
} else {
    header('Location: dang_nhap.php');
}
        exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - Edura AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            margin: 0;
            color: white;
            background-image: url('https://images.unsplash.com/photo-1524178232363-1fb2b075b655?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            position: relative;
            z-index: 0;
        }
        body::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.35) 0%, rgba(30, 58, 138, 0.45) 100%); 
            z-index: -1;
        }
        .main-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 24px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        .login-logo {
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.8rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .input-group {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        .input-group:focus-within {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.8);
            box-shadow: 0 0 15px rgba(255, 255, 255, 0.1);
        }
        .input-group-text {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.9);
            padding-left: 20px;
        }
        .form-control {
            background: transparent;
            border: none;
            color: white;
            padding: 15px;
            font-size: 1rem;
            font-weight: 500;
        }
        .form-control::placeholder { color: rgba(255, 255, 255, 0.7); }
        .form-control:focus { background: transparent; color: white; box-shadow: none; }
        .btn-login {
            background: white;
            color: #1e3a8a;
            font-weight: 800;
            font-size: 1.1rem;
            padding: 15px;
            border-radius: 12px;
            width: 100%;
            border: none;
            transition: 0.3s;
            margin-top: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .btn-login:hover { background: #f8f9fa; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.2); }
        .forgot-password {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            font-size: 0.9rem;
            display: block;
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
        }
        .demo-accounts {
            text-align: center;
            margin-top: 25px;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
        }
        .demo-accounts span {
            display: inline-block;
            background: rgba(255, 255, 255, 0.25);
            padding: 4px 10px;
            border-radius: 6px;
            margin: 2px;
            color: white;
            font-weight: 600;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .site-footer {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding: 20px 0;
            text-align: center;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.9);
        }
        .footer-contact-info { display: flex; justify-content: center; gap: 30px; margin-bottom: 10px; flex-wrap: wrap; }
        .footer-contact-info span { display: flex; align-items: center; gap: 8px; transition: color 0.3s; }
        .footer-contact-info span:hover { color: #fbbf24; }
        .footer-contact-info i { color: #fbbf24; }
    </style>
</head>
<body>

    <main class="main-content">
        <div class="login-card">
            <div class="login-logo"><i class="fas fa-graduation-cap"></i> Edura AI</div>
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 text-center small fw-bold" style="background: rgba(220, 53, 69, 0.9); border: none; color: white; border-radius: 10px;">
                    <i class="fas fa-exclamation-triangle me-1"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập" required>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Mật khẩu" required>
                </div>
                <a href="quen_mat_khau.php" class="forgot-password">Quên mật khẩu?</a>
                <button type="submit" class="btn-login text-uppercase">Đăng nhập ngay</button>
            </form>

            <div class="demo-accounts">
                <i class="fas fa-info-circle"></i> Tài khoản Demo:<br>
                <span>Admin: admin</span> <span>GV: teacher1</span> <span>HV: student1</span>
                                (Mật khẩu: 11111 / Teacher@123 / Student@123)
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-contact-info">
                <span><i class="fas fa-map-marker-alt"></i> 459 Tôn Đức Thắng, Quận Liên Chiểu, TP. Đà Nẵng</span>
                <span><i class="fas fa-phone-alt"></i> (0236) 3841 323</span>
                <span><i class="fas fa-envelope"></i> support@edura.edu.vn</span>
            </div>
            <div>&copy; <?= date('Y') ?> Edura AI - Hệ thống đánh giá năng lực thông minh.</div>
        </div>
    </footer>
</body>
</html>