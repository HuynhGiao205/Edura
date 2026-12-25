<?php

class SinhVienAdminRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layDanhSachLop(): array
    {
        return $this->db
            ->query("SELECT id, class_name FROM classes ORDER BY class_name")
            ->fetchAll();
    }

    public function layDanhSachHocVien(string $filter): array
    {
        $whereStatus = match ($filter) {
            'active' => "AND u.status = 'active'",
            'locked' => "AND u.status = 'locked'",
            default => ''
        };

        return $this->db->query("
            SELECT u.*, c.class_name
            FROM users u
            LEFT JOIN classes c ON c.id = u.class_id
            WHERE u.role = 'student' $whereStatus
            ORDER BY u.id DESC
        ")->fetchAll();
    }

    public function capNhatLop(int $studentId, ?int $classId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users SET class_id = ?
            WHERE id = ? AND role = 'student'
        ");
        $stmt->execute([$classId, $studentId]);
    }

    public function khoaNhieu(array $ids): void
    {
        if (!$ids) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            UPDATE users SET status = 'locked'
            WHERE id IN ($placeholders) AND role = 'student'
        ");
        $stmt->execute($ids);
    }

    public function doiTrangThai(int $studentId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users
            SET status = IF(status = 'active', 'locked', 'active')
            WHERE id = ? AND role = 'student'
        ");
        $stmt->execute([$studentId]);
    }
}
