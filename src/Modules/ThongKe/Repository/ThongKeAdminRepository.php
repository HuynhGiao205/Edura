<?php

class ThongKeAdminRepository
{
    private $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function layThongKe(): array
    {
        $sql = "
            SELECT
                (SELECT COUNT(*) FROM users
                 WHERE role = 'teacher') AS total_teachers,

                (SELECT COUNT(*) FROM users
                 WHERE role = 'student') AS total_students,

                (SELECT COUNT(*) FROM users
                 WHERE status = 'locked') AS locked_accounts,

                (SELECT COUNT(*) FROM courses) AS total_courses,

                (SELECT COUNT(*) FROM submissions
                 WHERE COALESCE(answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%')
                    AS total_submissions,

                (SELECT COUNT(*)
                 FROM evaluations e
                 INNER JOIN submissions s ON s.id = e.submission_id
                 WHERE COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%')
                    AS total_evaluations,

                (SELECT COUNT(*)
                 FROM evaluations e
                 INNER JOIN submissions s ON s.id = e.submission_id
                 WHERE e.is_published = 1
                 AND COALESCE(s.answer_text, '') NOT LIKE '%BÀI THI BỊ HỦY%')
                    AS published_evaluations
        ";

        return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
