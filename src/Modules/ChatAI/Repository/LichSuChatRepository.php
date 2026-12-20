
<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

/**
 * Truy vấn dữ liệu lịch sử chatbot.
 */
class LichSuChatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layBoMon(int $userId): string
    {
        $stmt = $this->db->prepare("
            SELECT department
            FROM users
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);

        return trim((string)$stmt->fetchColumn());
    }

    public function timBaiNop(
        int $submissionId,
        string $role,
        int $userId,
        array $topics = []
    ): ?array {
        if ($role === 'teacher' && empty($topics)) {
            return null;
        }

        $sql = "
            SELECT
                s.id,
                s.user_id,
                s.answer_text,
                q.topic,
                e.is_published
            FROM submissions s
            INNER JOIN questions q
                ON q.id = s.question_id
            LEFT JOIN evaluations e
                ON e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = s.id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )
            WHERE s.id = ?
              AND (
                  s.answer_text IS NULL
                  OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
              )
        ";

        $params = [$submissionId];

        if ($role === 'student') {
            $sql .= " AND s.user_id = ?";
            $params[] = $userId;
        }

        if ($role === 'teacher') {
            $placeholders = implode(
                ',',
                array_fill(0, count($topics), '?')
            );

            $sql .= " AND q.topic IN ($placeholders)";
            $params = array_merge($params, $topics);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function layLichSu(int $submissionId): array
    {
        $stmt = $this->db->prepare("
            SELECT sender, message
            FROM chat_history
            WHERE submission_id = ?
            ORDER BY id ASC
        ");

        $stmt->execute([$submissionId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
