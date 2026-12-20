<?php

require_once __DIR__ . '/../Repository/ThongKeAdminRepository.php';

class ThongKeAdminService
{
    private ThongKeAdminRepository $repository;

    public function __construct()
    {
        $this->repository = new ThongKeAdminRepository();
    }

    public function layThongKe(): array
    {
        return $this->repository->layThongKe();
    }
}
