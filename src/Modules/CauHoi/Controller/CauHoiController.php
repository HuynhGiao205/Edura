
<?php

require_once __DIR__ . '/../Service/CauHoiService.php';

class CauHoiController
{
    private CauHoiService $service;

    public function __construct()
    {
        $this->service = new CauHoiService();
    }

    public function layDanhSachChuDe(): array
    {
        return $this->service->layDanhSachChuDe();
    }

    public function layTatCa(): array
    {
        return $this->service->layTatCa();
    }

    public function layChuyenMonNguoiDung(int $userId): array
    {
        return $this->service->layChuyenMonNguoiDung($userId);
    }

    public function layTheoChuDe(array $topics): array
    {
        return $this->service->layTheoChuDe($topics);
    }

    public function timTheoId(int $id): ?array
    {
        return $this->service->timTheoId($id);
    }

    public function taoMoi(array $data, array $user): int
    {
        return $this->service->taoMoi($data, $user);
    }

    public function capNhat(int $id, array $data, array $user): void
    {
        $this->service->capNhat($id, $data, $user);
    }

    public function luuDanhSachNhap(
        array $submittedQuestions,
        array $selected,
        array $user
    ): array {
        return $this->service->luuDanhSachNhap(
            $submittedQuestions,
            $selected,
            $user
        );
    }

    public function anCauHoi(int $id, array $user): void
    {
        $this->service->anCauHoi($id, $user);
    }

    public function layChuDeCauHoi(): array
    {
        return $this->service->layChuDeCauHoi();
    }

    public function kiemTraSinhVienDuocLamBai(
    int $questionId,
    int $studentId
): bool {
    return $this->service->kiemTraSinhVienDuocLamBai(
        $questionId,
        $studentId
    );
}

public function layDanhSachChoSinhVien(int $studentId): array
{
    return $this->service->layDanhSachChoSinhVien($studentId);
}
}
