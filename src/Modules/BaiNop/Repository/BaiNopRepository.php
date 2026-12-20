
<?php

/**
 * Truy vấn dữ liệu bài nộp.
 */
class BaiNopRepository
{
    public function layBoMonNguoiDung(int $userId): string
    {
        $stmt = getDB()->prepare(
            "SELECT department FROM users WHERE id = ?"
        );
        $stmt->execute([$userId]);

        return trim((string)$stmt->fetchColumn());
    }

    public function layTatCa(): array
    {
        $stmt = getDB()->query("
            SELECT
                s.*,
                q.content AS question_content,
                q.topic,
                u.full_name AS student_name,
                c.class_name,
                (
    SELECT score
    FROM evaluations
    WHERE submission_id = s.id
    ORDER BY evaluated_at DESC, id DESC
    LIMIT 1
) AS score
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN classes c ON c.id = u.class_id
            ORDER BY s.id DESC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function layCuaHocVien(int $userId): array
{
    $stmt = getDB()->prepare("
        SELECT
            s.*,
            q.content AS question_content,
            q.topic,
            c.class_name,
            e.score,
            e.is_published,
            e.published_at
        FROM submissions s
        JOIN questions q
            ON q.id = s.question_id
        JOIN users u
            ON u.id = s.user_id
        LEFT JOIN classes c
            ON c.id = u.class_id
        LEFT JOIN evaluations e
            ON e.id = (
                SELECT e2.id
                FROM evaluations e2
                WHERE e2.submission_id = s.id
                ORDER BY e2.evaluated_at DESC, e2.id DESC
                LIMIT 1
            )
        WHERE s.user_id = ?
        ORDER BY s.id DESC
    ");

    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
    public function demSoLanNopHopLe(int $userId, int $questionId): int
{
    $stmt = getDB()->prepare("
        SELECT COUNT(*)
        FROM submissions
        WHERE user_id = ?
          AND question_id = ?
          AND answer_text NOT LIKE ?
    ");

    $stmt->execute([
        $userId,
        $questionId,
        '%[BÀI THI BỊ HỦY DO HỌC VIÊN RỜI KHỎI MÀN HÌNH THI]%'
    ]);

    return (int)$stmt->fetchColumn();
}

    public function taoMoi(
        int $userId,
        int $questionId,
        string $answer
    ): int {
        $stmt = getDB()->prepare("
            INSERT INTO submissions (user_id, question_id, answer_text)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([$userId, $questionId, $answer]);

        return (int)getDB()->lastInsertId();
    }
    public function layCauHoiTheoId(int $questionId): ?array
{
    $stmt = getDB()->prepare(
        "SELECT * FROM questions WHERE id = ?"
    );

    $stmt->execute([$questionId]);

    $question = $stmt->fetch(PDO::FETCH_ASSOC);

    return $question ?: null;
}
}
