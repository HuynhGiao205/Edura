
<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

class SuaDiemRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function timKetQua(int $evalId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                e.id,
                e.is_published,
                s.id AS submission_id,
                q.topic
            FROM evaluations e
            INNER JOIN submissions s ON s.id = e.submission_id
            INNER JOIN questions q ON q.id = s.question_id
            WHERE e.id = ?
            LIMIT 1
        ");

        $stmt->execute([$evalId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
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

    public function capNhatDiem(
        int $evalId,
        float $score,
        string $feedback,
        string $competencyLevel
    ): void {
        $stmt = $this->db->prepare("
            UPDATE evaluations
            SET
                score = ?,
                feedback = ?,
                competency_level = ?,
                is_manual_edited = 1
            WHERE id = ?
              AND is_published = 0
        ");

        $stmt->execute([
            $score,
            $feedback,
            $competencyLevel,
            $evalId
        ]);
    }

    public function layKetQuaSauCapNhat(int $evalId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                id,
                submission_id,
                score,
                feedback,
                competency_level,
                is_manual_edited
            FROM evaluations
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$evalId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
