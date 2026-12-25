
<?php

require_once __DIR__ . '/../Repository/CauHoiRepository.php';
require_once __DIR__ . '/NhapCauHoiPhanTichService.php';

class CauHoiService
{
    private CauHoiRepository $repository;

    public function __construct()
    {
        $this->repository = new CauHoiRepository();
    }

    public function layDanhSachChuDe(): array
    {
        return $this->repository->layDanhSachChuDe();
    }

    public function layTatCa(): array
    {
        return $this->repository->layTatCa();
    }

    public function layChuyenMonNguoiDung(int $userId): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('ID người dùng không hợp lệ.');
        }

        $department = $this->repository->layChuyenMonNguoiDung($userId);

        return array_values(array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        ));
    }

    public function layTheoChuDe(array $topics): array
    {
        $topics = array_values(array_filter(array_map('trim', $topics)));

        return $this->repository->layTheoChuDe($topics);
    }

    public function timTheoId(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID câu hỏi không hợp lệ.');
        }

        return $this->repository->timTheoId($id);
    }

    /**
     * Kiểm tra người dùng có quyền thao tác với chủ đề hay không.
     */
    private function kiemTraQuyenChuDe(string $topic, array $user): bool
    {
        $role = $user['role'] ?? '';

        if ($role === 'admin') {
            return true;
        }

        if ($role !== 'teacher' || (int)($user['id'] ?? 0) <= 0) {
            return false;
        }

        $topics = $this->layChuyenMonNguoiDung((int)$user['id']);

        return in_array(trim($topic), $topics, true);
    }

    private function yeuCauQuyenChuDe(string $topic, array $user): void
    {
        if (!$this->kiemTraQuyenChuDe($topic, $user)) {
            throw new RuntimeException(
                'Bạn không có quyền thao tác với chủ đề này.'
            );
        }
    }

    public function taoMoi(array $data, array $user): int
    {
        if (
            !isset($data['content']) ||
            trim((string)$data['content']) === ''
        ) {
            throw new InvalidArgumentException(
                'Nội dung câu hỏi không được để trống.'
            );
        }

        $topic = trim((string)($data['topic'] ?? ''));

        if ($topic === '') {
            throw new InvalidArgumentException('Chủ đề không được để trống.');
        }

        $this->yeuCauQuyenChuDe($topic, $user);

        if (
            isset($data['difficulty']) &&
            (!is_numeric($data['difficulty']) ||
                (int)$data['difficulty'] < 1 ||
                (int)$data['difficulty'] > 5)
        ) {
            throw new InvalidArgumentException('Độ khó câu hỏi không hợp lệ.');
        }

        $data['topic'] = $topic;
        $data['created_by'] = (int)($user['id'] ?? 0);

        return $this->repository->taoMoi($data);
    }

    public function capNhat(int $id, array $data, array $user): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID câu hỏi không hợp lệ.');
        }

        $question = $this->repository->timTheoId($id);

        if (!$question) {
            throw new RuntimeException('Không tìm thấy câu hỏi.');
        }

        // Kiểm tra quyền với chủ đề hiện tại.
        $this->yeuCauQuyenChuDe(
            (string)$question['topic'],
            $user
        );

        $requiredFields = [
            'content', 'type', 'topic', 'difficulty', 'rubric', 'deadline'
        ];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $data)) {
                throw new InvalidArgumentException(
                    'Thiếu dữ liệu cập nhật: ' . $field
                );
            }
        }

        if (trim((string)$data['content']) === '') {
            throw new InvalidArgumentException(
                'Nội dung câu hỏi không được để trống.'
            );
        }

        // Kiểm tra cả chủ đề mới để tránh chuyển sang chuyên môn khác.
        $data['topic'] = trim((string)$data['topic']);

        if ($data['topic'] === '') {
            throw new InvalidArgumentException('Chủ đề không được để trống.');
        }

        $this->yeuCauQuyenChuDe($data['topic'], $user);

        $this->repository->capNhat($id, $data);
    }


