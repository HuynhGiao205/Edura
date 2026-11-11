<?php
require '../config/database.php';
$pdo = getDB();

// Xóa user cũ và tạo lại với pass đã hash
$pdo->exec("DELETE FROM users");

$users = [
    ['admin',    'Admin@123',    'admin',   'Quản trị viên'],
    ['teacher1', 'Teacher@123',  'teacher', 'Giáo viên A'],
    ['student1', 'Student@123',  'student', 'Học viên B'],
];

foreach ($users as $u) {
    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, full_name) VALUES (?,?,?,?)");
    $stmt->execute([$u[0], password_hash($u[1], PASSWORD_DEFAULT), $u[2], $u[3]]);
}

echo "Đã tạo xong users. Mật khẩu mẫu: Admin@123, Teacher@123, Student@123";