
<?php

require_once __DIR__ . '/../Repository/SuaDiemRepository.php';

/**
 * Xử lý nghiệp vụ chỉnh sửa kết quả đánh giá.
 */
class SuaDiemService
{
    private SuaDiemRepository $repository;

    private array $allowedLevels = [
        'Yếu',
        'Trung bình',
        'Khá',
        'Giỏi',
        'Xuất sắc'
    ];

    public function __construct()
    {
        $this->repository = new SuaDiemRepository();
    }

    public function capNhat(int $evalId, array $input, array $user): array
    {
        $scoreInput = $input['score'] ?? null;
        $feedback = trim((string)($input['feedback'] ?? ''));

        $competencyLevel = trim(
            (string)($input['competency_level'] ?? '')
        );

        if (
            $evalId <= 0 ||
            $scoreInput === null ||
            !is_numeric($scoreInput)
        ) {
            return $this->thatBai(
                400,
                'Dữ liệu cập nhật không hợp lệ.'
            );
        }

        $score = (float)$scoreInput;

        if (
            !is_finite($score) ||
            $score < 0 ||
            $score > 10
        ) {
            return $this->thatBai(
                400,
                'Điểm phải nằm trong khoảng từ 0 đến 10.'
            );
        }

        $competencyLevel = $this->xepLoai($score);

        if (
            $competencyLevel !== '' &&
            !in_array($competencyLevel, $this->allowedLevels, true)
        ) {
            return $this->thatBai(
                400,
                'Mức năng lực không hợp lệ.'
            );
        }

        $evaluation = $this->repository->timKetQua($evalId);

        if (!$evaluation) {
            return $this->thatBai(
                404,
                'Không tìm thấy kết quả đánh giá.'
            );
        }

        if ((int)$evaluation['is_published'] === 1) {
            return $this->thatBai(
                403,
                'Kết quả đã được công bố. Không thể sửa điểm.'
            );
        }

        if (
            ($user['role'] ?? '') === 'teacher' &&
            !$this->coQuyenTheoChuDe(
                (int)($user['id'] ?? 0),
                (string)$evaluation['topic']
            )
        ) {
            return $this->thatBai(
                403,
                'Bạn không có quyền sửa điểm bài nộp ngoài chuyên môn.'
            );
        }

        $this->repository->capNhatDiem(
            $evalId,
            $score,
            $feedback,
            $competencyLevel
        );

        $updatedData = $this->repository->layKetQuaSauCapNhat($evalId);

        if (!$updatedData) {
            throw new RuntimeException(
                'Không thể xác nhận kết quả sau khi cập nhật.'
            );
        }

        return [
            'status' => 200,
            'data' => [
                'success' => true,
                'message' => 'Cập nhật điểm thành công.',
                'data' => [
                    'eval_id' => (int)$updatedData['id'],
                    'submission_id' => (int)$updatedData['submission_id'],
                    'score' => (float)$updatedData['score'],
                    'feedback' => $updatedData['feedback'],
                    'competency_level' => $updatedData['competency_level'],
                    'is_manual_edited' => (int)$updatedData['is_manual_edited']
                ]
            ]
        ];
    }

    private function xepLoai(float $score): string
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

    private function coQuyenTheoChuDe(int $userId, string $topic): bool
    {
        $department = $this->repository->layBoMon($userId);

        $topics = array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        );

        return !empty($topics) &&
            in_array(trim($topic), $topics, true);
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
