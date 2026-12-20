
<?php

require_once __DIR__ . '/TrichXuatNoiDung.php';

/**
 * Tiện ích xử lý tệp tài liệu Edura.
 */
class XuLyFile
{
    public static function getOriginalFileName(string $storedName): string
    {
        $name = preg_replace('/^\d{10}_/', '', $storedName);
        $name = preg_replace('/^\d+_/', '', $name);

        return $name !== '' ? $name : $storedName;
    }

    public static function shortenFileName(
        string $filename,
        int $maxLen = 40
    ): string {
        if (mb_strlen($filename, 'UTF-8') <= $maxLen) {
            return $filename;
        }

        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $extPart = $ext !== '' ? '.' . $ext : '';
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $baseLen = $maxLen - mb_strlen($extPart, 'UTF-8') - 3;

        if ($baseLen < 5) {
            return mb_substr(
                $filename,
                0,
                max(1, $maxLen - 3),
                'UTF-8'
            ) . '...';
        }

        return mb_substr($base, 0, $baseLen, 'UTF-8')
            . '...'
            . $extPart;
    }

    public static function displayFileName(
        string $storedName,
        int $maxLen = 40
    ): string {
        return htmlspecialchars(
            self::shortenFileName(
                self::getOriginalFileName($storedName),
                $maxLen
            ),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    public static function escape($value): string
    {
        return htmlspecialchars(
            (string)$value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    public static function getStoredFiles($filePath): array
    {
        if (empty($filePath)) {
            return [];
        }

        $files = json_decode((string)$filePath, true);

        if (!is_array($files)) {
            $files = [$filePath];
        }

        return array_values(array_filter(
            $files,
            static function ($file) {
                return is_string($file) && trim($file) !== '';
            }
        ));
    }

    public static function extractPdfText(string $filePath): string
    {
        return TrichXuatNoiDung::tuPdf($filePath);
    }

    public static function extractDocxText(string $filePath): string
    {
        return TrichXuatNoiDung::tuDocx($filePath);
    }

    public static function extractTxtText(string $filePath): string
    {
        return TrichXuatNoiDung::tuTxt($filePath);
    }

    public static function extractUploadedText(
        string $extension,
        string $fullPath
    ): string {
        return TrichXuatNoiDung::tuTep($extension, $fullPath);
    }
}
