<?php

class CauHoiRepository
{
    public function layDanhSachChuDe(): array
{
    $stmt = getDB()->query("
        SELECT DISTINCT topic
        FROM questions
        WHERE topic IS NOT NULL AND topic != ''

        UNION

        SELECT DISTINCT topic
        FROM learning_materials
        WHERE topic IS NOT NULL AND topic != ''
    ");

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
    public function layTatCa(): array
    {
        $stmt = getDB()->query("
            SELECT q.*, u.full_name AS author_name
            FROM questions q
            LEFT JOIN users u ON u.id = q.created_by
            WHERE q.status = 'active'
            ORDER BY q.id DESC
        ");

        return $stmt->fetchAll();
    }

    public function layChuyenMonNguoiDung(int $userId): string
    {
        $stmt = getDB()->prepare(
            "SELECT department FROM users WHERE id = ?"
        );
        $stmt->execute([$userId]);

        return trim((string)$stmt->fetchColumn());
    }

    public function layTheoChuDe(array $topics): array
    {
        if (empty($topics)) {
            return [];
        }

        $inQuery = implode(',', array_fill(0, count($topics), '?'));

        $stmt = getDB()->prepare("
            SELECT q.*, u.full_name AS author_name
            FROM questions q
            LEFT JOIN users u ON u.id = q.created_by
            WHERE q.status = 'active'
              AND q.topic IN ($inQuery)
            ORDER BY q.id DESC
        ");

        $stmt->execute($topics);

        return $stmt->fetchAll();
    }

    public function timTheoId(int $id): ?array
    {
        $stmt = getDB()->prepare(
            "SELECT * FROM questions WHERE id = ?"
        );
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function taoMoi(array $data): int
{
    $stmt = getDB()->prepare("
        INSERT INTO questions (
            content, attachment, type, options, correct_answer,
            rubric, difficulty, topic, created_by, deadline,
            duration, max_attempts, status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");

    $options = $data['options'] ?? null;

    if (is_array($options)) {
        $options = json_encode($options, JSON_UNESCAPED_UNICODE);
    }

    $stmt->execute([
        $data['content'],
        $data['attachment'] ?? null,
        $data['type'] ?? 'essay',
        $options,
        $data['correct_answer'] ?? null,
        $data['rubric'] ?? null,
        $data['difficulty'] ?? 1,
        $data['topic'] ?? null,
        $data['created_by'] ?? null,
        $data['deadline'] ?? null,
        $data['duration'] ?? null,
        max(1, min(100, (int)($data['max_attempts'] ?? 1)))
    ]);

    return (int)getDB()->lastInsertId();
}

    public function capNhat(int $id, array $data): void
{
    $stmt = getDB()->prepare("
        UPDATE questions
        SET content = ?,
            type = ?,
            topic = ?,
            difficulty = ?,
            rubric = ?,
            deadline = ?,
            duration = ?,
            max_attempts = ?,
            attachment = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $data['content'],
        $data['type'],
        $data['topic'],
        $data['difficulty'],
        $data['rubric'],
        $data['deadline'],
        $data['duration'] ?? null,
        max(1, min(100, (int)($data['max_attempts'] ?? 1))),
        $data['attachment'] ?? null,
        $id
    ]);
}

    public function anCauHoi(int $id): void
    {
        $stmt = getDB()->prepare("
            UPDATE questions
            SET status = 'hidden'
            WHERE id = ?
        ");

        $stmt->execute([$id]);
    }
    public function layChuDeCauHoi(): array
{
    $stmt = getDB()->query("
        SELECT DISTINCT topic
        FROM questions
        WHERE topic IS NOT NULL AND topic != ''
    ");

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
/**
 * Kiểm tra sinh viên có được phép truy cập bài thi hay không.
 *
 * - Câu hỏi có course_id: đối chiếu course_code của lớp.
 * - Câu hỏi không có course_id: đối chiếu topic của lớp.
 * - Lấy lớp từ cả student_classes và users.class_id.
 */
public function kiemTraSinhVienDuocLamBai(
    int $questionId,
    int $studentId
): bool {
    if ($questionId <= 0 || $studentId <= 0) {
        return false;
    }

    $stmt = getDB()->prepare("
        SELECT EXISTS (
            SELECT 1
            FROM questions q
            LEFT JOIN courses c ON c.id = q.course_id
            WHERE q.id = ?
              AND q.status = 'active'
              AND (
                    (
                        q.course_id IS NOT NULL
                        AND c.course_code IS NOT NULL
                        AND EXISTS (
                            SELECT 1
                            FROM (
                                SELECT class_id
                                FROM student_classes
                                WHERE student_id = ?

                                UNION

                                SELECT class_id
                                FROM users
                                WHERE id = ?
                                  AND class_id IS NOT NULL
                            ) enrolled
                            INNER JOIN classes cl
                                ON cl.id = enrolled.class_id
                            WHERE cl.course_code = c.course_code
                        )
                    )
                    OR
                    (
                        q.course_id IS NULL
                        AND q.topic IS NOT NULL
                        AND EXISTS (
                            SELECT 1
                            FROM (
                                SELECT class_id
                                FROM student_classes
                                WHERE student_id = ?

                                UNION

                                SELECT class_id
                                FROM users
                                WHERE id = ?
                                  AND class_id IS NOT NULL
                            ) enrolled
                            INNER JOIN classes cl
                                ON cl.id = enrolled.class_id
                            WHERE TRIM(cl.topic) = TRIM(q.topic)
                        )
                    )
              )
        )
    ");

    $stmt->execute([
        $questionId,
        $studentId,
        $studentId,
        $studentId,
        $studentId
    ]);

    return (bool)$stmt->fetchColumn();
}
public function layDanhSachChoSinhVien(int $studentId): array
{
    if ($studentId <= 0) {
        return [];
    }

    $stmt = getDB()->prepare("
        SELECT
            q.*,
            u.full_name AS author_name
        FROM questions q
        LEFT JOIN users u ON u.id = q.created_by
        LEFT JOIN courses c ON c.id = q.course_id
        WHERE q.status = 'active'
          AND EXISTS (
                SELECT 1
                FROM (
                    SELECT class_id
                    FROM student_classes
                    WHERE student_id = ?

                    UNION

                    SELECT class_id
                    FROM users
                    WHERE id = ?
                      AND class_id IS NOT NULL
                ) enrolled
                INNER JOIN classes cl
                    ON cl.id = enrolled.class_id
                WHERE
                    (
                        q.course_id IS NOT NULL
                        AND c.course_code IS NOT NULL
                        AND cl.course_code = c.course_code
                    )
                    OR
                    (
                        q.course_id IS NULL
                        AND q.topic IS NOT NULL
                        AND TRIM(cl.topic) = TRIM(q.topic)
                    )
          )
        ORDER BY q.id DESC
    ");

    $stmt->execute([$studentId, $studentId]);

    return $stmt->fetchAll();
}
}
