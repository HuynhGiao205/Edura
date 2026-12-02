
<?php
class CauHoiRepository {

    // 1. Lấy tất cả câu hỏi chưa bị ẩn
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

    // 2. Lấy câu hỏi theo ID
    public function timTheoId(int $id): ?array {
        $stmt = getDB()->prepare("
            SELECT * FROM questions WHERE id = ?
        ");

        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    // 3. Tạo câu hỏi mới
    public function taoMoi(array $data): int {
        $stmt = getDB()->prepare("
            INSERT INTO questions (
                content,
                attachment,
                type,
                options,
                correct_answer,
                rubric,
                difficulty,
                topic,
                created_by,
                deadline,
                duration,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");

        $options = $data['options'] ?? null;

        if (is_array($options)) {
            $options = json_encode(
                $options,
                JSON_UNESCAPED_UNICODE
            );
        }

        $stmt->execute([
            $data['content'],
            $data['attachment'] ?? null,
            $data['type'] ?? 'essay',
            $options,
            $data['correct_answer'] ?? null,
            $data['rubric'] ?? null,
            $data['difficulty'] ?? 1,
            $data['topic'] ?? null,
            $data['created_by'] ?? null,
            $data['deadline'] ?? null,
            $data['duration'] ?? null
        ]);

        return (int) getDB()->lastInsertId();
    }

    // 4. Cập nhật câu hỏi
    public function capNhat(int $id, array $data): void {
        $stmt = getDB()->prepare("
            UPDATE questions
            SET content = ?,
                type = ?,
                topic = ?,
                difficulty = ?,
                rubric = ?,
                deadline = ?,
                duration = ?,
                attachment = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $data['content'],
            $data['type'],
            $data['topic'],
            $data['difficulty'],
            $data['rubric'],
            $data['deadline'],
            $data['duration'] ?? null,
            $data['attachment'] ?? null,
            $id
        ]);
    }

    // 5. Ẩn câu hỏi (xóa mềm)
    public function anCauHoi(int $id): void {
        $stmt = getDB()->prepare("
            UPDATE questions
            SET status = 'hidden'
            WHERE id = ?
        ");

        $stmt->execute([$id]);
    }
}
