<?php
class CauHoiRepository {
    // 1. Chỉ lấy những câu hỏi chưa bị ẩn
    public function layTatCa(): array {
        $stmt = getDB()->query("
            SELECT q.*, u.full_name AS author_name
            FROM questions q 
            LEFT JOIN users u ON u.id = q.created_by
            WHERE q.status = 'active'
            ORDER BY q.id DESC
        ");
        return $stmt->fetchAll();
    }

    // 2. Lấy 1 câu hỏi theo ID (Dùng cho trang Sửa)
    public function timTheoId(int $id): ?array {
        $stmt = getDB()->prepare("SELECT * FROM questions WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    // 3. Hàm tạo mới (Cập nhật đầy đủ các trường bao gồm duration)
    public function taoMoi(array $data): int {
        $stmt = getDB()->prepare("
            INSERT INTO questions 
            (content, type, options, correct_answer, rubric, difficulty, topic, deadline, duration, attachment, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
            $data['duration'] ?? null, // Thêm duration
            $data['attachment'] ?? null,
            $data['created_by']
        ]);
        return (int) getDB()->lastInsertId();
    }

    // 4. Hàm cập nhật câu hỏi (Dùng cho trang Sửa)
    public function capNhat(int $id, array $data): void {
        $stmt = getDB()->prepare("
            UPDATE questions 
            SET content = ?, type = ?, topic = ?, difficulty = ?, rubric = ?, deadline = ?, duration = ?, attachment = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $data['content'], 
            $data['type'], 
            $data['topic'],
            $data['difficulty'], 
            $data['rubric'], 
            $data['deadline'],
            $data['duration'] ?? null, // Thêm duration
            $data['attachment'], 
            $id
        ]);
    }

    // 5. Hàm ẩn câu hỏi (Xóa mềm - Không làm mất điểm của học viên)
    public function anCauHoi(int $id): void {
        $stmt = getDB()->prepare("UPDATE questions SET status = 'hidden' WHERE id = ?");
        $stmt->execute([$id]);
    }
}