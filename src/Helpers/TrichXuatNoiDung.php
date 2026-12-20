
<?php

/**
 * Trích xuất nội dung văn bản từ các định dạng tài liệu.
 */
class TrichXuatNoiDung
{
    private const MAX_TEXT_LENGTH = 10000;

    private static function gioiHanNoiDung(string $text): string
    {
        if (mb_strlen($text, 'UTF-8') > self::MAX_TEXT_LENGTH) {
            return mb_substr(
                $text,
                0,
                self::MAX_TEXT_LENGTH,
                'UTF-8'
            ) . "...[Cắt bớt]";
        }

        return $text;
    }

    public static function tuPdf(string $filePath): string
    {
        require_once __DIR__ . '/PdfParserAutoload.php';

        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($filePath);

            return self::gioiHanNoiDung($pdf->getText());
        } catch (Throwable $e) {
            return '';
        }
    }

    public static function tuDocx(string $filePath): string
    {
        if (!class_exists('ZipArchive')) {
            return '';
        }

        $zip = new ZipArchive();

        if ($zip->open($filePath) !== true) {
            return '';
        }

        $content = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($content === false) {
            return '';
        }

        $content = str_replace('</w:p>', "\r\n", $content);

        $text = html_entity_decode(
            strip_tags($content),
            ENT_QUOTES | ENT_XML1,
            'UTF-8'
        );

        return self::gioiHanNoiDung($text);
    }

    public static function tuTxt(string $filePath): string
    {
        $text = file_get_contents($filePath);

        return $text === false
            ? ''
            : self::gioiHanNoiDung($text);
    }

    public static function tuTep(
        string $extension,
        string $filePath
    ): string {
        switch (strtolower($extension)) {
            case 'pdf':
                return self::tuPdf($filePath);

            case 'docx':
                return self::tuDocx($filePath);

            case 'txt':
                return self::tuTxt($filePath);

            default:
                return '';
        }
    }
}
