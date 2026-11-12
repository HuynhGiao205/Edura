<<<<<<< HEAD
=======

>>>>>>> origin/main
<?php

require_once __DIR__ . '/AIService.php';

class DanhGiaAgent
{
    private AIService $ai;
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
        $this->ai = new AIService();
    }

    public function chamDiem(int $submissionId): array
    {
        $t0 = microtime(true);

        if ($submissionId <= 0) {
            throw new RuntimeException('ID bài nộp không hợp lệ.');
        }

        // ==========================================
<<<<<<< HEAD
        // 1. LẤY ĐỀ BÀI VÀ BÀI LÀM (Bổ sung cột difficulty)
        // ==========================================
=======
        // 1. LẤY ĐỀ BÀI VÀ BÀI LÀM
        // ==========================================

>>>>>>> origin/main
        $stmt = $this->db->prepare("
            SELECT
                s.answer_text,
                s.user_id,
                q.content AS question,
                q.rubric,
<<<<<<< HEAD
                q.topic,
                q.difficulty
=======
                q.topic
>>>>>>> origin/main
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            WHERE s.id = ?
        ");

        $stmt->execute([$submissionId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            throw new RuntimeException('Không tìm thấy bài nộp.');
        }

        $answer = trim((string)($data['answer_text'] ?? ''));
        $question = trim((string)($data['question'] ?? ''));
        $topic = trim((string)($data['topic'] ?? ''));
        $userId = (int)($data['user_id'] ?? 0);

        if ($answer === '') {
            throw new RuntimeException('Bài làm của học viên đang trống.');
        }

        // ==========================================
        // 2. AGENT REASON - XÁC ĐỊNH DỮ LIỆU CẦN LẤY
        // ==========================================
<<<<<<< HEAD
=======

>>>>>>> origin/main
        $this->ghiLog(
            $submissionId,
            'tu_duy_1',
            'bo_nao_agent',
<<<<<<< HEAD
            ['submission_id' => $submissionId, 'topic' => $topic],
            ['quyet_dinh' => 'Truy xuất dữ liệu từ 3 nguồn: Rubric, Lịch sử điểm, Tài liệu môn học']
=======
            [
                'submission_id' => $submissionId,
                'topic' => $topic
            ],
            [
                'quyet_dinh' => 'Truy xuất rubric và lịch sử học tập'
            ]
>>>>>>> origin/main
        );

        // ==========================================
        // 3. AGENT ACT - TRUY XUẤT DỮ LIỆU ĐA NGUỒN
        // ==========================================
<<<<<<< HEAD
        $contextData = '';

        // Nguồn 1: Rubric
        $rubric = trim((string)($data['rubric'] ?? ''));
        $rubricSource = 'questions';
        
        if ($rubric === '' && $topic !== '') {
            $rubric = $this->tool_layRubric($topic);
=======

        $contextData = '';

        // Nguồn 1: Rubric được lưu trực tiếp trong câu hỏi
        $rubric = trim((string)($data['rubric'] ?? ''));

        $rubricSource = 'questions';

        // Nếu câu hỏi chưa có rubric thì tìm trong learning_materials
        if ($rubric === '' && $topic !== '') {

            $rubric = $this->tool_layRubric($topic);

>>>>>>> origin/main
            $rubricSource = 'learning_materials';
        }

        if ($rubric !== '') {
<<<<<<< HEAD
            $contextData .= "--- TIÊU CHÍ ĐÁNH GIÁ (RUBRIC) ---\n" . $rubric . "\n\n";
        }

        // Nguồn 2: Lịch sử học tập
        $history = '';
        if ($userId > 0) {
            $history = $this->tool_layLichSuHocTap($userId, $submissionId);
        }
        if ($history !== '') {
            $contextData .= "--- LỊCH SỬ HỌC TẬP ---\n" . $history . "\n\n";
        }

        // Nguồn 3: Tài liệu tham khảo môn học
        $materials = '';
        if ($topic !== '') {
            $materials = $this->tool_layTaiLieuThamKhao($topic);
        }
        if ($materials !== '') {
            $contextData .= "--- TÀI LIỆU THAM KHẢO MÔN HỌC ---\n" . $materials . "\n\n";
        }

        // Ghi log lại quá trình lấy dữ liệu
=======

            $contextData .=
                "--- TIÊU CHÍ ĐÁNH GIÁ (RUBRIC) ---\n"
                . $rubric . "\n\n";
        }

        // Nguồn 2: Lịch sử học tập của học viên
        $history = '';

        if ($userId > 0) {

            $history = $this->tool_layLichSuHocTap(
                $userId,
                $submissionId
            );
        }

        if ($history !== '') {

            $contextData .=
                "--- LỊCH SỬ HỌC TẬP ---\n"
                . $history . "\n\n";
        }

>>>>>>> origin/main
        $this->ghiLog(
            $submissionId,
            'hanh_dong',
            'tool_database_da_nguon',
<<<<<<< HEAD
            ['topic' => $topic, 'user_id' => $userId],
            [
                'co_rubric' => ($rubric !== ''),
                'co_lich_su' => ($history !== ''),
                'co_tai_lieu' => ($materials !== '')
=======
            [
                'topic' => $topic,
                'user_id' => $userId
            ],
            [
                'co_rubric' => ($rubric !== ''),
                'rubric_source' => $rubricSource,
                'co_lich_su' => ($history !== '')
>>>>>>> origin/main
            ]
        );

        // ==========================================
        // 4. AGENT EVALUATE - ĐÁNH GIÁ BẰNG LLM
        // ==========================================
<<<<<<< HEAD
=======

>>>>>>> origin/main
        $systemPrompt = <<<'PROMPT'
Bạn là chuyên gia đánh giá năng lực học tập của sinh viên.

Nhiệm vụ:
1. Đọc và phân tích đề bài.
2. Đánh giá bài làm dựa trên yêu cầu của đề bài.
3. Ưu tiên sử dụng rubric nếu được cung cấp.
4. Xác định mức độ đáp ứng yêu cầu và năng lực của học viên.
<<<<<<< HEAD
5. Viết nhận xét rõ ràng, có căn cứ và mang tính xây dựng, cá nhân hóa (dựa vào lịch sử học tập).

NGUYÊN TẮC CHẤM ĐIỂM:
- Điểm số nằm trong khoảng 0 đến 10.
- Điểm số phải dựa trên bài làm thực tế và tiêu chí đánh giá.
- Không tự suy đoán nội dung mà học viên chưa trình bày.
- Không cho điểm cao chỉ vì bài làm dài, không cho điểm thấp chỉ vì bài làm ngắn.
- Nếu có rubric, phải bám sát rubric.
- Nếu không có rubric, đánh giá theo yêu cầu của đề bài.
- Lịch sử học tập chỉ dùng để nhận xét, KHÔNG dùng để tăng/giảm điểm bài hiện tại.
- Tài liệu tham khảo dùng để kiểm chứng kiến thức của học viên.

MỨC ĐÁNH GIÁ: yếu, trung bình, khá, giỏi.

YÊU CẦU ĐẦU RA:
Chỉ trả về một JSON object hợp lệ, không thêm Markdown.
Cấu trúc:
=======
5. Viết nhận xét rõ ràng, có căn cứ và mang tính xây dựng.

NGUYÊN TẮC CHẤM ĐIỂM:

- Điểm số nằm trong khoảng 0 đến 10.
- Điểm số phải dựa trên bài làm thực tế và tiêu chí đánh giá.
- Không tự suy đoán nội dung mà học viên chưa trình bày.
- Không cho điểm cao chỉ vì bài làm dài.
- Không cho điểm thấp chỉ vì bài làm ngắn.
- Nếu có rubric, phải bám sát rubric.
- Nếu không có rubric, đánh giá theo yêu cầu của đề bài.
- Lịch sử học tập chỉ được dùng để cá nhân hóa nhận xét,
  không được sử dụng để làm tăng hoặc giảm điểm bài hiện tại.
- Không được bịa đặt kết quả hoặc thông tin học tập.

MỨC ĐÁNH GIÁ:
- yếu
- trung bình
- khá
- giỏi

YÊU CẦU ĐẦU RA:

Chỉ trả về một JSON object hợp lệ, không thêm Markdown,
không thêm nội dung giải thích bên ngoài JSON.

Cấu trúc:

>>>>>>> origin/main
{
    "score": 8.5,
    "feedback": "Nhận xét chi tiết bằng tiếng Việt",
    "competency_level": "khá"
}
PROMPT;

<<<<<<< HEAD
        $userPrompt = "ĐỘ KHÓ ĐỀ BÀI: " . ($data['difficulty'] ?? 1) . "/5\n\n";
        $userPrompt .= "ĐỀ BÀI:\n" . $question . "\n\n";
        $userPrompt .= "BÀI LÀM CỦA HỌC VIÊN:\n" . $answer . "\n\n";

        if ($rubric !== '') {
            $userPrompt .= "TIÊU CHÍ ĐÁNH GIÁ:\n" . $rubric . "\n\n";
        } else {
            $userPrompt .= "LƯU Ý: Không tìm thấy rubric riêng. Hãy đánh giá theo yêu cầu của đề bài.\n\n";
        }

        if ($history !== '') {
            $userPrompt .= "LỊCH SỬ HỌC TẬP THAM KHẢO:\n" . $history . "\n\n";
        }

        if ($materials !== '') {
            $userPrompt .= "TÀI LIỆU THAM KHẢO:\n" . $materials . "\n\n";
        }

        $userPrompt .= "Hãy chấm điểm bài làm hiện tại và trả về JSON theo đúng cấu trúc đã yêu cầu.";

        $ketQua = $this->ai->chat($systemPrompt, $userPrompt, 0.2);
=======
        $userPrompt =
            "ĐỀ BÀI:\n"
            . $question
            . "\n\nBÀI LÀM CỦA HỌC VIÊN:\n"
            . $answer
            . "\n\n";

        if ($rubric !== '') {

            $userPrompt .=
                "TIÊU CHÍ ĐÁNH GIÁ:\n"
                . $rubric
                . "\n\n";

        } else {

            $userPrompt .=
                "LƯU Ý: Không tìm thấy rubric riêng. "
                . "Hãy đánh giá theo yêu cầu của đề bài.\n\n";
        }

        if ($history !== '') {

            $userPrompt .=
                "LỊCH SỬ HỌC TẬP THAM KHẢO:\n"
                . $history
                . "\n\n";
        }

        $userPrompt .=
            "Hãy chấm điểm bài làm hiện tại và trả về JSON theo "
            . "đúng cấu trúc đã yêu cầu.";

        $ketQua = $this->ai->chat(
            $systemPrompt,
            $userPrompt,
            0.2
        );
>>>>>>> origin/main

        // Ghi nhận kết quả AI
        $this->ghiLog(
            $submissionId,
            'danh_gia',
            'llm_api',
<<<<<<< HEAD
            ['co_rubric' => ($rubric !== ''), 'co_lich_su' => ($history !== '')],
            ['ket_qua_ai' => $ketQua]
=======
            [
                'co_rubric' => ($rubric !== ''),
                'co_du_lieu_lich_su' => ($history !== '')
            ],
            [
                'ket_qua_ai' => $ketQua
            ]
>>>>>>> origin/main
        );

        // ==========================================
        // 5. AGENT REFLECT - KIỂM TRA KẾT QUẢ
        // ==========================================
<<<<<<< HEAD
        if (!isset($ketQua['score']) || !is_numeric($ketQua['score'])) {
            throw new RuntimeException('AI trả về điểm số không hợp lệ.');
        }

        $score = (float)$ketQua['score'];
        if (!is_finite($score) || $score < 0 || $score > 10) {
            throw new RuntimeException('Điểm AI phải nằm trong khoảng từ 0 đến 10.');
        }

        $feedback = trim((string)($ketQua['feedback'] ?? ''));
        if ($feedback === '') {
            throw new RuntimeException('AI chưa cung cấp nhận xét đánh giá.');
        }

        $competencyLevel = mb_strtolower(trim((string)($ketQua['competency_level'] ?? '')));
        $validLevels = ['yếu', 'trung bình', 'khá', 'giỏi'];

        if (!in_array($competencyLevel, $validLevels, true)) {
            throw new RuntimeException('Mức đánh giá năng lực AI trả về không hợp lệ.');
=======

        if (
            !isset($ketQua['score']) ||
            !is_numeric($ketQua['score'])
        ) {
            throw new RuntimeException(
                'AI trả về điểm số không hợp lệ.'
            );
        }

        $score = (float)$ketQua['score'];

        if (!is_finite($score) || $score < 0 || $score > 10) {

            throw new RuntimeException(
                'Điểm AI phải nằm trong khoảng từ 0 đến 10.'
            );
        }

        $feedback = trim(
            (string)($ketQua['feedback'] ?? '')
        );

        if ($feedback === '') {

            throw new RuntimeException(
                'AI chưa cung cấp nhận xét đánh giá.'
            );
        }

        $competencyLevel = mb_strtolower(
            trim((string)($ketQua['competency_level'] ?? ''))
        );

        $validLevels = [
            'yếu',
            'trung bình',
            'khá',
            'giỏi'
        ];

        if (!in_array($competencyLevel, $validLevels, true)) {

            throw new RuntimeException(
                'Mức đánh giá năng lực AI trả về không hợp lệ.'
            );
>>>>>>> origin/main
        }

        $ketQua = [
            'score' => round($score, 2),
            'feedback' => $feedback,
            'competency_level' => $competencyLevel
        ];

        $this->ghiLog(
            $submissionId,
            'phan_anh',
            'self_reflection',
            [],
<<<<<<< HEAD
            ['ket_qua_hop_le' => true, 'diem' => $score, 'muc_nang_luc' => $competencyLevel]
=======
            [
                'ket_qua_hop_le' => true,
                'diem' => $score,
                'muc_nang_luc' => $competencyLevel
            ]
>>>>>>> origin/main
        );

        // ==========================================
        // 6. LƯU KẾT QUẢ VÀO DATABASE
        // ==========================================
<<<<<<< HEAD
        $rawResponse = json_encode($ketQua, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $model = getenv('LLM_MODEL') ?: ($_ENV['LLM_MODEL'] ?? 'unknown');

        $check = $this->db->prepare("SELECT 1 FROM evaluations WHERE submission_id = ? LIMIT 1");
        $check->execute([$submissionId]);

        if ($check->fetchColumn()) {
            $stmt = $this->db->prepare("
                UPDATE evaluations SET score = ?, feedback = ?, competency_level = ?, ai_model = ?, raw_ai_response = ? WHERE submission_id = ?
            ");
            $stmt->execute([$ketQua['score'], $ketQua['feedback'], $ketQua['competency_level'], $model, $rawResponse, $submissionId]);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO evaluations (submission_id, score, feedback, competency_level, ai_model, raw_ai_response) VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$submissionId, $ketQua['score'], $ketQua['feedback'], $ketQua['competency_level'], $model, $rawResponse]);
=======

        $rawResponse = json_encode(
            $ketQua,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $model = getenv('LLM_MODEL')
            ?: ($_ENV['LLM_MODEL'] ?? 'unknown');

        // Kiểm tra bài nộp đã có kết quả chưa
        $check = $this->db->prepare("
            SELECT 1
            FROM evaluations
            WHERE submission_id = ?
            LIMIT 1
        ");

        $check->execute([$submissionId]);

        if ($check->fetchColumn()) {

            // Cập nhật kết quả cũ
            $stmt = $this->db->prepare("
                UPDATE evaluations
                SET
                    score = ?,
                    feedback = ?,
                    competency_level = ?,
                    ai_model = ?,
                    raw_ai_response = ?
                WHERE submission_id = ?
            ");

            $stmt->execute([
                $ketQua['score'],
                $ketQua['feedback'],
                $ketQua['competency_level'],
                $model,
                $rawResponse,
                $submissionId
            ]);

        } else {

            // Chưa có thì tạo kết quả mới
            $stmt = $this->db->prepare("
                INSERT INTO evaluations (
                    submission_id,
                    score,
                    feedback,
                    competency_level,
                    ai_model,
                    raw_ai_response
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $submissionId,
                $ketQua['score'],
                $ketQua['feedback'],
                $ketQua['competency_level'],
                $model,
                $rawResponse
            ]);
>>>>>>> origin/main
        }

        // ==========================================
        // 7. HOÀN THÀNH ĐÁNH GIÁ
        // ==========================================
<<<<<<< HEAD
        $this->ghiLog($submissionId, 'hoan_thanh', 'he_thong', [], ['thoi_gian_ms' => (int)((microtime(true) - $t0) * 1000), 'diem' => $ketQua['score']]);
=======

        $this->ghiLog(
            $submissionId,
            'hoan_thanh',
            'he_thong',
            [],
            [
                'thoi_gian_ms' => (int)(
                    (microtime(true) - $t0) * 1000
                ),
                'diem' => $ketQua['score']
            ]
        );
>>>>>>> origin/main

        return $ketQua;
    }


    // ==========================================
    // TOOL 1: TRUY XUẤT RUBRIC
    // ==========================================
<<<<<<< HEAD
    private function tool_layRubric(string $topic): string
    {
        if ($topic === '') return '';

        $stmt = $this->db->prepare("SELECT content FROM learning_materials WHERE topic = ? AND source_type = 'rubric' LIMIT 1");
        $stmt->execute([$topic]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (string)$row['content'] : '';
    }

    // ==========================================
    // TOOL 2: TRUY XUẤT LỊCH SỬ HỌC TẬP
    // ==========================================
    private function tool_layLichSuHocTap(int $userId, int $excludeSubmissionId): string
    {
        $stmt = $this->db->prepare("
            SELECT q.topic, e.score, e.competency_level
            FROM submissions s
            JOIN questions q ON q.id = s.question_id
            JOIN evaluations e ON e.submission_id = s.id
            WHERE s.user_id = ? AND s.id <> ?
            ORDER BY s.id DESC LIMIT 3
        ");
        $stmt->execute([$userId, $excludeSubmissionId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) return '';

        $historyText = '';
        foreach ($rows as $row) {
            $historyText .= '- Chủ đề: ' . ($row['topic'] ?? 'Chưa xác định') . ' | Điểm: ' . $row['score'] . '/10 | Xếp loại: ' . $row['competency_level'] . "\n";
        }
        return $historyText;
    }

    // ==========================================
    // TOOL 3: TRUY XUẤT TÀI LIỆU THAM KHẢO (MỚI)
    // ==========================================
    private function tool_layTaiLieuThamKhao(string $topic): string
    {
        $stmt = $this->db->prepare("
            SELECT title, content 
            FROM learning_materials 
            WHERE topic = ? AND source_type = 'document' 
            LIMIT 2
        ");
        $stmt->execute([$topic]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) return '';

        $text = "";
        foreach ($rows as $row) {
            $text .= "Tài liệu: {$row['title']}\nNội dung: " . mb_substr($row['content'], 0, 300) . "...\n\n";
        }
        return $text;
    }
=======

    private function tool_layRubric(string $topic): string
    {
        if ($topic === '') {
            return '';
        }

        $stmt = $this->db->prepare("
            SELECT content
            FROM learning_materials
            WHERE topic = ?
              AND source_type = 'rubric'
            LIMIT 1
        ");

        $stmt->execute([$topic]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (string)$row['content'] : '';
    }


    // ==========================================
    // TOOL 2: TRUY XUẤT LỊCH SỬ HỌC TẬP
    // ==========================================

    private function tool_layLichSuHocTap(
        int $userId,
        int $excludeSubmissionId
    ): string {

        $stmt = $this->db->prepare("
            SELECT
                q.topic,
                e.score,
                e.competency_level
            FROM submissions s
            JOIN questions q
                ON q.id = s.question_id
            JOIN evaluations e
                ON e.submission_id = s.id
            WHERE s.user_id = ?
              AND s.id <> ?
            ORDER BY s.id DESC
            LIMIT 3
        ");

        $stmt->execute([
            $userId,
            $excludeSubmissionId
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            return '';
        }

        $historyText = '';

        foreach ($rows as $row) {

            $historyText .=
                '- Chủ đề: ' . ($row['topic'] ?? 'Chưa xác định')
                . ' | Điểm: ' . $row['score'] . '/10'
                . ' | Xếp loại: ' . $row['competency_level']
                . "\n";
        }

        return $historyText;
    }

>>>>>>> origin/main

    // ==========================================
    // GHI NHẬT KÝ HOẠT ĐỘNG AGENT
    // ==========================================
<<<<<<< HEAD
    private function ghiLog(int $subId, string $step, string $tool, array $input, array $output): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO agent_logs (submission_id, step, tool_used, input_data, output_data) VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $subId, $step, $tool,
=======

    private function ghiLog(
        int $subId,
        string $step,
        string $tool,
        array $input,
        array $output
    ): void {

        $stmt = $this->db->prepare("
            INSERT INTO agent_logs (
                submission_id,
                step,
                tool_used,
                input_data,
                output_data
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $subId,
            $step,
            $tool,
>>>>>>> origin/main
            json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            json_encode($output, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        ]);
    }
<<<<<<< HEAD
}
=======
}
>>>>>>> origin/main
