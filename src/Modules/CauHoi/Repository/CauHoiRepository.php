<?php

class CauHoiRepository
{
    public function layDanhSachChuDe(): array
{
    $stmt = getDB()->query("
        SELECT DISTINCT topic
        FROM questions
        WHERE topic IS NOT NULL AND topic != ''

        UNION

        SELECT DISTINCT topic
        FROM learning_materials
        WHERE topic IS NOT NULL AND topic != ''
    ");

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
    public function layTatCa(): array
    {
        $stmt = getDB()->query("
            SELECT q.*, u.full_name AS author_name
            FROM questions q
            LEFT JOIN users u ON u.id = q.created_by
            WHERE q.status = 'active'
            ORDER BY q.id DESC
        ");

        return $stmt->fetchAll();
    }

    public function layChuyenMonNguoiDung(int $userId): string
    {
        $stmt = getDB()->prepare(
            "SELECT department FROM users WHERE id = ?"
        );
        $stmt->execute([$userId]);

        return trim((string)$stmt->fetchColumn());
    }

    public function layTheoChuDe(array $topics): array
    {
        if (empty($topics)) {
            return [];
        }

        $inQuery = implode(',', array_fill(0, count($topics), '?'));

        $stmt = getDB()->prepare("
            SELECT q.*, u.full_name AS author_name
            FROM questions q
            LEFT JOIN users u ON u.id = q.created_by
            WHERE q.status = 'active'
              AND q.topic IN ($inQuery)
            ORDER BY q.id DESC
        ");

        $stmt->execute($topics);

        return $stmt->fetchAll();
    }

    public function timTheoId(int $id): ?array
    {
        $stmt = getDB()->prepare(
            "SELECT * FROM questions WHERE id = ?"
        );
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    public function taoMoi(array $data): int
{
    $stmt = getDB()->prepare("
        INSERT INTO questions (
            content, attachment, type, options, correct_answer,
            rubric, difficulty, topic, created_by, deadline,
            duration, max_attempts, status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");

    $options = $data['options'] ?? null;

    if (is_array($options)) {
        $options = json_encode($options, JSON_UNESCAPED_UNICODE);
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
        $data['duration'] ?? null,
        max(1, min(100, (int)($data['max_attempts'] ?? 1)))
    ]);

    return (int)getDB()->lastInsertId();
}

    public function capNhat(int $id, array $data): void
{
    $stmt = getDB()->prepare("
        UPDATE questions
        SET content = ?,
            type = ?,
            topic = ?,
            difficulty = ?,
            rubric = ?,
            deadline = ?,
            duration = ?,
            max_attempts = ?,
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
        max(1, min(100, (int)($data['max_attempts'] ?? 1))),
        $data['attachment'] ?? null,
        $id
    ]);
}

    public function anCauHoi(int $id): void
    {
        $stmt = getDB()->prepare("
            UPDATE questions
            SET status = 'hidden'
            WHERE id = ?
        ");

        $stmt->execute([$id]);
    }
    public function layChuDeCauHoi(): array
{
    $stmt = getDB()->query("
        SELECT DISTINCT topic
        FROM questions
        WHERE topic IS NOT NULL AND topic != ''
    ");

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
}
