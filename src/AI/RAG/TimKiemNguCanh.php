<?php

require_once dirname(__DIR__, 3) . '/config/database.php';

class TimKiemNguCanh
{
    public function timTaiLieuThamKhao($topic): string
    {
        if (empty($topic)) {
            return "Không có chủ đề cụ thể.";
        }

        try {
            $db = getDB();

            $stmt = $db->prepare("
                SELECT title, content
                FROM learning_materials
                WHERE topic = ?
                  AND source_type = 'document'
                LIMIT 2
            ");

            $stmt->execute([$topic]);
            $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($materials)) {
                return "Không tìm thấy tài liệu tham khảo nào cho chủ đề: " . $topic;
            }

            $text = "--- TÀI LIỆU THAM KHẢO CHO CHỦ ĐỀ: $topic ---\n";

            foreach ($materials as $m) {
                $text .= "Tên tài liệu: " . $m['title'] . "\n";
                $text .= mb_substr($m['content'], 0, 1500) . "\n\n";
            }

            return $text;
        } catch (Exception $e) {
            return "Lỗi khi truy xuất tài liệu: " . $e->getMessage();
        }
    }
}