public function luuDanhSachNhap(
    array $submittedQuestions,
    array $selected,
    array $user
): array {
    $userId = (int)($user['id'] ?? 0);

    if ($userId <= 0 || !in_array(
        $user['role'] ?? '',
        ['teacher', 'admin'],
        true
    )) {
        throw new InvalidArgumentException('Người dùng không hợp lệ.');
    }

    $candidates = [];
    $rejectedCount = 0;

    // Lọc dữ liệu rỗng và câu hỏi ngoài chuyên môn trước.
    foreach ($selected as $index) {
        if (
            !ctype_digit((string)$index) ||
            !isset($submittedQuestions[$index]) ||
            !is_array($submittedQuestions[$index])
        ) {
            $rejectedCount++;
            continue;
        }

        $item = $submittedQuestions[$index];

        $content = trim((string)($item['content'] ?? ''));
        $topic = trim((string)($item['topic'] ?? ''));

        if ($content === '' || $topic === '') {
            $rejectedCount++;
            continue;
        }

        if (!$this->kiemTraQuyenChuDe($topic, $user)) {
            $rejectedCount++;
            continue;
        }

        $candidates[(int)$index] = $item;
    }

    if (!$candidates) {
        throw new RuntimeException(
            'Không có câu hỏi hợp lệ thuộc chuyên môn của bạn.'
        );
    }

    // Kiểm tra sự phù hợp giữa nội dung và chủ đề bằng AI.
    try {
        $analyzer = new NhapCauHoiPhanTichService();
        $validations = $analyzer->validateQuestionTopics($candidates);
    } catch (Throwable $e) {
        throw new RuntimeException(
            'Không thể kiểm tra chủ đề câu hỏi bằng AI. ' .
            'Vui lòng thử lại. Chi tiết: ' . $e->getMessage(),
            0,
            $e
        );
    }

    $approved = [];

    foreach ($candidates as $index => $item) {
        if (
            !isset($validations[$index]) ||
            !isset($validations[$index]['valid']) ||
            $validations[$index]['valid'] !== true
        ) {
            $rejectedCount++;
            continue;
        }

        $approved[$index] = $item;
    }

    if (!$approved) {
        throw new RuntimeException(
            'Không có câu hỏi phù hợp với chủ đề đã chọn. ' .
            'Vui lòng kiểm tra lại nội dung và chủ đề.'
        );
    }

    $db = getDB();
    $savedCount = 0;

    try {
        $db->beginTransaction();

        foreach ($approved as $item) {
            $type = mb_strtolower(
                trim((string)($item['type'] ?? '')),
                'UTF-8'
            );

            $typeMap = [
                'essay' => 'essay',
                'tuluan' => 'essay',
                'tự luận' => 'essay',
                'code' => 'code',
                'laptrinh' => 'code',
                'lập trình' => 'code',
                'multiple_choice' => 'multiple_choice',
                'multiplechoice' => 'multiple_choice',
                'tracnghiem' => 'multiple_choice',
                'trắc nghiệm' => 'multiple_choice',
            ];

            $type = $typeMap[$type] ?? 'essay';

            $difficulty = max(
                1,
                min(5, (int)($item['difficulty'] ?? 3))
            );

            $this->repository->taoMoi([
                'content' => trim((string)$item['content']),
                'type' => $type,
                'topic' => trim((string)$item['topic']),
                'difficulty' => $difficulty,
                'rubric' => trim((string)($item['rubric'] ?? '')),
                'created_by' => $userId,
                'attachment' => null,
                'options' => null,
                'correct_answer' => null,
                'deadline' => null,
                'duration' => null,
            ]);

            $savedCount++;
        }

        $db->commit();

        return [
            'saved' => $savedCount,
            'rejected' => $rejectedCount,
        ];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $e;
    }
}


    public function anCauHoi(int $id, array $user): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID câu hỏi không hợp lệ.');
        }

        $question = $this->repository->timTheoId($id);

        if (!$question) {
            throw new RuntimeException('Không tìm thấy câu hỏi.');
        }

        $this->yeuCauQuyenChuDe(
            (string)$question['topic'],
            $user
        );

        $this->repository->anCauHoi($id);
    }

    public function layChuDeCauHoi(): array
    {
        return $this->repository->layChuDeCauHoi();
    }

    public function kiemTraSinhVienDuocLamBai(
    int $questionId,
    int $studentId
): bool {
    return $this->repository->kiemTraSinhVienDuocLamBai(
        $questionId,
        $studentId
    );
}

public function layDanhSachChoSinhVien(int $studentId): array
{
    return $this->repository->layDanhSachChoSinhVien($studentId);
}

}
