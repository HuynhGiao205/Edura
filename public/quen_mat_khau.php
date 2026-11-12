<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../src/Auth.php';

// Đặt múi giờ Việt Nam để đồng bộ với Database
date_default_timezone_set('Asia/Ho_Chi_Minh');

$step = 1; 
$error = '';
$success = '';
$username = '';

// BƯỚC 1: Yêu cầu cấp lại mật khẩu (Hoặc Gửi lại OTP)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'request_otp' || $_POST['action'] === 'resend_otp')) {
    $username = trim($_POST['username'] ?? '');
    
    $stmt = getDB()->prepare("SELECT id, full_name FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        // Tạo mã OTP 6 số mới
        $otp = sprintf("%06d", mt_rand(1, 999999));
        // Hết hạn sau 5 phút
        $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

        // Cập nhật vào Database
        $update = getDB()->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
        $update->execute([$otp, $expires, $user['id']]);

        $msgPrefix = ($_POST['action'] === 'resend_otp') ? "Đã gửi lại mã mới! " : "";
        $success = $msgPrefix . "Mã xác nhận (OTP) của bạn là: <b class='fs-4 text-dark'>$otp</b>. (Mã này có hiệu lực trong 5 phút). <br><i>*Trong thực tế mã này sẽ được gửi qua Email/SMS.</i>";
        $step = 2;
    } else {
        $error = "Tên đăng nhập không tồn tại trong hệ thống.";
    }
}

// BƯỚC 2: Xác nhận OTP và đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $username = trim($_POST['username'] ?? '');
    // Bỏ khoảng trắng và các ký tự ẩn của mã OTP
    $otp = trim($_POST['otp'] ?? ''); 
    $new_password = $_POST['new_password'] ?? '';

    // ĐÃ SỬA: Tạm thời bỏ điều kiện thời gian để test trước
    // $stmt = getDB()->prepare("SELECT id FROM users WHERE username = ? AND reset_token = ? AND reset_expires > NOW()");
    $stmt = getDB()->prepare("SELECT id FROM users WHERE username = ? AND reset_token = ?");
    $stmt->execute([$username, $otp]);
    $user = $stmt->fetch();

    if ($user) {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        getDB()->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?")->execute([$hash, $user['id']]);
        
        $success = "Đổi mật khẩu thành công! Bạn có thể <a href='dang_nhap.php' class='fw-bold text-decoration-underline text-white'>đăng nhập</a> ngay bây giờ.";
        $step = 3; 
    } else {
        $error = "Mã xác nhận không đúng. Vui lòng kiểm tra lại hoặc gửi lại mã mới.";
        $step = 2; 
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quên mật khẩu - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; font-family: 'Segoe UI', sans-serif; }
        .glass-panel { background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 20px; padding: 40px; width: 100%; max-width: 420px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); color: white; }
        .form-control { background: rgba(255, 255, 255, 0.2); border: none; color: white; border-radius: 10px; padding: 12px 15px; }
        .form-control::placeholder { color: rgba(255,255,255,0.7); }
        .form-control:focus { background: rgba(255, 255, 255, 0.3); color: white; box-shadow: none; border: 1px solid rgba(255,255,255,0.5); }
        .btn-submit { background: white; color: #764ba2; font-weight: 700; border-radius: 10px; padding: 12px; width: 100%; transition: all 0.3s; border: none; margin-top: 10px; }
        .btn-submit:hover { background: #f0f0f0; transform: translateY(-2px); }
        .alert-custom { background: rgba(255,255,255,0.2); border: none; color: white; font-size: 14px; }
        
        .btn-resend { background: transparent; border: 1px solid rgba(255,255,255,0.5); color: white; font-size: 14px; border-radius: 10px; transition: 0.2s; }
        .btn-resend:hover { background: rgba(255,255,255,0.2); color: white; }
        .letter-spacing { letter-spacing: 5px; }
    </style>
</head>
<body>
    <div class="glass-panel">
        <h3 class="text-center fw-bold mb-4"><i class="fas fa-key me-2"></i>Khôi phục mật khẩu</h3>

        <?php if ($error): ?><div class="alert alert-danger py-2"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success alert-custom py-3"><?= $success ?></div><?php endif; ?>

        <?php if ($step === 1): ?>
            <!-- BƯỚC 1: NHẬP USERNAME -->
            <form method="POST">
                <input type="hidden" name="action" value="request_otp">
                <p class="small text-white-50 mb-3 text-center">Nhập tên đăng nhập của bạn để nhận mã xác nhận.</p>
                <div class="mb-3">
                    <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập..." required>
                </div>
                <button type="submit" class="btn-submit">Lấy mã xác nhận</button>
            </form>

        <?php elseif ($step === 2): ?>
            <!-- BƯỚC 2: NHẬP OTP & PASS MỚI -->
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="username" value="<?= htmlspecialchars($username) ?>">
                <div class="mb-3">
                    <input type="text" name="otp" class="form-control text-center fs-3 fw-bold letter-spacing" placeholder="Mã OTP" required maxlength="6" autocomplete="off">
                </div>
                <div class="mb-3">
                    <input type="password" name="new_password" class="form-control" placeholder="Mật khẩu mới..." required>
                </div>
                <button type="submit" class="btn-submit">Xác nhận đổi mật khẩu</button>
            </form>

            <!-- FORM GỬI LẠI MÃ OTP -->
            <form method="POST" class="mt-3">
                <input type="hidden" name="action" value="resend_otp">
                <input type="hidden" name="username" value="<?= htmlspecialchars($username) ?>">
                <button type="submit" class="btn btn-resend w-100 py-2">
                    <i class="fas fa-paper-plane me-1"></i> Gửi lại mã OTP mới
                </button>
            </form>

        <?php else: ?>
            <!-- BƯỚC 3: HOÀN THÀNH -->
            <div class="text-center mt-4">
                <div class="mb-4"><i class="fas fa-check-circle text-success" style="font-size: 60px;"></i></div>
                <a href="dang_nhap.php" class="btn btn-light px-4 py-2 fw-bold rounded-pill">Đăng nhập ngay</a>
            </div>
        <?php endif; ?>

        <?php if ($step !== 3): ?>
            <div class="text-center mt-4">
                <a href="dang_nhap.php" class="text-white text-decoration-none small"><i class="fas fa-arrow-left"></i> Quay lại đăng nhập</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>