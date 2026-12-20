
<?php

/**
 * Kiểm tra quyền quản lý tài liệu.
 */
class TaiLieuPermissionService
{
    public function layDanhSachBoMon(string $department): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        ));
    }

    public function coQuyenQuanLyChuDe(
        array $user,
        array $topics,
        string $topic
    ): bool {
        return ($user['role'] ?? '') === 'admin'
            || empty($topics)
            || in_array($topic, $topics, true);
    }

    public function coQuyenQuanLyTaiLieu(
        array $user,
        array $topics,
        array $material
    ): bool {
        return $this->coQuyenQuanLyChuDe(
            $user,
            $topics,
            (string)($material['topic'] ?? '')
        );
    }
}
