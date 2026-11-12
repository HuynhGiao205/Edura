<?php
class CauHoiRepository {
<<<<<<< HEAD
    // Chỉ lấy những câu hỏi chưa bị ẩn
=======
>>>>>>> origin/main
    public function layTatCa(): array {
        $stmt = getDB()->query("
            SELECT q.*, u.full_name AS author_name
            FROM questions q 
            LEFT JOIN users u ON u.id = q.created_by
<<<<<<< HEAD
            WHERE q.status = 'active'
=======
>>>>>>> origin/main
            ORDER BY q.id DESC
        ");
        return $stmt->fetchAll();
    }

<<<<<<< HEAD
    // Lấy 1 câu hỏi theo ID (Dùng cho trang Sửa)
    public function timTheoId(int $id): ?array {
        $stmt = getDB()->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // Hàm tạo mới (Giữ nguyên như cũ)
    public function taoMoi(array $data): int {
        $stmt = getDB()->prepare("
            INSERT INTO questions 
            (content, type, options, correct_answer, rubric, difficulty, topic, deadline, attachment, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['content'], $data['type'],
            $data['options'] ? json_encode($data['options'], JSON_UNESCAPED_UNICODE) : null,
            $data['correct_answer'] ?? null, $data['rubric'] ?? null,
            $data['difficulty'] ?? 1, $data['topic'] ?? null,
            $data['deadline'] ?? null, $data['attachment'] ?? null,
=======
    public function taoMoi(array $data): int {
        $stmt = getDB()->prepare("
            INSERT INTO questions 
            (content, type, options, correct_answer, rubric, difficulty, topic, deadline, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['content'],
            $data['type'],
            $data['options'] ? json_encode($data['options'], JSON_UNESCAPED_UNICODE) : null,
            $data['correct_answer'] ?? null,
            $data['rubric'] ?? null,
            $data['difficulty'] ?? 1,
            $data['topic'] ?? null,
            $data['deadline'] ?? null, // Thêm deadline
>>>>>>> origin/main
            $data['created_by']
        ]);
        return (int) getDB()->lastInsertId();
    }
<<<<<<< HEAD

    // Hàm cập nhật câu hỏi
    public function capNhat(int $id, array $data): void {
        $stmt = getDB()->prepare("
            UPDATE questions 
            SET content = ?, type = ?, topic = ?, difficulty = ?, rubric = ?, deadline = ?, attachment = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $data['content'], $data['type'], $data['topic'],
            $data['difficulty'], $data['rubric'], $data['deadline'],
            $data['attachment'], $id
        ]);
    }

    // Hàm ẩn câu hỏi (Xóa mềm)
    public function anCauHoi(int $id): void {
        $stmt = getDB()->prepare("UPDATE questions SET status = 'hidden' WHERE id = ?");
        $stmt->execute([$id]);
    }
=======
>>>>>>> origin/main
}