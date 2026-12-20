
<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

/**
 * Truy vấn dữ liệu phục vụ chatbot hỏi đáp AI.
 */
class HoiDapAIRepository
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
                s.answer_text,
                q.content AS question_content,
                q.topic,
                q.course_id,
                c.course_code,
                c.course_name,
                e.feedback,
                e.score,
                e.competency_level,
                e.is_published
            FROM submissions s
            INNER JOIN questions q
                ON q.id = s.question_id
            LEFT JOIN courses c
                ON c.id = q.course_id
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

    /**
     * Chỉ lấy giảng viên được phân công cho lớp
     * mà sinh viên đang tham gia và khớp học phần.
     */
    public function layGiangVienTheoSinhVienVaMonHoc(
        int $studentId,
        string $courseCode,
        string $topic
    ): string {
        $courseCode = trim($courseCode);
        $topic = trim($topic);

        if ($studentId <= 0) {
            return '';
        }

        $sql = "
            SELECT DISTINCT
                cl.class_name,
                cl.course_code,
                cl.topic,
                u.full_name
            FROM student_classes sc
            INNER JOIN classes cl
                ON cl.id = sc.class_id
            INNER JOIN users u
                ON u.id = cl.teacher_id
            WHERE sc.student_id = ?
              AND u.role = 'teacher'
              AND u.status = 'active'
        ";

        $params = [$studentId];

        // Ưu tiên mã học phần chính xác.
        if ($courseCode !== '') {
            $sql .= " AND cl.course_code = ?";
            $params[] = $courseCode;
        } elseif ($topic !== '') {
            // Chỉ dùng chủ đề khi câu hỏi không có mã học phần.
            $sql .= " AND cl.topic = ?";
            $params[] = $topic;
        } else {
            return '';
        }

        $sql .= " ORDER BY cl.class_name, u.full_name";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return '';
        }

        $result = [];

        foreach ($rows as $row) {
            $result[] = sprintf(
                'Lớp: %s | Học phần: %s | Giảng viên phụ trách: %s',
                $row['class_name'],
                $row['topic'],
                $row['full_name']
            );
        }

        return implode("\n", $result);
    }

    public function luuTinNhan(
        int $submissionId,
        string $sender,
        string $message
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO chat_history (submission_id, sender, message)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $submissionId,
            $sender,
            $message
        ]);
    }

    public function layTaiLieu(string $topic): string
    {
        $stmt = $this->db->prepare("
            SELECT title, content
            FROM learning_materials
            WHERE topic = ?
              AND source_type = 'document'
            LIMIT 1
        ");

        $stmt->execute([$topic]);

        $material = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$material) {
            return '';
        }

        return "TÀI LIỆU THAM KHẢO:\n"
            . mb_substr($material['content'], 0, 2000);
    }

    public function layLichSuChat(int $submissionId): string
    {
        $stmt = $this->db->prepare("
            SELECT sender, message
            FROM chat_history
            WHERE submission_id = ?
            ORDER BY id DESC
            LIMIT 5
        ");

        $stmt->execute([$submissionId]);

        $historyRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $historyText = '';

        foreach (array_reverse($historyRows) as $row) {
            $role = $row['sender'] === 'user'
                ? 'Sinh viên'
                : 'Trợ lý';

            $historyText .= "{$role}: {$row['message']}\n";
        }

        return $historyText;
    }
}
