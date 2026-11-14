<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AIService.php';

class DanhGiaAgent {
    private $aiService;

    public function __construct() {
        $this->aiService = new AIService();
    }

    /**
     * Tool 1: Tự động lấy tài liệu tham khảo từ kho RAG dựa vào Chủ đề (Topic)
     */
    private function tool_layTaiLieuThamKhao($topic) {
        if (empty($topic)) return "Không có chủ đề cụ thể.";
        
        try {
            $db = getDB();
            $stmt =$db->prepare("SELECT title, content FROM learning_materials WHERE topic = ? AND source_type = 'document' LIMIT 2");
            $stmt->execute([$topic]);
            $materials =$stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($materials)) {
                return "Không tìm thấy tài liệu tham khảo nào cho chủ đề: " . $topic;
            }

            $text = "--- TÀI LIỆU THAM KHẢO CHO CHỦ ĐỀ: $topic ---\n";
            foreach ($materials as$m) {
                $text .= "Tên tài liệu: " . $m['title'] . "\n";
                // Cắt ngắn bớt nội dung nếu quá dài để tối ưu token
                $text .= mb_substr($m['content'], 0, 1500) . "\n\n";
            }
            return $text;
        } catch (Exception $e) {
            return "Lỗi khi truy xuất tài liệu: " . $e->getMessage();
        }
    }

    /**
     * Thực hiện quá trình đánh giá (Agentic RAG Flow)
     */
    public function evaluate($questionContent,$topic, $rubric,$studentAnswer) {
        // Bước 1: Agent tự động gọi Tool lấy tài liệu tham khảo
        $referenceMaterials = $this->tool_layTaiLieuThamKhao($topic);

        // Bước 2: Xây dựng System Prompt định hướng cho Agent AI
        $systemPrompt = "Bạn là một trợ lý giáo vụ thông minh và khách quan. " .
                        "Nhiệm vụ của bạn là đánh giá bài làm của học viên dựa trên Đề bài, Tiêu chí chấm điểm (Rubric) và Tài liệu tham khảo môn học. " .
                        "Hãy trả về kết quả DUY NHẤT dưới dạng JSON thuần túy (không kèm markdown như ```json ... ```) với các trường sau:\n" .
                        "- score: float (Điểm số từ 0 đến 10, chính xác đến 1 chữ số thập phân)\n" .
                        "- competency_level: string (Xếp loại năng lực: 'Yếu', 'Trung bình', 'Khá', 'Giỏi', 'Xuất sắc')\n" .
                        "- feedback: string (Nhận xét chi tiết: điểm mạnh, điểm yếu, và những phần còn thiếu so với Rubric và Tài liệu)";

        // Bước 3: Xây dựng User Prompt chứa toàn bộữ liệu đầu vào
        $userPrompt = "--- ĐỀ BÀI ---\n" . $questionContent . "\n\n" .
                      "--- CHỦ ĐỀ ---\n" . $topic . "\n\n" .
                      "--- TIÊU CHÍ CHẤM ĐIỂM (RUBRIC) ---\n" . (empty($rubric) ? "Chấm điểm linh hoạt dựa trên độ chính xác." : $rubric) . "\n\n" .
                      "--- TÀI LIỆU THAM KHẢO (RAG) ---\n" . $referenceMaterials . "\n\n" .
                      "--- BÀI LÀM CỦA HỌC VIÊN ---\n" . $studentAnswer . "\n\n" .
                      "Hãy tiến hành chấm điểm và trả về JSON theo đúng định dạng yêu cầu.";

        try {
            // Bước 4: Gọi AIService để giao tiếp với mô hình AI
            $jsonResponse =$this->aiService->chat($systemPrompt,$userPrompt, 0.2, true);

            // Làm sạch chuỗi JSON phòng trường hợp mô hình trả về có kèm ký tự lạ
            $jsonResponse = trim($jsonResponse);$jsonResponse = preg_replace('/^```json\s*/i', '', $jsonResponse);
            $jsonResponse = preg_replace('/^```\s*/i', '', $jsonResponse);$jsonResponse = preg_replace('/\s*```$/', '', $jsonResponse);

            $data = json_decode($jsonResponse, true);

            if (!$data || !isset($data['score'], $data['competency_level'], $data['feedback'])) {
                throw new Exception("Định dạng JSON trả về từ AI không hợp lệ.");
            }

            return [
                'score' => (float)$data['score'],
                'competency_level' => $data['competency_level'],
                'feedback' => $data['feedback']
            ];

        } catch (Exception $e) {
            // Fallback nếu có lỗi phân tích JSON
            return [
                'score' => 5.0,
                'competency_level' => 'Trung bình',
                'feedback' => 'Hệ thống AI gặp sự cố khi phân tích kết quả, điểm tạm tính. Lỗi: ' . $e->getMessage()
            ];
        }
    }
}