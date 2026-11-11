<?php
class BaiNopRepository {
    public function layTatCa(): array {
        $stmt = getDB()->query("
            SELECT s.*, q.content AS question_content, q.topic, u.full_name AS student_name, 
                   (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN users u ON u.id = s.user_id
            ORDER BY s.id DESC
        ");
        return $stmt->fetchAll();
    }

    public function layCuaHocVien(int $userId): array {
        $stmt = getDB()->prepare("
            SELECT s.*, q.content AS question_content, q.topic, 
                   (SELECT score FROM evaluations WHERE submission_id = s.id ORDER BY id DESC LIMIT 1) AS score
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            WHERE s.user_id = ?
            ORDER BY s.id DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function taoMoi(int $userId, int $questionId, string $answer): int {
        $stmt = getDB()->prepare("
            INSERT INTO submissions (user_id, question_id, answer_text) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$userId, $questionId, $answer]);
        return (int) getDB()->lastInsertId();
    }
}