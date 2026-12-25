<?php
class LopRepository {
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
    }

    public function layBoMon(int $userId): string {
        $stmt = $this->db->prepare("SELECT department FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return trim((string)$stmt->fetchColumn());
    }

    public function layHocPhan(array $topics, bool $all): array {
        if ($all || empty($topics)) {
            return $this->db->query("SELECT * FROM courses ORDER BY course_name")->fetchAll();
        }

        $in = implode(',', array_fill(0, count($topics), '?'));
        $stmt = $this->db->prepare("SELECT * FROM courses WHERE course_name IN ($in) ORDER BY course_name");
        $stmt->execute($topics);
        return $stmt->fetchAll();
    }

    public function layHocPhanTheoId(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function luuSinhVien(array $s, array $course, string $password, ?int $teacherId): bool {
        if (empty($s['mssv']) || empty($s['fullname'])) return false;

        try {
            $stmt = $this->db->prepare("SELECT id FROM classes WHERE course_code = ? LIMIT 1");
            $stmt->execute([$course['course_code']]);
            $class = $stmt->fetch();

            if ($class) {
                $classId = $class['id'];
            } else {
                $name = !empty($s['class_name']) ? $s['class_name'] : 'Lớp ' . $course['course_code'];
                $stmt = $this->db->prepare(
                    "INSERT INTO classes (class_name, course_code, topic, teacher_id) VALUES (?, ?, ?, ?)"
                );
                $stmt->execute([$name, $course['course_code'], $course['course_name'], $teacherId]);
                $classId = $this->db->lastInsertId();
            }

            $date = DateTime::createFromFormat('d/m/Y', (string)($s['ngay_sinh'] ?? ''))
                ?: DateTime::createFromFormat('Y-m-d', (string)($s['ngay_sinh'] ?? ''));
            $birthDate = $date ? $date->format('Y-m-d') : null;

            $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$s['mssv']]);
            $existing = $stmt->fetch();

            if ($existing) {
                $this->db->prepare("UPDATE users SET class_id = ? WHERE id = ?")
                    ->execute([$classId, $existing['id']]);
            } else {
                $this->db->prepare("
                    INSERT INTO users
                    (username, password_hash, role, full_name, mssv, ngay_sinh, class_id)
                    VALUES (?, ?, 'student', ?, ?, ?, ?)
                ")->execute([
                    $s['mssv'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $s['fullname'],
                    $s['mssv'],
                    $birthDate,
                    $classId
                ]);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function layDanhSachLop(array $topics, bool $all): array
{
    $sql = "
        SELECT
            c.id,
            c.class_name,
            c.course_code,
            c.topic,
            c.teacher_id,
            MAX(u.full_name) AS teacher_name,
            (
                SELECT COUNT(*)
                FROM users u2
                WHERE u2.class_id = c.id
                  AND u2.role = 'student'
            ) AS student_count
        FROM classes c
        LEFT JOIN users u ON u.id = c.teacher_id
    ";

    if (!$all && !empty($topics)) {
        $in = implode(',', array_fill(0, count($topics), '?'));
        $sql .= " WHERE c.topic IN ($in)";
    }

    $sql .= "
        GROUP BY
            c.id,
            c.class_name,
            c.course_code,
            c.topic,
            c.teacher_id
        ORDER BY c.course_code ASC, c.id ASC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(!$all && !empty($topics) ? $topics : []);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
public function xoaLop(int $classId, int $userId, bool $isAdmin = false): string
{
    if ($classId <= 0 || $userId <= 0) {
        return 'invalid';
    }

    try {
        $this->db->beginTransaction();

        // Khóa bản ghi lớp trong lúc kiểm tra và xóa.
        $sql = "
            SELECT id, teacher_id
            FROM classes
            WHERE id = ?
        ";

        if (!$isAdmin) {
            $sql .= " AND teacher_id = ?";
        }

        $sql .= " FOR UPDATE";

        $stmt = $this->db->prepare($sql);

        if ($isAdmin) {
            $stmt->execute([$classId]);
        } else {
            $stmt->execute([$classId, $userId]);
        }

        $class = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$class) {
            $this->db->rollBack();
            return 'not_found';
        }

        // Kiểm tra sinh viên đang tham gia qua users.class_id.
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM users
            WHERE class_id = ?
              AND role = 'student'
        ");
        $stmt->execute([$classId]);

        $userStudentCount = (int) $stmt->fetchColumn();

        // Kiểm tra sinh viên đang tham gia qua student_classes.
        $stmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM student_classes
            WHERE class_id = ?
        ");
        $stmt->execute([$classId]);

        $enrollmentCount = (int) $stmt->fetchColumn();

        if ($userStudentCount > 0 || $enrollmentCount > 0) {
            $this->db->rollBack();
            return 'has_students';
        }

        // Xóa đúng lớp đã kiểm tra quyền sở hữu.
        $stmt = $this->db->prepare("
            DELETE FROM classes
            WHERE id = ?
        ");
        $stmt->execute([$classId]);

        if ($stmt->rowCount() !== 1) {
            $this->db->rollBack();
            return 'failed';
        }

        $this->db->commit();

        return 'success';

    } catch (Throwable $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        error_log('Lỗi xóa lớp: ' . $e->getMessage());

        return 'failed';
    }
}
}
