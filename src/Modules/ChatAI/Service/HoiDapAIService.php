
<?php

require_once __DIR__ . '/../Repository/HoiDapAIRepository.php';
require_once dirname(__DIR__, 3) . '/AI/AIService.php';

/**
 * Xử lý nghiệp vụ hỏi đáp AI theo bài nộp.
 */
class HoiDapAIService
{
    private HoiDapAIRepository $repository;

    public function __construct()
    {
        $this->repository = new HoiDapAIRepository();
    }

    public function hoiDap(
        int $submissionId,
        string $question,
        array $user
    ): array {
        $question = trim($question);

        if ($submissionId <= 0 || $question === '') {
            throw new InvalidArgumentException('Dữ liệu không hợp lệ.');
        }

        $role = $user['role'] ?? '';

        if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
            return $this->thatBai(
                403,
                'Bạn không có quyền sử dụng chức năng này.'
            );
        }

        $userId = (int)($user['id'] ?? 0);
        $topics = [];

        if ($role === 'teacher') {
            $department = $this->repository->layBoMon($userId);

            $topics = array_filter(
                array_map('trim', preg_split('/[,;]/', $department))
            );

            if (empty($topics)) {
                return $this->thatBai(
                    403,
                    'Tài khoản chưa được cấu hình chuyên môn.'
                );
            }
        }

        $data = $this->repository->timBaiNop(
            $submissionId,
            $role,
            $userId,
            $topics
        );

        if (!$data) {
            return $this->thatBai(
                403,
                'Không tìm thấy bài nộp hoặc bạn không có quyền truy cập.'
            );
        }

        if (
            $role === 'student' &&
            (int)($data['is_published'] ?? 0) !== 1
        ) {
            return $this->thatBai(
                403,
                'Kết quả chưa được giảng viên công bố. Bạn chưa thể sử dụng chatbot.'
            );
        }

        if ($data['score'] === null) {
            throw new RuntimeException('Bài làm chưa được chấm điểm.');
        }

        // Lưu câu hỏi của người dùng.
        $this->repository->luuTinNhan(
            $submissionId,
            'user',
            $question
        );

        // Lấy tài liệu tham khảo.
        $materials = '';

        if (!empty($data['topic'])) {
            $materials = $this->repository->layTaiLieu(
                (string)$data['topic']
            );
        }

        // Chỉ lấy giảng viên đã được phân công cho lớp
        // của sinh viên và khớp với học phần đang hỏi.
        $teacherList = '';

        if ($role === 'student') {
            $teacherList = $this->repository
                ->layGiangVienTheoSinhVienVaMonHoc(
                    $userId,
                    (string)($data['course_code'] ?? ''),
                    (string)($data['topic'] ?? '')
                );
        }

        // Lấy lịch sử trò chuyện gần đây.
        $historyText = $this->repository->layLichSuChat(
            $submissionId
        );

        // Tạo ngữ cảnh cho AI.
        $systemPrompt = $this->taoSystemPrompt($teacherList);

        $userPrompt = $this->taoUserPrompt(
            $data,
            $materials,
            $historyText
        );

        // Gọi AI.
        $ai = new AIService();

        $answer = $ai->chat(
            $systemPrompt,
            $userPrompt,
            0.6,
            false
        );

        // Lưu câu trả lời.
        $this->repository->luuTinNhan(
            $submissionId,
            'ai',
            $answer
        );

        return [
            'status' => 200,
            'data' => [
                'success' => true,
                'answer' => $answer
            ]
        ];
    }

    private function taoSystemPrompt(string $teacherList): string
    {
        $prompt = "Bạn là một trợ lý giáo vụ thân thiện, gần gũi như một người thầy/cô giáo. "
            . "Hãy dùng từ ngữ khích lệ, xưng 'thầy/cô' và gọi người học là 'em'. "
            . "Khi sinh viên hỏi về cách học hoặc xin lời khuyên, "
            . "hãy chia lời khuyên thành 3 phần: Kiến thức nền, Kỹ năng Code và Thực hành. ";

        if ($teacherList !== '') {
            $prompt .= "\nDANH SÁCH GIẢNG VIÊN ĐÃ XÁC MINH:\n"
                . $teacherList . "\n"
                . "Chỉ được gợi ý giảng viên có trong danh sách trên "
                . "và đúng với học phần đang được hỏi. "
                . "Không tự suy luận chuyên môn hoặc tự ghép giảng viên với môn học.";
        } else {
            $prompt .= "\nKHÔNG CÓ DỮ LIỆU GIẢNG VIÊN ĐƯỢC PHÂN CÔNG "
                . "CHO SINH VIÊN Ở HỌC PHẦN NÀY. "
                . "Không được nêu tên, đoán tên hoặc tự đề xuất bất kỳ giảng viên nào. "
                . "Nếu sinh viên cần hỗ trợ thêm, hãy khuyên em liên hệ giảng viên "
                . "phụ trách học phần qua thông tin chính thức của lớp.";
        }

        return $prompt;
    }

    private function taoUserPrompt(
        array $data,
        string $materials,
        string $historyText
    ): string {
        $prompt = "--- THÔNG TIN BÀI LÀM ---\n"
            . "Đề bài: {$data['question_content']}\n"
            . "Học phần: " . ($data['course_name'] ?? 'Chưa xác định') . "\n"
            . "Mã học phần: " . ($data['course_code'] ?? 'Chưa xác định') . "\n"
            . "Chủ đề: " . ($data['topic'] ?? 'Chưa xác định') . "\n"
            . "Bài làm: {$data['answer_text']}\n"
            . "Điểm: {$data['score']}/10\n"
            . "Nhận xét: {$data['feedback']}\n\n";

        if ($materials !== '') {
            $prompt .= "--- TÀI LIỆU THAM KHẢO ---\n"
                . $materials . "\n\n";
        }

        $prompt .= "--- LỊCH SỬ TRÒ CHUYỆN ---\n"
            . $historyText . "\n";

        $prompt .= "Hãy trả lời câu hỏi mới nhất của sinh viên một cách tự nhiên, "
            . "ngắn gọn và mang tính xây dựng. "
            . "Chỉ gợi ý giảng viên khi có dữ liệu phân công đã xác minh.";

        return $prompt;
    }

    private function thatBai(int $status, string $message): array
    {
        return [
            'status' => $status,
            'data' => [
                'success' => false,
                'error' => $message
            ]
        ];
    }
}
