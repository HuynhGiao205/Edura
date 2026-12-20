<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

class DanhGiaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layBaiNop(int $submissionId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                s.id AS submission_id,
                q.id AS question_id,
                s.answer_text,
                q.content AS question_content,
                q.topic,
                q.rubric
            FROM submissions s
            INNER JOIN questions q ON q.id = s.question_id
            WHERE s.id = ?
            LIMIT 1
        ");

        $stmt->execute([$submissionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    public function layDanhGiaGanNhat(int $submissionId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM evaluations
            WHERE submission_id = ?
            ORDER BY evaluated_at DESC, id DESC
            LIMIT 1
        ");

        $stmt->execute([$submissionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    public function luuKetQua(
        int $submissionId,
        ?array $existing,
        float $score,
        string $feedback,
        string $competencyLevel,
        string $rawResponse,
        array $criteriaResults
    ): int {
        try {
            $this->db->beginTransaction();

            if ($existing !== null) {
                // Khóa bản ghi và kiểm tra lại trạng thái chỉnh sửa thủ công.
                $lock = $this->db->prepare("
                    SELECT is_manual_edited
                    FROM evaluations
                    WHERE id = ?
                    FOR UPDATE
                ");

                $lock->execute([(int)$existing['id']]);
                $current = $lock->fetch(PDO::FETCH_ASSOC);

                if (!$current || (int)$current['is_manual_edited'] === 1) {
                    throw new RuntimeException(
                        'Kết quả đã được giảng viên chỉnh sửa, không ghi đè.'
                    );
                }

                $save = $this->db->prepare("
                    UPDATE evaluations
                    SET score = ?,
                        feedback = ?,
                        competency_level = ?,
                        raw_ai_response = ?,
                        evaluated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                      AND is_manual_edited = 0
                ");

                $save->execute([
                    $score,
                    $feedback,
                    $competencyLevel,
                    $rawResponse,
                    (int)$existing['id']
                ]);

                $evaluationId = (int)$existing['id'];
            } else {
                $save = $this->db->prepare("
                    INSERT INTO evaluations (
                        submission_id,
                        score,
                        feedback,
                        competency_level,
                        raw_ai_response,
                        is_manual_edited
                    ) VALUES (?, ?, ?, ?, ?, 0)
                ");

                $save->execute([
                    $submissionId,
                    $score,
                    $feedback,
                    $competencyLevel,
                    $rawResponse
                ]);

                $evaluationId = (int)$this->db->lastInsertId();
            }

            $deleteDetails = $this->db->prepare("
                DELETE FROM evaluation_details
                WHERE evaluation_id = ?
            ");
            $deleteDetails->execute([$evaluationId]);

            $insertDetail = $this->db->prepare("
                INSERT INTO evaluation_details (
                    evaluation_id,
                    criteria_id,
                    score,
                    feedback,
                    evidence
                ) VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($criteriaResults as $criteriaId => $detail) {
                $insertDetail->execute([
                    $evaluationId,
                    (int)$criteriaId,
                    $detail['score'],
                    $detail['feedback'],
                    $detail['evidence']
                ]);
            }

            $this->db->commit();

            return $evaluationId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw new RuntimeException(
                'Không thể lưu kết quả đánh giá: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
}