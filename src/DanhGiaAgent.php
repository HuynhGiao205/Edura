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
            $jsonResponse = $this->aiService->chat(
    $systemPrompt,
    $userPrompt,
    0.2,
    true
);

// AIService đã giải mã JSON thành array khi isJson = true
if (is_array($jsonResponse)) {
    $data = $jsonResponse;
} else {
    // Trường hợp AIService trả về chuỗi
    $jsonResponse = trim($jsonResponse);
    $jsonResponse = preg_replace('/^```json\s*/i', '', $jsonResponse);
    $jsonResponse = preg_replace('/^```\s*/i', '', $jsonResponse);
    $jsonResponse = preg_replace('/\s*```$/', '', $jsonResponse);

    $data = json_decode($jsonResponse, true);
}

            if (!$data || !isset($data['score'], $data['competency_level'], $data['feedback'])) {
                throw new Exception("Định dạng JSON trả về từ AI không hợp lệ.");
            }

            return [
                'score' => (float)$data['score'],
                'competency_level' => $data['competency_level'],
                'feedback' => $data['feedback']
            ];

                } catch (Exception $e) {
            // Không tạo điểm giả khi AI gặp sự cố
            throw new RuntimeException(
                'Không thể hoàn thành đánh giá AI: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }
        /**
     * Chấm điểm tự động cho một bài nộp và lưu kết quả vào CSDL.
     */
    public function chamDiem($submissionId) {
        $submissionId = (int)$submissionId;

        if ($submissionId <= 0) {
            throw new InvalidArgumentException("ID bài nộp không hợp lệ.");
        }

        $db = getDB();

        // 1. Lấy bài làm và thông tin câu hỏi
        $stmt = $db->prepare("
            SELECT
                s.id AS submission_id,
                s.answer_text,
                q.content AS question_content,
                q.topic,
                q.rubric
            FROM submissions s
            INNER JOIN questions q ON q.id = s.question_id
            WHERE s.id = ?
            LIMIT 1
        ");

        $stmt->execute([$submissionId]);
        $submission = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$submission) {
            throw new RuntimeException("Không tìm thấy bài nộp.");
        }

        if (trim((string)$submission['answer_text']) === '') {
            throw new RuntimeException("Bài làm của học viên đang trống.");
        }

        // 2. Kiểm tra kết quả đánh giá đã tồn tại
        $check = $db->prepare("
            SELECT *
            FROM evaluations
            WHERE submission_id = ?
            ORDER BY evaluated_at DESC, id DESC
            LIMIT 1
        ");

        $check->execute([$submissionId]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        // Không ghi đè điểm đã được giảng viên chỉnh sửa
        if ($existing && (int)$existing['is_manual_edited'] === 1) {
            return [
                'submission_id' => $submissionId,
                'score' => (float)$existing['score'],
                'competency_level' => $existing['competency_level'],
                'feedback' => $existing['feedback'],
                'message' => 'Kết quả đã được giảng viên chỉnh sửa, không ghi đè.'
            ];
        }

        // 3. Gọi AI đánh giá
        $result = $this->evaluate(
            $submission['question_content'],
            $submission['topic'],
            $submission['rubric'],
            $submission['answer_text']
        );

        // Kiểm tra kết quả
        if (
            !isset($result['score'], $result['competency_level'], $result['feedback']) ||
            !is_numeric($result['score'])
        ) {
            throw new RuntimeException("Kết quả AI không hợp lệ.");
        }

        $score = max(0, min(10, (float)$result['score']));
        $competencyLevel = $result['competency_level'];
        $feedback = $result['feedback'];

        $rawResponse = json_encode(
            [
                'score' => $score,
                'competency_level' => $competencyLevel,
                'feedback' => $feedback
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($rawResponse === false) {
            throw new RuntimeException("Không thể mã hóa kết quả AI.");
        }

        // 4. Cập nhật kết quả AI cũ hoặc tạo kết quả mới
        if ($existing) {
            $save = $db->prepare("
                UPDATE evaluations
                SET
                    score = ?,
                    feedback = ?,
                    competency_level = ?,
                    raw_ai_response = ?,
                    evaluated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND is_manual_edited = 0
            ");

            $save->execute([
                $score,
                $feedback,
                $competencyLevel,
                $rawResponse,
                $existing['id']
            ]);
        } else {
            $save = $db->prepare("
                INSERT INTO evaluations (
                    submission_id,
                    score,
                    feedback,
                    competency_level,
                    raw_ai_response,
                    is_manual_edited
                ) VALUES (?, ?, ?, ?, ?, 0)
            ");

            $save->execute([
                $submissionId,
                $score,
                $feedback,
                $competencyLevel,
                $rawResponse
            ]);
        }

        // 5. Trả kết quả
        return [
            'submission_id' => $submissionId,
            'score' => $score,
            'competency_level' => $competencyLevel,
            'feedback' => $feedback
        ];
    }
}