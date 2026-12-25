<?php

class SinhVienRepository
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layChuyenMon(int $userId): string
    {
        $stmt = $this->db->prepare("SELECT department FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return trim((string)$stmt->fetchColumn());
    }

    public function capNhatLop(int $studentId, ?int $classId): void
    {
        $stmt = $this->db->prepare("
            UPDATE users SET class_id = ?
            WHERE id = ? AND role = 'student'
        ");
        $stmt->execute([$classId, $studentId]);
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

    public function khoaNhieu(array $ids): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));

        if (empty($ids)) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            UPDATE users SET status = 'locked'
            WHERE id IN ($placeholders) AND role = 'student'
        ");
        $stmt->execute($ids);

        return count($ids);
    }

    public function layDanhSach(array $topics, string $filter, bool $all): array
    {
        $whereStatus = match ($filter) {
            'active' => "AND u.status = 'active'",
            'locked' => "AND u.status = 'locked'",
            default => ''
        };

        if ($all) {
            $students = $this->db->query("
                SELECT u.*, c.course_code, c.class_name, c.topic
                FROM users u
                LEFT JOIN classes c ON c.id = u.class_id
                WHERE u.role = 'student' $whereStatus
                ORDER BY c.course_code ASC, c.class_name ASC, u.full_name ASC
            ")->fetchAll();

            $classes = $this->db->query("
                SELECT id, course_code, class_name, topic
                FROM classes
                ORDER BY class_name
            ")->fetchAll();
        } else {
            $placeholders = implode(',', array_fill(0, count($topics), '?'));

            $stmt = $this->db->prepare("
                SELECT u.*, c.course_code, c.class_name, c.topic
                FROM users u
                JOIN classes c ON c.id = u.class_id
                WHERE u.role = 'student'
                    AND c.topic IN ($placeholders)
                    $whereStatus
                ORDER BY c.course_code ASC, c.class_name ASC, u.full_name ASC
            ");
            $stmt->execute($topics);
            $students = $stmt->fetchAll();

            $stmt = $this->db->prepare("
                SELECT id, course_code, class_name, topic
                FROM classes
                WHERE topic IN ($placeholders)
                ORDER BY class_name
            ");
            $stmt->execute($topics);
            $classes = $stmt->fetchAll();
        }

        return [
            'students' => $students,
            'classes' => $classes
        ];
    }
}
