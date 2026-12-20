<?php

require_once __DIR__ . '/../Repository/BaiNopRepository.php';
require_once __DIR__ . '/../Repository/ThongKeBaiNopRepository.php';

/**
 * Điều phối nghiệp vụ bài nộp.
 */
class BaiNopService
{
    private BaiNopRepository $repository;
    private ThongKeBaiNopRepository $thongKeRepository;

    public function __construct()
    {
        $this->repository = new BaiNopRepository();
        $this->thongKeRepository = new ThongKeBaiNopRepository();
    }

    public function layChuDeGiangVien(int $userId): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('ID người dùng không hợp lệ.');
        }

        $department = $this->repository->layBoMonNguoiDung($userId);

        return array_values(array_filter(
            array_map('trim', preg_split('/[,;]/', $department))
        ));
    }

    public function layThongKeTheoChuDe(array $topics): array
    {
        return empty($topics)
            ? []
            : $this->thongKeRepository->layThongKeTheoChuDe($topics);
    }

    public function layDanhSachTheoChuDe(array $topics): array
    {
        return empty($topics)
            ? []
            : $this->thongKeRepository->layDanhSachTheoChuDe($topics);
    }

    public function layTatCa(): array
    {
        return $this->repository->layTatCa();
    }

    public function layCuaHocVien(int $userId): array
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('ID sinh viên không hợp lệ.');
        }

        return $this->repository->layCuaHocVien($userId);
    }

    public function taoMoi(
    int $userId,
    int $questionId,
    string $answer
): int {
    if ($userId <= 0 || $questionId <= 0) {
        throw new InvalidArgumentException('Thông tin bài nộp không hợp lệ.');
    }

    if (trim($answer) === '') {
        throw new InvalidArgumentException('Nội dung bài làm không được để trống.');
    }

    $question = $this->repository->layCauHoiTheoId($questionId);

    if (!$question) {
        throw new InvalidArgumentException('Không tìm thấy câu hỏi.');
    }

    $maxAttempts = max(1, (int)($question['max_attempts'] ?? 1));

    $usedAttempts = $this->repository->demSoLanNopHopLe(
        $userId,
        $questionId
    );

    if ($usedAttempts >= $maxAttempts) {
        throw new RuntimeException(
            'Bạn đã hết số lần được phép nộp bài kiểm tra này.'
        );
    }

    return $this->repository->taoMoi(
        $userId,
        $questionId,
        $answer
    );
}

    public function layCauHoiTheoId(int $questionId): ?array
{
    if ($questionId <= 0) {
        return null;
    }

    return $this->repository->layCauHoiTheoId($questionId);
}
}