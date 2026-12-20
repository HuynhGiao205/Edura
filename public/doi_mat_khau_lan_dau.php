
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';

Auth::require();

$user = Auth::user();

if (
    ($user['role'] ?? '') !== 'teacher' ||
    (int)($user['must_change_password'] ?? 0) !== 1
) {
    header('Location: trang_chu.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? null;
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!Auth::verifyCsrfToken($csrfToken)) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } elseif (strlen($password) < 8) {
        $error = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
    } elseif ($password === 'Teacher@123') {
        $error = 'Vui lòng không sử dụng lại mật khẩu mặc định.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $stmt = getDB()->prepare("
            UPDATE users
            SET password_hash = ?, must_change_password = 0
            WHERE id = ? AND role = 'teacher'
        ");

        $stmt->execute([
            password_hash($password, PASSWORD_DEFAULT),
            (int)$user['id']
        ]);

        $_SESSION['user']['must_change_password'] = 0;

        header('Location: trang_chu.php?password_changed=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đổi mật khẩu - Edura AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="text-center mb-3">Đổi mật khẩu lần đầu</h4>

                        <p class="text-muted text-center">
                            Vui lòng tạo mật khẩu mới trước khi sử dụng Edura AI.
                        </p>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label class="form-label">Mật khẩu mới</label>
                                <input type="password" name="password"
                                       class="form-control" minlength="8"
                                       autocomplete="new-password" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Xác nhận mật khẩu mới</label>
                                <input type="password" name="confirm_password"
                                       class="form-control" minlength="8"
                                       autocomplete="new-password" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Cập nhật mật khẩu
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
