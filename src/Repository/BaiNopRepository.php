<?php
class BaiNopRepository {
    // Lấy tất cả bài nộp (Dành cho Giáo viên)
    public function layTatCa(): array {
        $stmt = getDB()->query("
            SELECT s.*, q.content AS question_content, q.topic, u.full_name AS student_name, 
                   c.class_name,
                   (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN classes c ON c.id = u.class_id
            ORDER BY s.id DESC
        ");
        return $stmt->fetchAll();
    }

    // Lấy lịch sử làm bài của 1 Học viên (Dành cho Học viên)
    public function layCuaHocVien(int $userId): array {
        $stmt = getDB()->prepare("
            SELECT s.*, q.content AS question_content, q.topic, 
                   c.class_name, -- Lấy thêm tên lớp
                   (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN classes c ON c.id = u.class_id
            WHERE s.user_id = ?
            ORDER BY s.id DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    // Tạo bài nộp mới
    public function taoMoi(int $userId, int $questionId, string $answer): int {
        $stmt = getDB()->prepare("
            INSERT INTO submissions (user_id, question_id, answer_text) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$userId, $questionId, $answer]);
        return (int) getDB()->lastInsertId();
    }
}