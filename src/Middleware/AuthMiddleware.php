
<?php

require_once __DIR__ . '/../Auth.php';

/**
 * Middleware xác thực và phân quyền.
 */
class AuthMiddleware
{
    /**
     * Kiểm tra đăng nhập, CSRF và quyền truy cập.
     */
    public static function handle(
        ?array $allowedRoles = null,
        bool $verifyCsrf = false,
        string $forbiddenMessage = 'Bạn không có quyền truy cập chức năng này.'
    ): array {
        // Giữ nguyên cơ chế đăng nhập và bảo trì của hệ thống.
        Auth::require();

        $user = Auth::user();

        if (!$user) {
            http_response_code(401);
            exit;
        }

        // Kiểm tra CSRF nếu được yêu cầu.
        if ($verifyCsrf) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

            if (!Auth::verifyCsrfToken($token)) {
                self::respond(403, [
                    'success' => false,
                    'error' => 'Phiên yêu cầu không hợp lệ. Vui lòng tải lại trang.'
                ]);
            }
        }

        // Kiểm tra vai trò.
        if (
            $allowedRoles !== null &&
            !in_array($user['role'] ?? '', $allowedRoles, true)
        ) {
            self::respond(403, [
                'success' => false,
                'error' => $forbiddenMessage
            ]);
        }

        return $user;
    }

    /**
     * Kiểm tra quyền quản trị viên.
     */
    public static function admin(): array
    {
        return self::handle(['admin']);
    }

    /**
     * Kiểm tra quyền giảng viên.
     */
    public static function giaoVien(): array
    {
        return self::handle(['teacher', 'admin']);
    }

    /**
     * Kiểm tra quyền sinh viên.
     */
    public static function hocVien(): array
    {
        return self::handle(['student']);
    }

    /**
     * Trả phản hồi JSON và kết thúc.
     */
    private static function respond(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            $data,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_INVALID_UTF8_SUBSTITUTE
        );

        exit;
    }
}
