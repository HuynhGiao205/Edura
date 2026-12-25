<?php

require_once dirname(__DIR__, 4) . '/config/database.php';

/**
 * Truy vấn dữ liệu phục vụ công bố kết quả.
 */
class CongBoKetQuaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function getConnection(): PDO
    {
        return $this->db;
    }

    /**
     * Tìm bài kiểm tra.
     */
    public function timBaiKiemTra(int $questionId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, topic
            FROM questions
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$questionId]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Lấy bộ môn của người dùng.
     */
    public function layBoMonNguoiDung(int $userId): string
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

    /**
     * Khóa bài kiểm tra trong transaction.
     */
    public function khoaBaiKiemTra(int $questionId): void
    {
        $stmt = $this->db->prepare("
            SELECT id
            FROM questions
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->execute([$questionId]);
    }

    /**
     * Lấy và khóa bài nộp cùng kết quả đánh giá mới nhất.
     */
    public function layBaiNopHopLe(int $questionId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                s.id AS submission_id,
                e.id AS evaluation_id,
                e.score,
                e.is_published
            FROM submissions s
            LEFT JOIN evaluations e
                ON e.id = (
                    SELECT e2.id
                    FROM evaluations e2
                    WHERE e2.submission_id = s.id
                    ORDER BY e2.evaluated_at DESC, e2.id DESC
                    LIMIT 1
                )
            WHERE s.question_id = ?
              AND (
                  s.answer_text IS NULL
                  OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
              )
            ORDER BY s.id
            FOR UPDATE
        ");

        $stmt->execute([$questionId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Chỉ công bố kết quả đánh giá mới nhất chưa được công bố.
     */
    public function congBoKetQua(int $questionId): int
    {
        $stmt = $this->db->prepare("
            UPDATE evaluations e
            INNER JOIN submissions s
                ON s.id = e.submission_id
            LEFT JOIN evaluations newer
                ON newer.submission_id = e.submission_id
                AND (
                    newer.evaluated_at > e.evaluated_at
                    OR (
                        newer.evaluated_at = e.evaluated_at
                        AND newer.id > e.id
                    )
                    OR (
                        newer.evaluated_at IS NOT NULL
                        AND e.evaluated_at IS NULL
                    )
                )
            SET
                e.is_published = 1,
                e.published_at = NOW()
            WHERE s.question_id = ?
              AND (
                  s.answer_text IS NULL
                  OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
              )
              AND newer.id IS NULL
              AND e.score IS NOT NULL
              AND e.is_published = 0
        ");

        $stmt->execute([$questionId]);

        return $stmt->rowCount();
    }
    /**
 * Lấy và khóa tất cả bài kiểm tra thuộc một chủ đề.
 */
public function khoaBaiKiemTraTheoChuDe(string $topic): array
{
    $stmt = $this->db->prepare("
        SELECT id
        FROM questions
        WHERE topic = ?
        ORDER BY id
        FOR UPDATE
    ");

    $stmt->execute([$topic]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Lấy bài nộp hợp lệ và kết quả đánh giá mới nhất của cả chủ đề.
 */
public function layBaiNopHopLeTheoChuDe(string $topic): array
{
    $stmt = $this->db->prepare("
        SELECT
            s.id AS submission_id,
            e.id AS evaluation_id,
            e.score,
            e.is_published
        FROM submissions s
        INNER JOIN questions q
            ON q.id = s.question_id
        LEFT JOIN evaluations e
            ON e.id = (
                SELECT e2.id
                FROM evaluations e2
                WHERE e2.submission_id = s.id
                ORDER BY e2.evaluated_at DESC, e2.id DESC
                LIMIT 1
            )
        WHERE q.topic = ?
          AND (
              s.answer_text IS NULL
              OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
          )
        ORDER BY s.id
        FOR UPDATE
    ");

    $stmt->execute([$topic]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Công bố tất cả kết quả mới nhất chưa công bố trong chủ đề.
 */
public function congBoKetQuaTheoChuDe(string $topic): int
{
    $stmt = $this->db->prepare("
        UPDATE evaluations e
        INNER JOIN submissions s
            ON s.id = e.submission_id
        INNER JOIN questions q
            ON q.id = s.question_id
        LEFT JOIN evaluations newer
            ON newer.submission_id = e.submission_id
            AND (
                newer.evaluated_at > e.evaluated_at
                OR (
                    newer.evaluated_at = e.evaluated_at
                    AND newer.id > e.id
                )
                OR (
                    newer.evaluated_at IS NOT NULL
                    AND e.evaluated_at IS NULL
                )
            )
        SET
            e.is_published = 1,
            e.published_at = NOW()
        WHERE q.topic = ?
          AND (
              s.answer_text IS NULL
              OR s.answer_text NOT LIKE '%BÀI THI BỊ HỦY%'
          )
          AND newer.id IS NULL
          AND e.score IS NOT NULL
          AND e.is_published = 0
    ");

    $stmt->execute([$topic]);

    return $stmt->rowCount();
}
}