<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
<<<<<<< HEAD
    // Hàm tự động lấy đường dẫn gốc của dự án (giúp không bị lỗi khi đổi tên thư mục)
    private static function getBaseUrl(): string {
        $currentDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $pos = strpos($currentDir, '/public');
        if ($pos !== false) {
            return substr($currentDir, 0, $pos + 7); // Trả về đường dẫn đến thư mục /public
        }
        return '/edura/public'; // Fallback nếu không tìm thấy
    }

    public static function isMaintenance(): bool {
        $stmt = getDB()->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'");
        $stmt->execute();
        return $stmt->fetchColumn() === '1';
    }

=======
>>>>>>> origin/main
    public static function login(string $username, string $password): bool {
        $stmt = getDB()->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
<<<<<<< HEAD

        if ($user) {
            // Kiểm tra khóa
=======
        
        if ($user) {
            // Kiểm tra tài khoản bị khóa
>>>>>>> origin/main
            if (isset($user['status']) && $user['status'] === 'locked') {
                $_SESSION['login_error'] = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên!';
                return false;
            }

            // Kiểm tra mật khẩu
            if (password_verify($password, $user['password_hash'])) {
<<<<<<< HEAD
                // Kiểm tra bảo trì
                if ($user['role'] !== 'admin' && self::isMaintenance()) {
                    $_SESSION['login_error'] = 'Hệ thống đang bảo trì. Vui lòng quay lại sau!';
                    return false;
                }

                // Bảo mật: Tạo lại session ID để chống tấn công
                session_regenerate_id(true);

                $_SESSION['user'] = [
                    'id'        => $user['id'],
                    'username'  => $user['username'],
                    'role'      => $user['role'],
                    'full_name' => $user['full_name'],
                ];
                unset($_SESSION['login_error']);
                return true;
            }
        }

=======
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
>>>>>>> origin/main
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
<<<<<<< HEAD
        // 1. Kiểm tra đăng nhập
        if (!self::check($role)) {
            header('Location: ' . self::getBaseUrl() . '/dang_nhap.php');
            exit;
        }

        // 2. Kiểm tra bảo trì (Admin không bị chặn)
        if (self::user()['role'] !== 'admin' && self::isMaintenance()) {
            $homeUrl = self::getBaseUrl() . '/trang_chu.php';
            
            // Trả về giao diện bảo trì
            die("
                <div style='font-family:sans-serif; text-align:center; margin-top:100px; padding:20px;'>
                    <h2 style='color:#e53e3e;'>🛠️ Hệ thống đang bảo trì</h2>
                    <p>Hệ thống đang được nâng cấp để phục vụ tốt hơn. Vui lòng quay lại sau ít phút!</p>
                    <a href='$homeUrl' style='display:inline-block; padding:10px 20px; background:#3182ce; color:white; text-decoration:none; border-radius:5px;'>Về trang chủ</a>
                </div>
            ");
        }
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        header('Location: ' . self::getBaseUrl() . '/dang_nhap.php');
=======
        if (!self::check($role)) {
            header('Location: /edura/public/dang_nhap.php');
            exit;
        }
    }

    public static function logout(): void {
        session_destroy();
        header('Location: /edura/public/dang_nhap.php');
>>>>>>> origin/main
        exit;
    }
}