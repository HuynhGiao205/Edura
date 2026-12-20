
<?php

require_once dirname(__DIR__, 4) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/Helpers/XuLyFile.php';

/**
 * Repository quản lý dữ liệu tài liệu học tập.
 */
class TaiLieuRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Lấy thông tin bộ môn của người dùng.
     */
    public function layBoMonNguoiDung(int $userId): string
    {
        $stmt = $this->db->prepare("
            SELECT department
            FROM users
            WHERE id = ?
        ");

        $stmt->execute([$userId]);

        return trim((string)$stmt->fetchColumn());
    }

    /**
     * Tìm tài liệu theo ID.
     */
    public function timTheoId(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM learning_materials
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Thêm tài liệu mới.
     */
    public function taoMoi(
        string $title,
        string $content,
        string $filePath,
        string $topic
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO learning_materials
                (title, content, file_path, source_type, topic)
            VALUES (?, ?, ?, 'document', ?)
        ");

        $stmt->execute([
            $title,
            $content,
            $filePath,
            $topic
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Cập nhật nội dung và danh sách tệp.
     */
    public function capNhatNoiDungVaTep(
        int $id,
        string $content,
        string $filePath
    ): void {
        $stmt = $this->db->prepare("
            UPDATE learning_materials
            SET content = ?, file_path = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $content,
            $filePath,
            $id
        ]);
    }

    /**
     * Cập nhật tài liệu.
     */
    public function capNhat(
        int $id,
        string $content,
        ?string $filePath,
        string $topic
    ): void {
        $stmt = $this->db->prepare("
            UPDATE learning_materials
            SET content = ?, file_path = ?, topic = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $content,
            $filePath,
            $topic,
            $id
        ]);
    }

    /**
     * Lấy danh sách tài liệu theo quyền bộ môn.
     */
    public function layDanhSach(array $topics, bool $isAdmin): array
    {
        if ($isAdmin || empty($topics)) {
            return $this->db
                ->query("
                    SELECT *
                    FROM learning_materials
                    ORDER BY id DESC
                ")
                ->fetchAll(PDO::FETCH_ASSOC);
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($topics), '?')
        );

        $stmt = $this->db->prepare("
            SELECT *
            FROM learning_materials
            WHERE topic IN ($placeholders)
            ORDER BY id DESC
        ");

        $stmt->execute($topics);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Kiểm tra tệp còn được tài liệu nào sử dụng không.
     */
    public function tepDangDuocSuDung(string $fileName): bool
    {
        $stmt = $this->db->query("
            SELECT file_path
            FROM learning_materials
            WHERE file_path IS NOT NULL
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $storedPaths) {
            foreach (XuLyFile::getStoredFiles($storedPaths) as $path) {
                if (basename($path) === $fileName) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Lấy PDO hiện tại khi cần thao tác đặc biệt.
     */
    public function getConnection(): PDO
    {
        return $this->db;
    }
}
