<?php

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $envFile = dirname(__DIR__) . '/.env';

        if (is_file($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);

                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                    continue;
                }

                [$key, $value] = explode('=', $line, 2);

                if (getenv(trim($key)) === false) {
                    putenv(trim($key) . '=' . trim($value, " \t\n\r\0\x0B\"'"));
                }
            }
        }

        $host = getenv('DB_HOST') ?: 'localhost';
        $db   = getenv('DB_NAME') ?: '';
        $user = getenv('DB_USER') ?: '';
        $pass = getenv('DB_PASS') ?: '';

        if ($db === '' || $user === '') {
            throw new RuntimeException('Thiếu cấu hình database trong .env');
        }

        try {
            $pdo = new PDO(
                "mysql:host=$host;dbname=$db;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.');
        }
    }

    return $pdo;
}