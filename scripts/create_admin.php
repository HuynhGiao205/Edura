<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Chi duoc chay bang PHP CLI.\n");
}

require_once __DIR__ . '/../config/database.php';

function nhap(string $label): string
{
    echo $label;
    return trim((string) fgets(STDIN));
}

try {
    $db = getDB();

    $count = (int) $db
        ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
        ->fetchColumn();

    if ($count > 0) {
        exit("He thong da co tai khoan admin. Khong tao them.\n");
    }

    $username = nhap('Username: ');
    $fullName = nhap('Ho ten: ');
    $password = nhap('Mat khau (toi thieu 12 ky tu): ');
    $confirm = nhap('Nhap lai mat khau: ');

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
        exit("Username khong hop le.\n");
    }

    if ($fullName === '' || mb_strlen($fullName) > 100) {
        exit("Ho ten khong hop le.\n");
    }

    if (strlen($password) < 12 || $password !== $confirm) {
        exit("Mat khau khong hop le hoac khong trung khop.\n");
    }

    $stmt = $db->prepare(
        "INSERT INTO users (username, password_hash, role, full_name, status)
         VALUES (?, ?, 'admin', ?, 'active')"
    );

    $stmt->execute([
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        $fullName
    ]);

    echo "Tao tai khoan admin thanh cong.\n";

} catch (Throwable $e) {
    fwrite(STDERR, "Loi: " . $e->getMessage() . "\n");
    exit(1);
}
