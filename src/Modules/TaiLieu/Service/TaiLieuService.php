
<?php

require_once __DIR__ . '/../Repository/TaiLieuRepository.php';
require_once __DIR__ . '/TaiLieuPermissionService.php';
require_once __DIR__ . '/TaiLieuManagementService.php';
require_once __DIR__ . '/TaiLieuAttachmentService.php';

/**
 * Điều phối nghiệp vụ quản lý tài liệu.
 */
class TaiLieuService
{
    private TaiLieuRepository $repository;
    private TaiLieuPermissionService $permissionService;
    private TaiLieuManagementService $managementService;
    private TaiLieuAttachmentService $attachmentService;

    public function __construct()
    {
        $this->repository = new TaiLieuRepository();
        $this->permissionService = new TaiLieuPermissionService();
        $this->managementService = new TaiLieuManagementService();
        $this->attachmentService = new TaiLieuAttachmentService();
    }

    public function layBoMon(int $userId): array
    {
        $department = $this->repository->layBoMonNguoiDung($userId);

        return $this->permissionService->layDanhSachBoMon($department);
    }

    public function coQuyenQuanLyChuDe(
        array $user,
        array $topics,
        string $topic
    ): bool {
        return $this->permissionService->coQuyenQuanLyChuDe(
            $user,
            $topics,
            $topic
        );
    }

    public function coQuyenQuanLyTaiLieu(
        array $user,
        array $topics,
        array $material
    ): bool {
        return $this->permissionService->coQuyenQuanLyTaiLieu(
            $user,
            $topics,
            $material
        );
    }

    public function layDanhSach(array $user, array $topics): array
    {
        return $this->repository->layDanhSach(
            $topics,
            ($user['role'] ?? '') === 'admin'
        );
    }

    public function uploadMotTep(
        array $user,
        array $topics,
        string $topic,
        int $materialId,
        array $file
    ): int {
        return $this->managementService->uploadMotTep(
            $user,
            $topics,
            $topic,
            $materialId,
            $file
        );
    }

    public function capNhatTaiLieu(
        array $user,
        array $topics,
        int $id,
        string $topic,
        ?array $documents
    ): string {
        return $this->managementService->capNhatTaiLieu(
            $user,
            $topics,
            $id,
            $topic,
            $documents
        );
    }

    public function xoaTepDinhKem(
        array $user,
        array $topics,
        int $id,
        string $fileName
    ): string {
        return $this->attachmentService->xoaTepDinhKem(
            $user,
            $topics,
            $id,
            $fileName
        );
    }

    public function xoaTaiLieu(
    array $user,
    array $topics,
    int $id
): string {
    return $this->attachmentService->xoaTaiLieu(
        $user,
        $topics,
        $id
    );
}

}
