<?php

require_once __DIR__ . '/../Repository/SinhVienAdminRepository.php';

class SinhVienAdminService
{
    private SinhVienAdminRepository $repository;

    public function __construct()
    {
        $this->repository = new SinhVienAdminRepository();
    }

    public function layDanhSach(string $filter): array
    {
        $filter = in_array($filter, ['all', 'active', 'locked'], true)
            ? $filter
            : 'all';

        return [
            'filter' => $filter,
            'classes' => $this->repository->layDanhSachLop(),
            'students' => $this->repository->layDanhSachHocVien($filter)
        ];
    }

    public function capNhatLop(int $studentId, ?int $classId): void
    {
        if ($studentId <= 0 || ($classId !== null && $classId <= 0)) {
            throw new InvalidArgumentException('Thông tin sinh viên hoặc lớp không hợp lệ.');
        }

        $this->repository->capNhatLop($studentId, $classId);
    }

    public function khoaNhieu(array $ids): int
    {
        $ids = array_values(array_filter(
            array_map('intval', $ids),
            fn($id) => $id > 0
        ));

        if (!$ids) {
            return 0;
        }

        $this->repository->khoaNhieu($ids);
        return count($ids);
    }

    public function doiTrangThai(int $studentId): void
    {
        if ($studentId <= 0) {
            return;
        }

        $this->repository->doiTrangThai($studentId);
    }
}
