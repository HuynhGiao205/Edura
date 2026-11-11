<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    public static function login(string $username, string $password): bool {
        $stmt = getDB()->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Kiểm tra tài khoản bị khóa
            if (isset($user['status']) && $user['status'] === 'locked') {
                $_SESSION['login_error'] = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên!';
                return false;
            }

            // Kiểm tra mật khẩu
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                    'full_name' => $user['full_name'],
                ];
                unset($_SESSION['login_error']); // Xóa lỗi cũ nếu thành công
                return true;
            }
        }
        
        // Sai tài khoản hoặc mật khẩu
        $_SESSION['login_error'] = 'Tài khoản hoặc mật khẩu không chính xác!';
        return false;
    }

    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public static function check(?string $role = null): bool {
        $u = self::user();
        if (!$u) return false;
        if ($role && $u['role'] !== $role) return false;
        return true;
    }

    public static function require(?string $role = null): void {
        if (!self::check($role)) {
            header('Location: /capstone-ai/public/dang_nhap.php');
            exit;
        }
    }

    public static function logout(): void {
        session_destroy();
        header('Location: /capstone-ai/public/dang_nhap.php');
        exit;
    }
}