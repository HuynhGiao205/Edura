<?php

require_once __DIR__ . '/../Repository/GiangVienAdminRepository.php';

class GiangVienAdminService
{
    private GiangVienAdminRepository $repository;

    public function __construct()
    {
        $this->repository = new GiangVienAdminRepository();
    }

    public function layDanhSach(): array
    {
        return $this->repository->layDanhSach();
    }

    public function doiTrangThai(int $userId): void
    {
        if ($userId > 0) {
            $this->repository->doiTrangThai($userId);
        }
    }

    public function capNhatChuyenMon(int $userId, string $department): void
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('ID giảng viên không hợp lệ.');
        }

        $this->repository->capNhatChuyenMon($userId, trim($department));
    }

    public function themGiangVien(
    string $username,
    string $fullName,
    string $department = ''
): void {
    $username = trim($username);
    $fullName = trim($fullName);
    $department = trim($department);

    if ($username === '' || $fullName === '') {
        throw new InvalidArgumentException(
            'Vui lòng nhập tên đăng nhập và họ tên.'
        );
    }

    if (strlen($username) > 50) {
        throw new InvalidArgumentException(
            'Tên đăng nhập tối đa 50 ký tự.'
        );
    }

    if (mb_strlen($fullName, 'UTF-8') > 100) {
        throw new InvalidArgumentException(
            'Họ tên tối đa 100 ký tự.'
        );
    }

    if ($this->repository->kiemTraUsername($username)) {
        throw new InvalidArgumentException(
            'Tên đăng nhập đã tồn tại.'
        );
    }

    $this->repository->themGiangVien(
        $username,
        $fullName,
        $department
    );
}
}