<?php
class CauHoiRepository {
    public function layTatCa(): array {
        $stmt = getDB()->query("
            SELECT q.*, u.full_name AS author_name
            FROM questions q 
            LEFT JOIN users u ON u.id = q.created_by
            ORDER BY q.id DESC
        ");
        return $stmt->fetchAll();
    }

    public function taoMoi(array $data): int {
        $stmt = getDB()->prepare("
            INSERT INTO questions 
            (content, type, options, correct_answer, rubric, difficulty, topic, deadline, attachment, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['content'],
            $data['type'],
            $data['options'] ? json_encode($data['options'], JSON_UNESCAPED_UNICODE) : null,
            $data['correct_answer'] ?? null,
            $data['rubric'] ?? null,
            $data['difficulty'] ?? 1,
            $data['topic'] ?? null,
            $data['deadline'] ?? null,
            $data['attachment'] ?? null, // Thêm tệp đính kèm
            $data['created_by']
        ]);
        return (int) getDB()->lastInsertId();
    }
}