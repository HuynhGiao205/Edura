
<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

class KetQuaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layChiTiet(int $submissionId): array|false
    {
        $stmt = $this->db->prepare("
            SELECT
                s.*,
                q.content AS question_content,
                q.topic,
                e.id AS eval_id,
                e.score,
                e.feedback,
                e.competency_level,
                e.evaluated_at,
                e.ai_model,
                e.is_published,
                e.published_at
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            LEFT JOIN evaluations e ON e.id = (
                SELECT e2.id
                FROM evaluations e2
                WHERE e2.submission_id = s.id
                ORDER BY e2.evaluated_at DESC, e2.id DESC
                LIMIT 1
            )
            WHERE s.id = ?
            LIMIT 1
        ");

        $stmt->execute([$submissionId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
