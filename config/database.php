<?php
// Bật hiển thị lỗi để debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = 'localhost';
<<<<<<< HEAD
        $db   = 'edura';
=======
        $db   = 'capstone_ai';
>>>>>>> origin/main
        $user = 'root';
        $pass = ''; // Mặc định XAMPP không có mật khẩu
        $dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";
        
        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die("Lỗi kết nối Database: " . $e->getMessage());
        }
    }
    return $pdo;
<<<<<<< HEAD
}
=======
} 
>>>>>>> origin/main
