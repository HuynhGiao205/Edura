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

        if (
            $user['role'] === 'student' &&
            (int)$data['user_id'] !== (int)$user['id']
        ) {
            return ['error' => 'Bạn không có quyền xem bài làm này.'];
        }

        if (
            stripos((string)($data['answer_text'] ?? ''), 'BÀI THI BỊ HỦY') !== false
        ) {
            return ['error' => 'Bài làm này đã bị hủy, không thể xem kết quả.'];
        }

        $hasEvaluation = $data['score'] !== null;

        $isPublished = (
            $hasEvaluation &&
            (int)($data['is_published'] ?? 0) === 1
        );

        return compact('data', 'hasEvaluation', 'isPublished');
    }
}