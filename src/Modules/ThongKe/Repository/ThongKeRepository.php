
<?php

class ThongKeRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layTatCaHocPhan(): array
    {
        return $this->db->query("
            SELECT id, course_code, course_name
            FROM courses
            ORDER BY course_name
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function layBoMon(int $userId): string
    {
        $stmt = $this->db->prepare("
            SELECT department
            FROM users
            WHERE id = ?
        ");

        $stmt->execute([$userId]);

        return trim((string)$stmt->fetchColumn());
    }

    public function layHocPhanTheoChuDe(array $topics): array
    {
        if (!$topics) {
            return [];
        }

        $in = implode(',', array_fill(0, count($topics), '?'));

        $stmt = $this->db->prepare("
            SELECT DISTINCT c.id, c.course_code, c.course_name
            FROM courses c
            WHERE c.course_name IN ($in)
               OR EXISTS (
                    SELECT 1
                    FROM questions q
                    WHERE q.course_id = c.id
                      AND q.topic IN ($in)
               )
            ORDER BY c.course_name
        ");

        $stmt->execute(array_merge($topics, $topics));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function layThongKe(
        string $scopeSql,
        array $queryParams,
        string $criteriaSql,
        array $criteriaParams
    ): array {
        $valid = "
            COALESCE(s.answer_text, '')
            NOT LIKE '%BÀI THI BỊ HỦY%'
        ";

        // Chỉ lấy lần đánh giá mới nhất của mỗi bài nộp.
        $latestEvaluation = "
            e.id = (
                SELECT e2.id
                FROM evaluations e2
                WHERE e2.submission_id = s.id
                ORDER BY e2.evaluated_at DESC, e2.id DESC
                LIMIT 1
            )
        ";

        // Tổng quan kết quả.
        $tongQuan = $this->query("
            SELECT
                COUNT(s.id) AS total_count,

                SUM(
                    CASE
                        WHEN e.score IS NOT NULL THEN 1
                        ELSE 0
                    END
                ) AS graded_count,

                SUM(
                    CASE
                        WHEN e.id IS NULL OR e.score IS NULL THEN 1
                        ELSE 0
                    END
                ) AS pending_count,

                SUM(
                    CASE
                        WHEN e.is_published = 1
                         AND e.score IS NOT NULL THEN 1
                        ELSE 0
                    END
                ) AS published_count,

                AVG(
                    CASE
                        WHEN e.is_published = 1
                         AND e.score IS NOT NULL THEN e.score
                        ELSE NULL
                    END
                ) AS average_score

            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            LEFT JOIN evaluations e ON $latestEvaluation

            WHERE 1=1
              AND $valid
              $scopeSql
        ", $queryParams)[0] ?? [];

        // Thống kê xếp loại đã công bố.
        $official = $this->query("
            SELECT
                e.competency_level,
                COUNT(*) AS total

            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN evaluations e ON $latestEvaluation

            WHERE 1=1
              AND e.is_published = 1
              AND e.score IS NOT NULL
              AND $valid
              $scopeSql

            GROUP BY e.competency_level
            ORDER BY total DESC
        ", $queryParams);

        // Thống kê phân tích năng lực.
        $analysis = $this->query("
            SELECT
                e.competency_level,
                COUNT(*) AS total

            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN evaluations e ON $latestEvaluation

            WHERE 1=1
              AND e.score IS NOT NULL
              AND $valid
              $scopeSql

            GROUP BY e.competency_level
            ORDER BY total DESC
        ", $queryParams);

        // Thống kê theo tiêu chí đánh giá.
        $criteria = $this->query("
            SELECT
                ac.id AS criteria_id,
                ac.criteria_code,
                ac.criteria_name,
                ac.max_score,

                COUNT(DISTINCT CASE
                    WHEN q.id IS NOT NULL THEN e.id
                END) AS evaluation_count,

                ROUND(
                    AVG(
                        CASE
                            WHEN q.id IS NOT NULL THEN ed.score
                            ELSE NULL
                        END
                    ),
                    2
                ) AS average_score

            FROM assessment_criteria ac
            JOIN course_outcomes co ON co.id = ac.outcome_id
            JOIN courses c ON c.id = co.course_id

            LEFT JOIN evaluation_details ed
                ON ed.criteria_id = ac.id

            LEFT JOIN evaluations e
                ON e.id = ed.evaluation_id
                AND e.score IS NOT NULL
                AND e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = e.submission_id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )

            LEFT JOIN submissions s
                ON s.id = e.submission_id
                AND $valid

            LEFT JOIN questions q
                ON q.id = s.question_id
                AND q.course_id = co.course_id

            WHERE 1=1
              $criteriaSql

            GROUP BY
                ac.id,
                ac.criteria_code,
                ac.criteria_name,
                ac.max_score

            ORDER BY
                c.course_name,
                co.outcome_code,
                ac.criteria_code
        ", $criteriaParams);

        // Thống kê theo chuẩn đầu ra.
        $outcomes = $this->query("
            SELECT
                co.id AS outcome_id,
                co.outcome_code,
                co.outcome_name,

                COUNT(DISTINCT CASE
                    WHEN q.id IS NOT NULL THEN e.id
                END) AS evaluation_count,

                COUNT(DISTINCT ac.id) AS criteria_count,

                ROUND(
                    AVG(
                        CASE
                            WHEN q.id IS NOT NULL
                            THEN (ed.score / NULLIF(ac.max_score, 0)) * 10
                            ELSE NULL
                        END
                    ),
                    2
                ) AS average_score

            FROM course_outcomes co
            JOIN courses c ON c.id = co.course_id

            LEFT JOIN assessment_criteria ac
                ON ac.outcome_id = co.id

            LEFT JOIN evaluation_details ed
                ON ed.criteria_id = ac.id

            LEFT JOIN evaluations e
                ON e.id = ed.evaluation_id
                AND e.score IS NOT NULL
                AND e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = e.submission_id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )

            LEFT JOIN submissions s
                ON s.id = e.submission_id
                AND $valid

            LEFT JOIN questions q
                ON q.id = s.question_id
                AND q.course_id = co.course_id

            WHERE 1=1
              $criteriaSql

            GROUP BY
                co.id,
                co.outcome_code,
                co.outcome_name

            ORDER BY
                c.course_name,
                co.outcome_code
        ", $criteriaParams);

        return compact(
            'tongQuan',
            'official',
            'analysis',
            'criteria',
            'outcomes'
        );
    }

    private function query(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
