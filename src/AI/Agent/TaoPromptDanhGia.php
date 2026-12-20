<?php

class TaoPromptDanhGia
{
    public function taoSystemPrompt(): string
    {
        return
            "Bạn là trợ lý giáo vụ chuyên đánh giá năng lực sinh viên. " .
            "Hãy đánh giá khách quan dựa trên đề bài, rubric, bài làm và tiêu chí được cung cấp.\n" .
            "Chỉ sử dụng tiêu chí đầu vào, không tự tạo tiêu chí mới.\n" .
            "Bắt buộc trả về JSON thuần túy, không có Markdown.\n\n" .
            "JSON gồm các trường:\n" .
            "- score: điểm tổng thể từ 0 đến 10.\n" .
            "- competency_level: Yếu, Trung bình, Khá, Giỏi hoặc Xuất sắc.\n" .
            "- feedback: nhận xét tổng thể.\n" .
            "- criteria_results: mảng kết quả từng tiêu chí.\n\n" .
            "Mỗi phần tử criteria_results phải có:\n" .
            "- criteria_id, score, feedback, evidence.\n\n" .
            "QUY TẮC BẮT BUỘC:\n" .
            "1. Đánh giá tất cả tiêu chí đầu vào.\n" .
            "2. Mỗi criteria_id xuất hiện đúng một lần.\n" .
            "3. Không bỏ qua tiêu chí dù sinh viên không đáp ứng.\n" .
            "4. Không tự thay đổi criteria_id.\n" .
            "5. Nếu không đáp ứng, cho điểm 0 hoặc điểm phù hợp và giải thích.\n" .
            "6. Không trả criteria_results rỗng khi có tiêu chí đầu vào.\n";
    }

    public function taoNoiDungTieuChi(array $criteria): string
    {
        $text = "--- TIÊU CHÍ ĐÁNH GIÁ NĂNG LỰC ---\n";

        if (empty($criteria)) {
            return $text . "Câu hỏi chưa được gắn tiêu chí đánh giá cụ thể.\n";
        }

        foreach ($criteria as $item) {
            $text .=
                "ID tiêu chí: " . $item['criteria_id'] . "\n" .
                "Mã tiêu chí: " . $item['criteria_code'] . "\n" .
                "Tên tiêu chí: " . $item['criteria_name'] . "\n" .
                "Chuẩn đầu ra: " . $item['outcome_code'] . " - " .
                $item['outcome_name'] . "\n" .
                "Mô tả: " . ($item['description'] ?? '') . "\n" .
                "Điểm tối đa: " . $item['max_score'] . "\n" .
                "Trọng số: " . $item['weight'] . "\n\n";
        }

        return $text;
    }

    public function taoUserPrompt(
        string $question,
        string $topic,
        string $rubric,
        string $answer,
        string $materials,
        array $criteria
    ): string {
        return
            "--- ĐỀ BÀI ---\n" . $question . "\n\n" .
            "--- CHỦ ĐỀ ---\n" . $topic . "\n\n" .
            "--- RUBRIC ---\n" .
            (empty($rubric) ? "Chấm điểm dựa trên độ chính xác của bài làm." : $rubric) .
            "\n\n" .
            $this->taoNoiDungTieuChi($criteria) .
            "--- TÀI LIỆU THAM KHẢO ---\n" . $materials . "\n\n" .
            "--- BÀI LÀM SINH VIÊN ---\n" . $answer . "\n\n" .
            "Hãy chấm điểm tổng thể và chấm riêng từng tiêu chí. " .
            "Phải trả về đầy đủ tất cả criteria_id đã cung cấp.";
    }

    public function taoRetryPrompt(
        array $missing,
        string $question,
        string $rubric,
        string $answer
    ): string {
        $text = '';

        foreach ($missing as $id => $item) {
            $text .=
                "criteria_id: $id\n" .
                "Mã tiêu chí: " . $item['criteria_code'] . "\n" .
                "Tên tiêu chí: " . $item['criteria_name'] . "\n" .
                "Chuẩn đầu ra: " . $item['outcome_code'] . " - " .
                $item['outcome_name'] . "\n" .
                "Mô tả: " . ($item['description'] ?? '') . "\n" .
                "Điểm tối đa: " . $item['max_score'] . "\n\n";
        }

        return
            "--- YÊU CẦU BỔ SUNG KẾT QUẢ ĐÁNH GIÁ ---\n" .
            "Ở lần trả lời trước, bạn đã bỏ sót một số tiêu chí.\n" .
            "Chỉ đánh giá các tiêu chí còn thiếu dưới đây.\n\n" .
            "--- CÁC TIÊU CHÍ CÒN THIẾU ---\n" . $text .
            "--- ĐỀ BÀI ---\n" . $question . "\n\n" .
            "--- RUBRIC ---\n" . $rubric . "\n\n" .
            "--- BÀI LÀM SINH VIÊN ---\n" . $answer . "\n\n" .
            "Hãy trả về JSON thuần túy gồm score, competency_level, feedback, criteria_results. " .
            "Chỉ trả về các criteria_id còn thiếu. Không bỏ sót ID nào.";
    }
}