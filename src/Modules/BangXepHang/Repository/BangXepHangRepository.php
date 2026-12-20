<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

/**
 * Truy vấn dữ liệu bảng xếp hạng sinh viên.
 */
class BangXepHangRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Lấy danh sách sinh viên có kết quả đã công bố.
     */
    public function layTopHocVien(int $limit = 10): array
    {
        $limit = max(1, min($limit, 100));

        $stmt = $this->db->prepare("
            SELECT
                u.full_name,
                u.lop,
                AVG(e.score) AS avg_score,
                COUNT(e.id) AS total_exams
            FROM users u

            JOIN submissions s
                ON s.user_id = u.id

            JOIN evaluations e
                ON e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = s.id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )

            WHERE u.role = 'student'
              AND e.score IS NOT NULL
              AND e.is_published = 1
              AND (
                  s.answer_text IS NULL
                  OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
              )

            GROUP BY u.id, u.full_name, u.lop
            ORDER BY avg_score DESC, total_exams DESC, u.id ASC
            LIMIT ?
        ");

        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}