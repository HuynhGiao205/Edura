<?php

require_once dirname(__DIR__, 3) . '/config/database.php';
require_once __DIR__ . '/../AIService.php';
require_once __DIR__ . '/TaoPromptDanhGia.php';
require_once __DIR__ . '/PhanTichYeuCau.php';
require_once __DIR__ . '/TongHopKetQua.php';

class DanhGiaAgent
{
    private AIService $aiService;
    private TaoPromptDanhGia $prompt;
    private PhanTichYeuCau $phanTich;
    private TongHopKetQua $tongHop;

    public function __construct()
    {
        $this->aiService = new AIService();
        $this->prompt = new TaoPromptDanhGia();
        $this->phanTich = new PhanTichYeuCau();
        $this->tongHop = new TongHopKetQua();
    }

    private function layTaiLieuThamKhao(string $topic): string
    {
        if (empty($topic)) {
            return 'Không có chủ đề cụ thể.';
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
                return "Không tìm thấy tài liệu tham khảo nào cho chủ đề: $topic";
            }

            $text = "--- TÀI LIỆU THAM KHẢO CHO CHỦ ĐỀ: $topic ---\n";

            foreach ($materials as $material) {
                $text .= "Tên tài liệu: " . $material['title'] . "\n";
                $text .= mb_substr($material['content'], 0, 1500) . "\n\n";
            }

            return $text;
        } catch (Exception $e) {
            return 'Lỗi khi truy xuất tài liệu: ' . $e->getMessage();
        }
    }

    private function boSungTieuChiThieu(
        array $missing,
        string $systemPrompt,
        string $question,
        string $rubric,
        string $answer
    ): array {
        $retryPrompt = $this->prompt->taoRetryPrompt(
            $missing,
            $question,
            $rubric,
            $answer
        );

        $response = $this->aiService->chat(
            $systemPrompt,
            $retryPrompt,
            0.1,
            true
        );

        $data = $this->phanTich->giaiMa($response);
        $results = $data['criteria_results'] ?? [];

        if (!is_array($results)) {
            return [];
        }

        return $this->phanTich->locKetQua($results, $missing);
    }

    public function evaluate(
        $questionContent,
        $topic,
        $rubric,
        $studentAnswer,
        $criteria = []
    ): array {
        try {
            $questionContent = (string)$questionContent;
            $topic = (string)$topic;
            $rubric = (string)$rubric;
            $studentAnswer = (string)$studentAnswer;

            $materials = $this->layTaiLieuThamKhao($topic);
            $systemPrompt = $this->prompt->taoSystemPrompt();

            $userPrompt = $this->prompt->taoUserPrompt(
                $questionContent,
                $topic,
                $rubric,
                $studentAnswer,
                $materials,
                $criteria
            );

            $response = $this->aiService->chat(
                $systemPrompt,
                $userPrompt,
                0.2,
                true
            );

            $data = $this->phanTich->giaiMa($response);
            $this->phanTich->kiemTraThongTin($data);

            if (empty($criteria)) {
                $score = round(max(0, min(10, (float)$data['score'])), 2);

                return [
                    'score' => $score,
                    'competency_level' => $this->tongHop->xacDinhMucNangLuc($score),
                    'feedback' => $data['feedback'],
                    'criteria_results' => []
                ];
            }

            $criteriaMap = $this->phanTich->taoBanDoTieuChi($criteria);

            $resultMap = $this->phanTich->locKetQua(
                $data['criteria_results'] ?? [],
                $criteriaMap
            );

            $missing = $this->phanTich->timTieuChiConThieu(
                $criteriaMap,
                $resultMap
            );

            if (!empty($missing)) {
                $retryResults = $this->boSungTieuChiThieu(
                    $missing,
                    $systemPrompt,
                    $questionContent,
                    $rubric,
                    $studentAnswer
                );

                $resultMap = $this->tongHop->ghepKetQua(
                    $resultMap,
                    $retryResults
                );
            }

            $finalResults = $this->tongHop->kiemTraKetQua(
                $criteriaMap,
                $resultMap
            );

            $score = $this->tongHop->tinhDiem(
                $criteria,
                $resultMap
            );

            return [
                'score' => $score,
                'competency_level' => $this->tongHop->xacDinhMucNangLuc($score),
                'feedback' => $data['feedback'],
                'criteria_results' => $finalResults
            ];
        } catch (Exception $e) {
            throw new RuntimeException(
                'Không thể hoàn thành đánh giá AI: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    public function chamDiem($submissionId): array
    {
        require_once dirname(__DIR__, 2) . '/Modules/DanhGia/Service/DanhGiaService.php';

        $submissionId = (int)$submissionId;
        $service = new DanhGiaService();

        $data = $service->layDuLieuDanhGia($submissionId);

        if ($data['manual_edited']) {
            $existing = $data['existing'];

            return [
                'submission_id' => $submissionId,
                'score' => (float)$existing['score'],
                'competency_level' => $existing['competency_level'],
                'feedback' => $existing['feedback'],
                'message' => 'Kết quả đã được giảng viên chỉnh sửa, không ghi đè.'
            ];
        }

        $submission = $data['submission'];
        $existing = $data['existing'];
        $criteria = $data['criteria'];

        $result = $this->evaluate(
            $submission['question_content'],
            $submission['topic'],
            $submission['rubric'],
            $submission['answer_text'],
            $criteria
        );

        $validated = $service->kiemTraKetQua($result, $criteria);

        $evaluationId = $service->luuKetQua(
            $submissionId,
            $existing,
            $validated
        );

        return [
            'submission_id' => $submissionId,
            'evaluation_id' => $evaluationId,
            'score' => $validated['score'],
            'competency_level' => $validated['competency_level'],
            'feedback' => $validated['feedback'],
            'criteria_results' => $validated['criteria_results']
        ];
    }
}