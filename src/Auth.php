
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth
{
    /**
     * Lấy đường dẫn gốc của thư mục public.
     * Ví dụ: /Edura/public
     */
    private static function getBaseUrl(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

        $pos = strpos($scriptName, '/public/');

        if ($pos !== false) {
            return substr($scriptName, 0, $pos + 7);
        }

        // Đường dẫn dự phòng theo cấu trúc dự án hiện tại
        return '/Edura/public';
    }

    /**
     * Tạo hoặc lấy CSRF token.
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Kiểm tra CSRF token.
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (
            !is_string($token) ||
            empty($_SESSION['csrf_token']) ||
            $token === ''
        ) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Kiểm tra chế độ bảo trì.
     */
    public static function isMaintenance(): bool
    {
        $stmt = getDB()->prepare("
            SELECT setting_value
            FROM system_settings
            WHERE setting_key = 'maintenance_mode'
        ");

        $stmt->execute();

        return $stmt->fetchColumn() === '1';
    }

    /**
     * Đăng nhập.
     */
    public static function login(string $username, string $password): bool
    {
        $stmt = getDB()->prepare("
            SELECT *
            FROM users
            WHERE username = ?
        ");

        $stmt->execute([$username]);

        $user = $stmt->fetch();

        if (!$user) {
            $_SESSION['login_error'] = 'Tài khoản hoặc mật khẩu không chính xác!';
            return false;
        }

        // Kiểm tra tài khoản bị khóa
        if (
            isset($user['status']) &&
            $user['status'] === 'locked'
        ) {
            $_SESSION['login_error'] =
                'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên!';

            return false;
        }

        // Kiểm tra mật khẩu
        if (!password_verify($password, $user['password_hash'])) {
            $_SESSION['login_error'] =
                'Tài khoản hoặc mật khẩu không chính xác!';

            return false;
        }

        // Kiểm tra chế độ bảo trì
        if (
            $user['role'] !== 'admin' &&
            self::isMaintenance()
        ) {
            $_SESSION['login_error'] =
                'Hệ thống đang bảo trì. Vui lòng quay lại sau!';

            return false;
        }

        // Tạo lại session ID để tăng bảo mật
        session_regenerate_id(true);

        $_SESSION['user'] = [
    'id'                  => $user['id'],
    'username'            => $user['username'],
    'role'                => $user['role'],
    'full_name'           => $user['full_name'],
    'must_change_password' => (int)($user['must_change_password'] ?? 0),
];

        unset($_SESSION['login_error']);

        return true;
    }

    /**
     * Lấy thông tin người dùng hiện tại.
     */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Kiểm tra đăng nhập và quyền.
     */
    public static function check(?string $role = null): bool
    {
        $user = self::user();

        if (!$user) {
            return false;
        }

        if ($role !== null && $user['role'] !== $role) {
            return false;
        }

        return true;
    }

    /**
     * Bắt buộc đăng nhập.
     * Có thể truyền role nếu muốn giới hạn quyền.
     */
    public static function require(?string $role = null): void
    {
        // Kiểm tra đăng nhập và quyền
        if (!self::check($role)) {
            header('Location: ' . self::getBaseUrl() . '/dang_nhap.php');
            exit;
        }

        // Bắt buộc giảng viên đổi mật khẩu lần đầu đăng nhập.
$currentUser = self::user();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

if (
    ($currentUser['role'] ?? '') === 'teacher' &&
    (int)($currentUser['must_change_password'] ?? 0) === 1 &&
    $currentPage !== 'doi_mat_khau_lan_dau.php'
) {
    header('Location: ' . self::getBaseUrl() . '/doi_mat_khau_lan_dau.php');
    exit;
}

        // Kiểm tra chế độ bảo trì
        // Admin vẫn được phép truy cập
        if (
            self::user()['role'] !== 'admin' &&
            self::isMaintenance()
        ) {
            $homeUrl = self::getBaseUrl() . '/trang_chu.php';

            die("
                <div style='
                    font-family:sans-serif;
                    text-align:center;
                    margin-top:100px;
                    padding:20px;
                '>
                    <h2 style='color:#e53e3e;'>
                        Hệ thống đang bảo trì
                    </h2>

                    <p>
                        Hệ thống đang được nâng cấp để phục vụ tốt hơn.
                        Vui lòng quay lại sau ít phút!
                    </p>

                    <a href='$homeUrl' style='
                        display:inline-block;
                        padding:10px 20px;
                        background:#3182ce;
                        color:white;
                        text-decoration:none;
                        border-radius:5px;
                    '>
                        Về trang chủ
                    </a>
                </div>
            ");
        }
    }

    /**
     * Đăng xuất.
     */
    public static function logout(): void
    {
        // Xóa toàn bộ dữ liệu session
        $_SESSION = [];

        // Xóa cookie session
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // Hủy session
        session_destroy();

        // Chuyển về trang đăng nhập
        header('Location: ' . self::getBaseUrl() . '/dang_nhap.php');
        exit;
    }
}
