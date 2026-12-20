
<?php

require_once __DIR__ . '/../Repository/LichSuChatRepository.php';

/**
 * Xử lý nghiệp vụ xem lịch sử chatbot.
 */
class LichSuChatService
{
    private LichSuChatRepository $repository;

    public function __construct()
    {
        $this->repository = new LichSuChatRepository();
    }

    public function layLichSu(int $submissionId, array $user): array
    {
        if ($submissionId <= 0) {
            return $this->thatBai(
                400,
                'ID bài nộp không hợp lệ.'
            );
        }

        $role = $user['role'] ?? '';

        if (!in_array($role, ['student', 'teacher', 'admin'], true)) {
            return $this->thatBai(
                403,
                'Bạn không có quyền truy cập.'
            );
        }

        $topics = [];

        if ($role === 'teacher') {
            $department = $this->repository->layBoMon(
                (int)($user['id'] ?? 0)
            );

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

        $submission = $this->repository->timBaiNop(
            $submissionId,
            $role,
            (int)($user['id'] ?? 0),
            $topics
        );

        if (!$submission) {
            return $this->thatBai(
                403,
                'Không tìm thấy bài nộp hoặc bạn không có quyền truy cập.'
            );
        }

        if (
            $role === 'student' &&
            (int)($submission['is_published'] ?? 0) !== 1
        ) {
            return $this->thatBai(
                403,
                'Kết quả chưa được giảng viên công bố. Bạn chưa thể xem lịch sử chatbot.'
            );
        }

        // Chỉ truy vấn lịch sử sau khi đã xác minh quyền.
        $history = $this->repository->layLichSu($submissionId);

        return [
            'status' => 200,
            'data' => [
                'success' => true,
                'history' => $history
            ]
        ];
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
