
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AIService.php';

class DanhGiaAgent {
    private $aiService;

    public function __construct() {
        $this->aiService = new AIService();
    }

    /**
     * Tool 1: Lấy tài liệu tham khảo từ kho RAG.
     */
    private function tool_layTaiLieuThamKhao($topic) {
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

    /**
 * Tính điểm tổng hợp theo trọng số các tiêu chí.
 * Chuẩn hóa điểm từng tiêu chí về thang điểm 10.
 */
private function tinhDiemTongHop($criteria, $criteriaResults)
{
    if (empty($criteria)) {
        return null;
    }

    $tongDiemCoTrongSo = 0;
    $tongTrongSo = 0;

    foreach ($criteria as $item) {
        $id = (int)$item['criteria_id'];
        $maxScore = (float)$item['max_score'];
        $weight = (float)$item['weight'];

        if ($maxScore <= 0 || $weight <= 0) {
            throw new RuntimeException(
                "Điểm tối đa hoặc trọng số tiêu chí không hợp lệ: " . $id
            );
        }

        if (!isset($criteriaResults[$id])) {
            throw new RuntimeException(
                "Thiếu kết quả đánh giá tiêu chí: " . $id
            );
        }

        $score = (float)$criteriaResults[$id]['score'];

        // Chuẩn hóa điểm tiêu chí về thang điểm 10.
        $normalizedScore = ($score / $maxScore) * 10;

        $tongDiemCoTrongSo += $normalizedScore * $weight;
        $tongTrongSo += $weight;
    }

    if ($tongTrongSo <= 0) {
        throw new RuntimeException(
            "Tổng trọng số tiêu chí không hợp lệ."
        );
    }

    return round($tongDiemCoTrongSo / $tongTrongSo, 2);
}

/**
 * Xác định mức năng lực dựa trên điểm tổng hợp.
 */
private function xacDinhMucNangLuc($score)
{
    if ($score < 4.0) {
        return 'Yếu';
    }

    if ($score < 5.5) {
        return 'Trung bình';
    }

    if ($score < 7.0) {
        return 'Khá';
    }

    if ($score < 8.5) {
        return 'Giỏi';
    }

    return 'Xuất sắc';
}
    /**
     * Tool 2: Lấy tiêu chí đánh giá gắn với câu hỏi.
     */
    private function tool_layTieuChiDanhGia($questionId) {
        try {
            $db = getDB();

            $stmt = $db->prepare("
                SELECT
                    ac.id AS criteria_id,
                    ac.criteria_code,
                    ac.criteria_name,
                    ac.description,
                    ac.max_score,
                    qc.weight,
                    co.outcome_code,
                    co.outcome_name
                FROM question_criteria qc
                INNER JOIN assessment_criteria ac
                    ON qc.criteria_id = ac.id
                INNER JOIN course_outcomes co
                    ON ac.outcome_id = co.id
                WHERE qc.question_id = ?
                ORDER BY ac.id
            ");

            $stmt->execute([(int)$questionId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            throw new RuntimeException(
                'Không thể lấy tiêu chí đánh giá: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    
/**
 * Thực hiện đánh giá bằng Agentic RAG.
 * Nếu AI bỏ sót tiêu chí, hệ thống yêu cầu AI bổ sung một lần.
 */
public function evaluate(
    $questionContent,
    $topic,
    $rubric,
    $studentAnswer,
    $criteria = []
) {
    $referenceMaterials = $this->tool_layTaiLieuThamKhao($topic);

    // Xây dựng nội dung tiêu chí.
    $criteriaText = "--- TIÊU CHÍ ĐÁNH GIÁ NĂNG LỰC ---\n";

    if (!empty($criteria)) {
        foreach ($criteria as $item) {
            $criteriaText .=
                "ID tiêu chí: " . $item['criteria_id'] . "\n" .
                "Mã tiêu chí: " . $item['criteria_code'] . "\n" .
                "Tên tiêu chí: " . $item['criteria_name'] . "\n" .
                "Chuẩn đầu ra: " .
                $item['outcome_code'] . " - " .
                $item['outcome_name'] . "\n" .
                "Mô tả: " . ($item['description'] ?? '') . "\n" .
                "Điểm tối đa: " . $item['max_score'] . "\n" .
                "Trọng số: " . $item['weight'] . "\n\n";
        }
    } else {
        $criteriaText .= "Câu hỏi chưa được gắn tiêu chí đánh giá cụ thể.\n";
    }

    // System Prompt.
    $systemPrompt =
        "Bạn là trợ lý giáo vụ chuyên đánh giá năng lực học viên. " .
        "Hãy đánh giá khách quan dựa trên đề bài, rubric, bài làm và tiêu chí được cung cấp.\n" .
        "Chỉ sử dụng tiêu chí đầu vào, không tự tạo tiêu chí mới.\n" .
        "Bắt buộc trả về JSON thuần túy, không có Markdown.\n\n" .

        "JSON gồm các trường:\n" .
        "- score: điểm tổng thể từ 0 đến 10.\n" .
        "- competency_level: Yếu, Trung bình, Khá, Giỏi hoặc Xuất sắc.\n" .
        "- feedback: nhận xét tổng thể.\n" .
        "- criteria_results: mảng kết quả từng tiêu chí.\n\n" .

        "Mỗi phần tử criteria_results phải có:\n" .
        "- criteria_id: ID tiêu chí được cung cấp.\n" .
        "- score: điểm từ 0 đến điểm tối đa của tiêu chí.\n" .
        "- feedback: nhận xét cụ thể.\n" .
        "- evidence: dẫn chứng từ bài làm.\n\n" .

        "QUY TẮC BẮT BUỘC:\n" .
        "1. Đánh giá tất cả tiêu chí đầu vào.\n" .
        "2. Mỗi criteria_id xuất hiện đúng một lần.\n" .
        "3. Không bỏ qua tiêu chí dù học viên không đáp ứng.\n" .
        "4. Không tự thay đổi criteria_id.\n" .
        "5. Nếu bài làm không đáp ứng tiêu chí, cho điểm 0 hoặc điểm phù hợp và giải thích.\n" .
        "6. Không được trả criteria_results rỗng khi có tiêu chí đầu vào.\n";

    // User Prompt.
    $userPrompt =
        "--- ĐỀ BÀI ---\n" .
        $questionContent . "\n\n" .

        "--- CHỦ ĐỀ ---\n" .
        $topic . "\n\n" .

        "--- RUBRIC ---\n" .
        (empty($rubric)
            ? "Chấm điểm dựa trên độ chính xác của bài làm."
            : $rubric
        ) . "\n\n" .

        $criteriaText .

        "--- TÀI LIỆU THAM KHẢO ---\n" .
        $referenceMaterials . "\n\n" .

        "--- BÀI LÀM HỌC VIÊN ---\n" .
        $studentAnswer . "\n\n" .

        "Hãy chấm điểm tổng thể và chấm riêng từng tiêu chí. " .
        "Phải trả về đầy đủ tất cả criteria_id đã cung cấp.";

    // Hàm chuyển kết quả AI thành mảng.
    $decodeResponse = function ($response) {

        if (is_array($response)) {
            return $response;
        }

        $response = trim((string)$response);

        $response = preg_replace(
            '/^```(?:json)?\s*/i',
            '',
            $response
        );

        $response = preg_replace(
            '/\s*```$/',
            '',
            $response
        );

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new RuntimeException(
                "AI trả về JSON không hợp lệ."
            );
        }

        return $data;
    };

    try {

        // ==========================================
        // LẦN 1: GỌI AI ĐÁNH GIÁ TOÀN BỘ
        // ==========================================
        $response = $this->aiService->chat(
            $systemPrompt,
            $userPrompt,
            0.2,
            true
        );

        $data = $decodeResponse($response);

        if (
            !isset(
                $data['score'],
                $data['competency_level'],
                $data['feedback']
            )
        ) {
            throw new RuntimeException(
                "AI không trả về đầy đủ thông tin đánh giá tổng thể."
            );
        }

        $criteriaResults = $data['criteria_results'] ?? [];

        if (!is_array($criteriaResults)) {
            $criteriaResults = [];
        }

        // Không có tiêu chí thì trả kết quả như bình thường.
        if (empty($criteria)) {
    $score = round(
        max(0, min(10, (float)$data['score'])),
        2
    );

    return [
        'score' => $score,
        'competency_level' => $this->xacDinhMucNangLuc($score),
        'feedback' => $data['feedback'],
        'criteria_results' => []
    ];
}

        // Lập danh sách ID tiêu chí hợp lệ.
        $criteriaMap = [];

        foreach ($criteria as $item) {
            $id = (int)$item['criteria_id'];
            $criteriaMap[$id] = $item;
        }

        // Lọc kết quả AI theo ID tiêu chí được cung cấp.
        $resultMap = [];

        foreach ($criteriaResults as $item) {

            $id = (int)($item['criteria_id'] ?? 0);

            if (!isset($criteriaMap[$id])) {
                continue;
            }

            if (
                !isset($item['score']) ||
                !is_numeric($item['score'])
            ) {
                continue;
            }

            $maxScore = (float)$criteriaMap[$id]['max_score'];
            $itemScore = (float)$item['score'];

            if ($itemScore < 0 || $itemScore > $maxScore) {
                continue;
            }

            $resultMap[$id] = [
                'criteria_id' => $id,
                'score' => $itemScore,
                'feedback' => (string)($item['feedback'] ?? ''),
                'evidence' => (string)($item['evidence'] ?? '')
            ];
        }

        // Tìm tiêu chí còn thiếu.
        $missingCriteria = [];

        foreach ($criteriaMap as $id => $item) {
            if (!isset($resultMap[$id])) {
                $missingCriteria[$id] = $item;
            }
        }

        // ==========================================
        // LẦN 2: YÊU CẦU AI BỔ SUNG TIÊU CHÍ THIẾU
        // ==========================================
        if (!empty($missingCriteria)) {

            $missingText = "";

            foreach ($missingCriteria as $id => $item) {

                $missingText .=
                    "criteria_id: " . $id . "\n" .
                    "Mã tiêu chí: " . $item['criteria_code'] . "\n" .
                    "Tên tiêu chí: " . $item['criteria_name'] . "\n" .
                    "Chuẩn đầu ra: " .
                    $item['outcome_code'] . " - " .
                    $item['outcome_name'] . "\n" .
                    "Mô tả: " . ($item['description'] ?? '') . "\n" .
                    "Điểm tối đa: " . $item['max_score'] . "\n\n";
            }

            $retryPrompt =
                "--- YÊU CẦU BỔ SUNG KẾT QUẢ ĐÁNH GIÁ ---\n" .
                "Ở lần trả lời trước, bạn đã bỏ sót một số tiêu chí.\n" .
                "Hãy chỉ đánh giá các tiêu chí còn thiếu dưới đây.\n\n" .

                "--- CÁC TIÊU CHÍ CÒN THIẾU ---\n" .
                $missingText .

                "--- ĐỀ BÀI ---\n" .
                $questionContent . "\n\n" .

                "--- RUBRIC ---\n" .
                $rubric . "\n\n" .

                "--- BÀI LÀM HỌC VIÊN ---\n" .
                $studentAnswer . "\n\n" .

                "Hãy trả về JSON thuần túy có cấu trúc:\n" .
                "{\n" .
                '  "score": 0,' . "\n" .
                '  "competency_level": "Trung bình",' . "\n" .
                '  "feedback": "Nhận xét",' . "\n" .
                '  "criteria_results": [' . "\n" .
                '    {' . "\n" .
                '      "criteria_id": 7,' . "\n" .
                '      "score": 0,' . "\n" .
                '      "feedback": "Nhận xét tiêu chí",' . "\n" .
                '      "evidence": "Dẫn chứng từ bài làm"' . "\n" .
                '    }' . "\n" .
                '  ]' . "\n" .
                "}\n\n" .

                "Chỉ trả về các criteria_id còn thiếu. " .
                "Không được bỏ sót bất kỳ ID nào trong danh sách trên.";

            $retryResponse = $this->aiService->chat(
                $systemPrompt,
                $retryPrompt,
                0.1,
                true
            );

            $retryData = $decodeResponse($retryResponse);

            $retryResults = $retryData['criteria_results'] ?? [];

            if (!is_array($retryResults)) {
                $retryResults = [];
            }

            // Ghép kết quả bổ sung vào kết quả lần đầu.
            foreach ($retryResults as $item) {

                $id = (int)($item['criteria_id'] ?? 0);

                if (!isset($missingCriteria[$id])) {
                    continue;
                }

                if (
                    !isset($item['score']) ||
                    !is_numeric($item['score'])
                ) {
                    continue;
                }

                $maxScore = (float)$missingCriteria[$id]['max_score'];
                $itemScore = (float)$item['score'];

                if ($itemScore < 0 || $itemScore > $maxScore) {
                    continue;
                }

                $resultMap[$id] = [
                    'criteria_id' => $id,
                    'score' => $itemScore,
                    'feedback' => (string)($item['feedback'] ?? ''),
                    'evidence' => (string)($item['evidence'] ?? '')
                ];
            }
        }

        // ==========================================
        // KIỂM TRA CUỐI CÙNG
        // ==========================================
        $finalResults = [];

        foreach ($criteriaMap as $id => $item) {

            if (!isset($resultMap[$id])) {
                throw new RuntimeException(
                    "AI vẫn chưa trả về kết quả cho tiêu chí ID: " .
                    $id .
                    ". Vui lòng kiểm tra lại phản hồi AI."
                );
            }

            $finalResults[] = $resultMap[$id];
        }

        // Tính điểm tổng hợp bằng công thức trọng số.
$score = $this->tinhDiemTongHop(
    $criteria,
    $resultMap
);

// Xác định mức năng lực theo điểm tổng hợp.
$competencyLevel = $this->xacDinhMucNangLuc($score);

return [
    'score' => $score,
    'competency_level' => $competencyLevel,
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

    /**
     * Chấm điểm tự động cho một bài nộp.
     */
    public function chamDiem($submissionId) {
        $submissionId = (int)$submissionId;

        if ($submissionId <= 0) {
            throw new InvalidArgumentException(
                "ID bài nộp không hợp lệ."
            );
        }

        $db = getDB();

        // 1. Lấy bài làm và thông tin câu hỏi.
        $stmt = $db->prepare("
            SELECT
                s.id AS submission_id,
                q.id AS question_id,
                s.answer_text,
                q.content AS question_content,
                q.topic,
                q.rubric
            FROM submissions s
            INNER JOIN questions q
                ON q.id = s.question_id
            WHERE s.id = ?
            LIMIT 1
        ");

        $stmt->execute([$submissionId]);
        $submission = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$submission) {
            throw new RuntimeException("Không tìm thấy bài nộp.");
        }

        if (trim((string)$submission['answer_text']) === '') {
            throw new RuntimeException(
                "Bài làm của học viên đang trống."
            );
        }

        // 2. Kiểm tra đánh giá đã tồn tại.
        $check = $db->prepare("
            SELECT *
            FROM evaluations
            WHERE submission_id = ?
            ORDER BY evaluated_at DESC, id DESC
            LIMIT 1
        ");

        $check->execute([$submissionId]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        // Không ghi đè điểm giảng viên đã chỉnh sửa.
        if (
            $existing &&
            (int)$existing['is_manual_edited'] === 1
        ) {
            return [
                'submission_id' => $submissionId,
                'score' => (float)$existing['score'],
                'competency_level' => $existing['competency_level'],
                'feedback' => $existing['feedback'],
                'message' => 'Kết quả đã được giảng viên chỉnh sửa, không ghi đè.'
            ];
        }

        // 3. Lấy tiêu chí và gọi AI.
        $criteria = $this->tool_layTieuChiDanhGia(
            $submission['question_id']
        );

        $result = $this->evaluate(
            $submission['question_content'],
            $submission['topic'],
            $submission['rubric'],
            $submission['answer_text'],
            $criteria
        );

        if (
            !isset(
                $result['score'],
                $result['competency_level'],
                $result['feedback']
            ) ||
            !is_numeric($result['score'])
        ) {
            throw new RuntimeException(
                "Kết quả AI không hợp lệ."
            );
        }

        $score = max(0, min(10, (float)$result['score']));
        $competencyLevel = $result['competency_level'];
        $feedback = $result['feedback'];

        // 4. Kiểm tra điểm chi tiết.
        $criteriaResults = $result['criteria_results'] ?? [];

        $criteriaMap = [];

        foreach ($criteria as $item) {
            $criteriaMap[(int)$item['criteria_id']] = $item;
        }

        $validatedCriteriaResults = [];

        foreach ($criteriaResults as $item) {
            $criteriaId = (int)($item['criteria_id'] ?? 0);

            if (!isset($criteriaMap[$criteriaId])) {
                continue;
            }

            if (
                !isset($item['score']) ||
                !is_numeric($item['score'])
            ) {
                continue;
            }

            $maxScore = (float)$criteriaMap[$criteriaId]['max_score'];
            $criteriaScore = (float)$item['score'];

            if (
                $criteriaScore < 0 ||
                $criteriaScore > $maxScore
            ) {
                continue;
            }

            $validatedCriteriaResults[$criteriaId] = [
                'score' => $criteriaScore,
                'feedback' => (string)($item['feedback'] ?? ''),
                'evidence' => (string)($item['evidence'] ?? '')
            ];
        }

        // Không lưu nếu thiếu bất kỳ tiêu chí nào.
        if (!empty($criteria)) {
            $expectedIds = array_map(
                'intval',
                array_column($criteria, 'criteria_id')
            );

            $actualIds = array_map(
                'intval',
                array_keys($validatedCriteriaResults)
            );

            $missingIds = array_diff($expectedIds, $actualIds);

            if (!empty($missingIds)) {
                throw new RuntimeException(
                    'AI trả về kết quả thiếu tiêu chí: ' .
                    implode(', ', $missingIds) .
                    '. Vui lòng thực hiện chấm lại.'
                );
            }
        }

        $rawResponse = json_encode(
            [
                'score' => $score,
                'competency_level' => $competencyLevel,
                'feedback' => $feedback,
                'criteria_results' => $validatedCriteriaResults
            ],
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($rawResponse === false) {
            throw new RuntimeException(
                "Không thể mã hóa kết quả AI."
            );
        }

        // 5. Lưu kết quả đánh giá và chi tiết trong cùng transaction.
        try {
            $db->beginTransaction();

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

                $evaluationId = (int)$existing['id'];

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

                $evaluationId = (int)$db->lastInsertId();
            }

            // Xóa chi tiết cũ nếu chấm lại.
            $deleteDetails = $db->prepare("
                DELETE FROM evaluation_details
                WHERE evaluation_id = ?
            ");

            $deleteDetails->execute([$evaluationId]);

            // Lưu chi tiết từng tiêu chí.
            $insertDetail = $db->prepare("
                INSERT INTO evaluation_details (
                    evaluation_id,
                    criteria_id,
                    score,
                    feedback,
                    evidence
                ) VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($validatedCriteriaResults as $criteriaId => $detail) {
                $insertDetail->execute([
                    $evaluationId,
                    $criteriaId,
                    $detail['score'],
                    $detail['feedback'],
                    $detail['evidence']
                ]);
            }

            $db->commit();

        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw new RuntimeException(
                'Không thể lưu kết quả đánh giá: ' . $e->getMessage(),
                0,
                $e
            );
        }

        // 6. Trả kết quả.
        return [
            'submission_id' => $submissionId,
            'evaluation_id' => $evaluationId,
            'score' => $score,
            'competency_level' => $competencyLevel,
            'feedback' => $feedback,
            'criteria_results' => $validatedCriteriaResults
        ];
    }
}
