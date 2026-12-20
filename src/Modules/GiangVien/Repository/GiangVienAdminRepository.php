<?php

class GiangVienAdminRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layDanhSach(): array
    {
        return $this->db->query("
            SELECT *
            FROM users
            WHERE role = 'teacher'
            ORDER BY id DESC
        ")->fetchAll();
    }

    public function doiTrangThai(int $userId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET status = IF(status = 'active', 'locked', 'active')
            WHERE id = ? AND role = 'teacher'
        ");
        $stmt->execute([$userId]);
    }

    public function capNhatChuyenMon(int $userId, string $department): void
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET department = ?
            WHERE id = ? AND role = 'teacher'
        ");
        $stmt->execute([$department !== '' ? $department : null, $userId]);
    }

    public function kiemTraUsername(string $username): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM users
            WHERE username = ?
        ");
        $stmt->execute([$username]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function themGiangVien(
    string $username,
    string $fullName,
    string $department
): void {
    $defaultPassword = 'Teacher@123';

    $stmt = $this->db->prepare("
        INSERT INTO users (
            username,
            password_hash,
            role,
            full_name,
            department,
            status,
            must_change_password
        )
        VALUES (?, ?, 'teacher', ?, ?, 'active', 1)
    ");

    $stmt->execute([
        $username,
        password_hash($defaultPassword, PASSWORD_DEFAULT),
        $fullName,
        $department !== '' ? $department : null
    ]);
}
}