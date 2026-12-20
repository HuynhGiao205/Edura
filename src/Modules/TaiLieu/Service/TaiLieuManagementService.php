
<?php

require_once __DIR__ . '/../Repository/TaiLieuRepository.php';
require_once __DIR__ . '/TaiLieuUploadService.php';
require_once __DIR__ . '/TaiLieuPermissionService.php';
require_once dirname(__DIR__, 3) . '/Helpers/XuLyFile.php';

/**
 * Xử lý thêm và cập nhật tài liệu.
 */
class TaiLieuManagementService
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

    private function kiemTraQuyenChuDe(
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

    private function kiemTraQuyenTaiLieu(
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

    /**
     * Upload một tệp và thêm vào tài liệu.
     */
    public function uploadMotTep(
        array $user,
        array $topics,
        string $topic,
        int $materialId,
        array $file
    ): int {
        $topic = trim($topic);

        if ($topic === '') {
            throw new InvalidArgumentException(
                'Vui lòng chọn chủ đề (môn học).'
            );
        }

        if (!$this->kiemTraQuyenChuDe($user, $topics, $topic)) {
            throw new RuntimeException(
                'Bạn không có quyền thêm tài liệu cho chủ đề này.'
            );
        }

        $uploaded = $this->uploadService->uploadMotTep($file);

        try {
            $title = pathinfo(
                $uploaded['original_name'],
                PATHINFO_FILENAME
            );

            $content = "NỘI DUNG TRÍCH XUẤT:\n"
                . $uploaded['content'];

            if ($materialId === 0) {
                return $this->repository->taoMoi(
                    $title,
                    $content,
                    json_encode(
                        [$uploaded['file_name']],
                        JSON_UNESCAPED_UNICODE
                    ),
                    $topic
                );
            }

            $material = $this->repository->timTheoId($materialId);

            if (!$material) {
                throw new RuntimeException(
                    'Không tìm thấy tài liệu.'
                );
            }

            if ((string)$material['topic'] !== $topic) {
                throw new RuntimeException(
                    'Chủ đề của tài liệu không khớp.'
                );
            }

            if (!$this->kiemTraQuyenTaiLieu($user, $topics, $material)) {
                throw new RuntimeException(
                    'Bạn không có quyền chỉnh sửa tài liệu này.'
                );
            }

            $oldFiles = XuLyFile::getStoredFiles(
                $material['file_path'] ?? null
            );

            $oldFiles[] = $uploaded['file_name'];

            $newContent = (string)($material['content'] ?? '')
                . "\n\n--- TỪ FILE MỚI: "
                . $uploaded['original_name']
                . " ---\n"
                . $uploaded['content'];

            $this->repository->capNhatNoiDungVaTep(
                $materialId,
                $newContent,
                json_encode(
                    array_values($oldFiles),
                    JSON_UNESCAPED_UNICODE
                )
            );

            return $materialId;
        } catch (Throwable $e) {
            $this->uploadService->xoaTepVatLy(
                $uploaded['file_name']
            );

            throw $e;
        }
    }

    /**
     * Cập nhật tài liệu và thay danh sách tệp nếu có tệp mới.
     */
    public function capNhatTaiLieu(
        array $user,
        array $topics,
        int $id,
        string $topic,
        ?array $documents
    ): string {
        if ($id <= 0) {
            return 'Thông tin tài liệu không hợp lệ!';
        }

        $material = $this->repository->timTheoId($id);

        if (!$material) {
            return 'Không tìm thấy tài liệu!';
        }

        if (!$this->kiemTraQuyenTaiLieu($user, $topics, $material)) {
            return 'Bạn không có quyền sửa tài liệu này!';
        }

        $topic = trim($topic);

        if ($topic === '') {
            return 'Vui lòng chọn chủ đề!';
        }

        if (!$this->kiemTraQuyenChuDe($user, $topics, $topic)) {
            return 'Bạn không có quyền chuyển tài liệu sang chủ đề này!';
        }

        $content = (string)($material['content'] ?? '');
        $filePathJson = $material['file_path'] ?? null;

        try {
            $uploadResult = $this->uploadService->uploadNhieuTep(
                $documents
            );

            if (!empty($uploadResult['files'])) {
                $filePathJson = json_encode(
                    $uploadResult['files'],
                    JSON_UNESCAPED_UNICODE
                );

                if ($uploadResult['content'] !== '') {
                    $content = "NỘI DUNG TRÍCH XUẤT TỪ CÁC FILE MỚI:\n"
                        . $uploadResult['content'];
                }
            }

            $this->repository->capNhat(
                $id,
                $content,
                $filePathJson,
                $topic
            );

            return 'Đã cập nhật tài liệu thành công!';
        } catch (Throwable $e) {
            foreach ($uploadResult['files'] ?? [] as $fileName) {
                $this->uploadService->xoaTepVatLy($fileName);
            }

            throw $e;
        }
    }
    /**
 * Xóa toàn bộ tài liệu thuộc chủ đề được phép quản lý.
 */

}
