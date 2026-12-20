
<?php

require_once __DIR__ . '/../Repository/TaiLieuRepository.php';
require_once __DIR__ . '/TaiLieuUploadService.php';
require_once __DIR__ . '/TaiLieuPermissionService.php';
require_once dirname(__DIR__, 3) . '/Helpers/XuLyFile.php';

/**
 * Xử lý tệp đính kèm của tài liệu.
 */
class TaiLieuAttachmentService
{
    private TaiLieuRepository $repository;
    private TaiLieuUploadService $uploadService;
    private TaiLieuPermissionService $permissionService;

    public function __construct()
    {
        $this->repository = new TaiLieuRepository();
        $this->uploadService = new TaiLieuUploadService();
        $this->permissionService = new TaiLieuPermissionService();
    }

    /**
     * Gỡ tệp khỏi tài liệu và xử lý file vật lý.
     */
    public function xoaTepDinhKem(
        array $user,
        array $topics,
        int $id,
        string $fileName
    ): string {
        $fileName = basename(trim($fileName));

        if ($id <= 0 || $fileName === '') {
            return 'Thông tin tệp không hợp lệ!';
        }

        $material = $this->repository->timTheoId($id);

        if (!$material) {
            return 'Không tìm thấy tài liệu!';
        }

        if (!$this->permissionService->coQuyenQuanLyTaiLieu(
            $user,
            $topics,
            $material
        )) {
            return 'Bạn không có quyền xóa tệp này!';
        }

        $files = XuLyFile::getStoredFiles(
            $material['file_path'] ?? null
        );

        $found = false;
        $remainingFiles = [];

        foreach ($files as $file) {
            if (basename($file) === $fileName && !$found) {
                $found = true;
                continue;
            }

            $remainingFiles[] = $file;
        }

        if (!$found) {
            return 'Tệp không tồn tại trong tài liệu này!';
        }

        $newFilePath = !empty($remainingFiles)
            ? json_encode(
                array_values($remainingFiles),
                JSON_UNESCAPED_UNICODE
            )
            : null;

        $this->repository->capNhat(
            $id,
            (string)($material['content'] ?? ''),
            $newFilePath,
            (string)$material['topic']
        );

        if (!$this->uploadService->tepTonTai($fileName)) {
            return 'Đã gỡ tệp khỏi tài liệu thành công!';
        }

        return $this->uploadService->xoaTepVatLy($fileName)
            ? 'Đã xóa tệp đính kèm thành công!'
            : 'Đã gỡ tệp khỏi tài liệu nhưng chưa xóa được file trên máy chủ.';
    }
        /**
     * Xóa một tài liệu theo ID.
     */
    public function xoaTaiLieu(
        array $user,
        array $topics,
        int $id
    ): string {
        if ($id <= 0) {
            return 'Thông tin tài liệu không hợp lệ!';
        }

        $material = $this->repository->timTheoId($id);

        if (!$material) {
            return 'Không tìm thấy tài liệu!';
        }

        if (($material['source_type'] ?? '') !== 'document') {
            return 'Không thể xóa loại dữ liệu này!';
        }

        if (!$this->permissionService->coQuyenQuanLyTaiLieu(
            $user,
            $topics,
            $material
        )) {
            return 'Bạn không có quyền xóa tài liệu này!';
        }

        $files = XuLyFile::getStoredFiles(
            $material['file_path'] ?? null
        );

        $db = $this->repository->getConnection();

        $stmt = $db->prepare("
            DELETE FROM learning_materials
            WHERE id = ? AND source_type = 'document'
        ");

        $stmt->execute([$id]);

        if ($stmt->rowCount() !== 1) {
            return 'Không thể xóa tài liệu!';
        }

        foreach ($files as $file) {
            $fileName = basename($file);

            if (
                $fileName !== ''
                && !$this->repository->tepDangDuocSuDung($fileName)
            ) {
                $this->uploadService->xoaTepVatLy($fileName);
            }
        }

        return 'Đã xóa tài liệu thành công!';
    }
}
