<?php

require_once dirname(__DIR__, 3) . '/config/database.php';

class TruyXuatTaiLieu
{
    public function layTieuChiDanhGia($questionId): array
    {
        try {
            $db = getDB();

            $stmt = $db->prepare("
                SELECT
                    ac.id AS criteria_id,
                    ac.criteria_code,
                    ac.criteria_name,
                    ac.description,
                    ac.max_score,
                    qc.weight,
                    co.outcome_code,
                    co.outcome_name
                FROM question_criteria qc
                INNER JOIN assessment_criteria ac
                    ON qc.criteria_id = ac.id
                INNER JOIN course_outcomes co
                    ON ac.outcome_id = co.id
                WHERE qc.question_id = ?
                ORDER BY ac.id
            ");

            $stmt->execute([(int)$questionId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            throw new RuntimeException(
                'Không thể lấy tiêu chí đánh giá: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
}