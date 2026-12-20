
<?php

require_once __DIR__ . '/../Repository/BangXepHangRepository.php';

/**
 * Xử lý nghiệp vụ bảng xếp hạng.
 */
class BangXepHangService
{
    private BangXepHangRepository $repository;

    public function __construct()
    {
        $this->repository = new BangXepHangRepository();
    }

    public function layTopHocVien(): array
    {
        return $this->repository->layTopHocVien(10);
    }
}
