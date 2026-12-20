
<?php

require_once __DIR__ . '/../Service/BaiNopService.php';

/**
 * Điều phối yêu cầu liên quan đến bài nộp.
 */
class BaiNopController
{
    private BaiNopService $service;

    public function __construct()
    {
        $this->service = new BaiNopService();
    }

    public function layChuDeGiangVien(int $userId): array
    {
        return $this->service->layChuDeGiangVien($userId);
    }

    public function layThongKeTheoChuDe(array $topics): array
    {
        return $this->service->layThongKeTheoChuDe($topics);
    }

    public function layDanhSachTheoChuDe(array $topics): array
    {
        return $this->service->layDanhSachTheoChuDe($topics);
    }

    public function layTatCa(): array
    {
        return $this->service->layTatCa();
    }

    public function layCuaHocVien(int $userId): array
    {
        return $this->service->layCuaHocVien($userId);
    }

    public function taoMoi(
        int $userId,
        int $questionId,
        string $answer
    ): int {
        return $this->service->taoMoi(
            $userId,
            $questionId,
            $answer
        );
    }

    public function layCauHoiTheoId(int $questionId): ?array
    {
        return $this->service->layCauHoiTheoId($questionId);
    }
}
