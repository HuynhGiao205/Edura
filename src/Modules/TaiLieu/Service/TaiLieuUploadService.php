
<?php

require_once dirname(__DIR__, 3) . '/Helpers/XuLyFile.php';

/**
 * Xử lý upload và lưu trữ tệp tài liệu.
 */
class TaiLieuUploadService
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'txt'];

    private function layThuMucUpload(): string
    {
        return dirname(__DIR__, 4)
            . DIRECTORY_SEPARATOR
            . 'public'
            . DIRECTORY_SEPARATOR
            . 'uploads'
            . DIRECTORY_SEPARATOR;
    }

    private function taoThuMucUpload(): string
    {
        $directory = $this->layThuMucUpload();

        if (
            !is_dir($directory)
            && !mkdir($directory, 0755, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException(
                'Không thể tạo thư mục tải lên.'
            );
        }

        return $directory;
    }

    private function taoTenTep(string $originalName, string $prefix = ''): string
    {
        $safeName = preg_replace(
            '/[^a-zA-Z0-9._-]/',
            '',
            $originalName
        );

        if ($safeName === '') {
            $extension = strtolower(
                pathinfo($originalName, PATHINFO_EXTENSION)
            );

            $safeName = 'tai_lieu.' . $extension;
        }

        return time()
            . '_'
            . bin2hex(random_bytes(6))
            . $prefix
            . '_'
            . $safeName;
    }

    private function kiemTraDinhDang(string $originalName): string
    {
        $extension = strtolower(
            pathinfo($originalName, PATHINFO_EXTENSION)
        );

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException(
                'Chỉ chấp nhận file PDF, DOCX và TXT.'
            );
        }

        return $extension;
    }

    /**
     * Upload một tệp.
     */
    public function uploadMotTep(array $file): array
    {
        if (
            !isset($file['error'])
            || $file['error'] !== UPLOAD_ERR_OK
            || empty($file['tmp_name'])
        ) {
            throw new RuntimeException('Không tải được tệp lên.');
        }

        $originalName = basename((string)($file['name'] ?? ''));
        $extension = $this->kiemTraDinhDang($originalName);
        $directory = $this->taoThuMucUpload();

        $fileName = $this->taoTenTep($originalName);
        $fullPath = $directory . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            throw new RuntimeException(
                'Không thể lưu tệp lên máy chủ.'
            );
        }

        return [
            'file_name' => $fileName,
            'original_name' => $originalName,
            'full_path' => $fullPath,
            'content' => XuLyFile::extractUploadedText(
                $extension,
                $fullPath
            )
        ];
    }

    /**
     * Upload nhiều tệp theo cấu trúc $_FILES.
     */
    public function uploadNhieuTep(?array $documents): array
    {
        $uploadedFiles = [];
        $extractedText = '';

        if (
            $documents === null
            || !isset($documents['name'])
            || !is_array($documents['name'])
        ) {
            return [
                'files' => $uploadedFiles,
                'content' => $extractedText
            ];
        }

        $directory = $this->layThuMucUpload();

        foreach ($documents['name'] as $key => $name) {
            $error = $documents['error'][$key] ?? UPLOAD_ERR_NO_FILE;

            if ($error !== UPLOAD_ERR_OK) {
                continue;
            }

            $originalName = basename((string)$name);
            $extension = strtolower(
                pathinfo($originalName, PATHINFO_EXTENSION)
            );

            if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                continue;
            }

            $tmpName = $documents['tmp_name'][$key] ?? '';

            if ($tmpName === '') {
                continue;
            }

            if (!is_dir($directory)) {
                $this->taoThuMucUpload();
            }

            $fileName = $this->taoTenTep(
                $originalName,
                (string)$key
            );

            $fullPath = $directory . $fileName;

            if (!move_uploaded_file($tmpName, $fullPath)) {
                continue;
            }

            $uploadedFiles[] = $fileName;

            $extractedText .= "\n--- TỪ FILE: "
                . $originalName
                . " ---\n"
                . XuLyFile::extractUploadedText(
                    $extension,
                    $fullPath
                );
        }

        return [
            'files' => $uploadedFiles,
            'content' => $extractedText
        ];
    }

        public function tepTonTai(string $fileName): bool
    {
        $fullPath = $this->layThuMucUpload()
            . basename($fileName);

        return is_file($fullPath);
    }

    public function xoaTepVatLy(string $fileName): bool
    {
        $fullPath = $this->layThuMucUpload()
            . basename($fileName);

        if (!is_file($fullPath)) {
            return false;
        }

        return unlink($fullPath);
    }
}
