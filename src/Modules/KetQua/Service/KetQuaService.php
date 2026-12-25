
<?php

require_once __DIR__ . '/../Repository/KetQuaRepository.php';

class KetQuaService
{
    private KetQuaRepository $repo;

    public function __construct()
    {
        $this->repo = new KetQuaRepository();
    }

    public function layKetQua(int $submissionId, array $user): array
    {
        if ($submissionId <= 0) {
            return ['error' => 'ID bài làm không hợp lệ.'];
        }

        $data = $this->repo->layChiTiet($submissionId);

        if (!$data) {
            return ['error' => 'Không tìm thấy bài làm.'];
        }

        // Kiểm tra quyền xem bài làm của sinh viên.
        if (
            ($user['role'] ?? '') === 'student' &&
            (int)$data['user_id'] !== (int)$user['id']
        ) {
            return ['error' => 'Bạn không có quyền xem bài làm này.'];
        }

        // Nhận diện bài thi đã bị hủy.
        $answerText = (string)($data['answer_text'] ?? '');

        $isCancelled = (
            stripos($answerText, 'BÀI THI BỊ HỦY') !== false
        );

        // Xóa dấu đánh dấu hủy khỏi phần nội dung bài làm khi hiển thị.
        $data['answer_text'] = trim(
            preg_replace(
                '/\s*\[BÀI THI BỊ HỦY[^\]]*\]\s*/iu',
                "\n",
                $answerText
            )
        );

        $hasEvaluation = $data['score'] !== null;

        $isPublished = (
            $hasEvaluation &&
            (int)($data['is_published'] ?? 0) === 1
        );

        return [
            'data' => $data,
            'hasEvaluation' => $hasEvaluation,
            'isPublished' => $isPublished,
            'isCancelled' => $isCancelled
        ];
    }
}
