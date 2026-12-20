
<?php

require_once __DIR__ . '/../Repository/CongBoKetQuaRepository.php';

/**
 * Xử lý nghiệp vụ công bố kết quả bài kiểm tra.
 */
class CongBoKetQuaService
{
    private CongBoKetQuaRepository $repository;
    private PDO $db;

    public function __construct()
    {
        $this->repository = new CongBoKetQuaRepository();
        $this->db = $this->repository->getConnection();
    }

    /**
     * Kiểm tra giảng viên có quyền với chủ đề hay không.
     */
    private function coQuyenTheoChuDe(
        int $userId,
        string $topic
    ): bool {
        $department = $this->repository->layBoMonNguoiDung($userId);

        $departments = array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        );

        return !empty($departments)
            && in_array(trim($topic), $departments, true);
    }

    /**
     * Công bố kết quả của một bài kiểm tra.
     *
     * @return array{
     *     status: int,
     *     data: array
     * }
     */
    public function congBo(
        int $questionId,
        array $user
    ): array {
        if ($questionId <= 0) {
            return $this->thatBai(
                400,
                'ID bài kiểm tra không hợp lệ.'
            );
        }

        $question = $this->repository->timBaiKiemTra($questionId);

        if (!$question) {
            return $this->thatBai(
                404,
                'Không tìm thấy bài kiểm tra.'
            );
        }

        if (
            ($user['role'] ?? '') === 'teacher'
            && !$this->coQuyenTheoChuDe(
                (int)($user['id'] ?? 0),
                (string)$question['topic']
            )
        ) {
            return $this->thatBai(
                403,
                'Bạn không có quyền công bố kết quả của bài kiểm tra này.'
            );
        }

        try {
            $this->db->beginTransaction();

            // Khóa bài kiểm tra để tránh công bố đồng thời.
            $this->repository->khoaBaiKiemTra($questionId);

            // Lấy và khóa các bài nộp hợp lệ.
            $submissions = $this->repository->layBaiNopHopLe(
                $questionId
            );

            $pendingCount = 0;
            $validCount = 0;

            foreach ($submissions as $submission) {
                if (
                    $submission['evaluation_id'] === null
                    || $submission['score'] === null
                ) {
                    $pendingCount++;
                } else {
                    $validCount++;
                }
            }

            if ($pendingCount > 0) {
                $this->db->rollBack();

                return $this->thatBai(
                    400,
                    "Còn {$pendingCount} bài làm hợp lệ chưa được chấm. Vui lòng chấm đủ trước khi công bố."
                );
            }

            if ($validCount === 0) {
                $this->db->rollBack();

                return $this->thatBai(
                    400,
                    'Bài kiểm tra chưa có kết quả hợp lệ để công bố.'
                );
            }

            $publishedCount = $this->repository->congBoKetQua(
                $questionId
            );

            $this->db->commit();

            $message = $publishedCount > 0
                ? "Đã công bố kết quả cho {$publishedCount} bài làm."
                : 'Tất cả kết quả hợp lệ đã được công bố trước đó.';

            return [
                'status' => 200,
                'data' => [
                    'success' => true,
                    'message' => $message,
                    'valid_count' => $validCount,
                    'published_count' => $publishedCount
                ]
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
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
