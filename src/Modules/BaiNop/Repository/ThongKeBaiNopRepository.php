<?php

/**
 * Truy vấn thống kê bài nộp theo chủ đề.
 */
class ThongKeBaiNopRepository
{
    /**
     * Lấy thống kê bài nộp theo chủ đề.
     */
    public function layThongKeTheoChuDe(array $topics): array
    {
        if (empty($topics)) {
            return [];
        }

        $inQuery = implode(',', array_fill(0, count($topics), '?'));

        $sql = "
            SELECT
                q.id AS question_id,
                q.content AS question_content,
                q.topic,

                SUM(
                    CASE
                        WHEN s.id IS NOT NULL
                        AND (
                            s.answer_text IS NULL
                            OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
                        )
                        THEN 1 ELSE 0
                    END
                ) AS total_valid,

                SUM(
                    CASE
                        WHEN e.score IS NOT NULL
                        AND (
                            s.answer_text IS NULL
                            OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
                        )
                        THEN 1 ELSE 0
                    END
                ) AS total_graded,

                SUM(
                    CASE
                        WHEN e.score IS NOT NULL
                        AND e.is_published = 0
                        AND (
                            s.answer_text IS NULL
                            OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
                        )
                        THEN 1 ELSE 0
                    END
                ) AS total_unpublished

            FROM questions q

            LEFT JOIN submissions s
                ON s.question_id = q.id

            LEFT JOIN evaluations e
                ON e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = s.id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )

            WHERE q.topic IN ($inQuery)

            GROUP BY q.id, q.content, q.topic
            ORDER BY q.id DESC
        ";

        $stmt = getDB()->prepare($sql);
        $stmt->execute($topics);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy danh sách bài nộp cùng kết quả đánh giá mới nhất.
     */
    public function layDanhSachTheoChuDe(array $topics): array
    {
        if (empty($topics)) {
            return [];
        }

        $inQuery = implode(',', array_fill(0, count($topics), '?'));

        $sql = "
            SELECT
                s.*,
                q.content AS question_content,
                q.topic,
                u.full_name AS student_name,
                e.score,
                e.is_manual_edited,
                e.id AS eval_id,
                e.competency_level,
                e.feedback,
                e.is_published

            FROM submissions s

            JOIN questions q
                ON q.id = s.question_id

            JOIN users u
                ON u.id = s.user_id

            LEFT JOIN evaluations e
                ON e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = s.id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )

            WHERE q.topic IN ($inQuery)

            ORDER BY s.id DESC
        ";

        $stmt = getDB()->prepare($sql);
        $stmt->execute($topics);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}