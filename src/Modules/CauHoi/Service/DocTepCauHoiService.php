<?php

class DocTepCauHoiService
{
    public function readPdf(string $filePath): string
    {
        require_once dirname(__DIR__, 4) . '/src/Helpers/PdfParserAutoload.php';

        $parser = new \Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);

        return trim($pdf->getText());
    }

    public function readDocx(string $filePath): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP chưa bật ZipArchive.');
        }

        $zip = new ZipArchive();

        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Không thể mở tệp DOCX.');
        }

        $xmlContent = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xmlContent === false) {
            throw new RuntimeException('Không tìm thấy nội dung văn bản trong DOCX.');
        }

        $dom = new DOMDocument();

        if (!$dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOBLANKS)) {
            throw new RuntimeException('Không đọc được cấu trúc DOCX.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace(
            'w',
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main'
        );

        $paragraphs = [];

        foreach ($xpath->query('//w:body/w:p') as $paragraph) {
            $parts = [];

            foreach ($xpath->query('.//w:t', $paragraph) as $textNode) {
                $parts[] = $textNode->nodeValue;
            }

            $line = trim(implode('', $parts));

            if ($line !== '') {
                $paragraphs[] = $line;
            }
        }

        return implode("\n", $paragraphs);
    }

    public function readXlsx(string $filePath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP chưa bật ZipArchive.');
        }

        $zip = new ZipArchive();

        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Không thể mở tệp Excel.');
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        if ($sheetXml === false) {
            $zip->close();
            throw new RuntimeException('Không tìm thấy trang tính Excel đầu tiên.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');

        if ($sharedXml !== false) {
            $shared = simplexml_load_string(
                $sharedXml,
                'SimpleXMLElement',
                LIBXML_NONET | LIBXML_NOCDATA
            );

            if ($shared !== false) {
                $shared->registerXPathNamespace(
                    'a',
                    'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
                );

                foreach ($shared->xpath('//a:si') ?: [] as $item) {
                    $parts = [];

                    foreach ($item->xpath('.//a:t') ?: [] as $text) {
                        $parts[] = (string)$text;
                    }

                    $sharedStrings[] = implode('', $parts);
                }
            }
        }

        $sheet = simplexml_load_string(
            $sheetXml,
            'SimpleXMLElement',
            LIBXML_NONET | LIBXML_NOCDATA
        );

        $zip->close();

        if ($sheet === false) {
            throw new RuntimeException('Không đọc được dữ liệu trang tính Excel.');
        }

        $sheet->registerXPathNamespace(
            'a',
            'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
        );

        $rows = [];

        foreach ($sheet->xpath('//a:sheetData/a:row') ?: [] as $row) {
            $values = [];

            foreach ($row->c as $cell) {
                $attributes = $cell->attributes();
                $reference = (string)($attributes['r'] ?? '');
                $type = (string)($attributes['t'] ?? '');

                $columnIndex = NhapCauHoiHelper::excelColumnIndex($reference);
                $value = '';

                if ($type === 's') {
                    $sharedIndex = (int)($cell->v ?? -1);
                    $value = $sharedStrings[$sharedIndex] ?? '';
                } elseif ($type === 'inlineStr') {
                    $parts = [];

                    foreach ($cell->xpath('.//a:t') ?: [] as $text) {
                        $parts[] = (string)$text;
                    }

                    $value = implode('', $parts);
                } else {
                    $value = (string)($cell->v ?? '');
                }

                $values[$columnIndex] = trim($value);
            }

            if ($values) {
                $maxIndex = max(array_keys($values));
                $normalizedRow = [];

                for ($i = 0; $i <= $maxIndex; $i++) {
                    $normalizedRow[] = $values[$i] ?? '';
                }

                $rows[] = $normalizedRow;
            }
        }

        if (count($rows) < 2) {
            throw new RuntimeException(
                'Excel cần có hàng tiêu đề và ít nhất một hàng dữ liệu.'
            );
        }

        $headers = array_map(
            [NhapCauHoiHelper::class, 'normalizeHeader'],
            $rows[0]
        );

        $columnAliases = [
            'topic' => ['chude', 'topic'],
            'content' => ['noidung', 'noidungcauhoi', 'content', 'question'],
            'type' => ['loaicauhoi', 'loai', 'type'],
            'difficulty' => ['dokho', 'difficulty'],
            'rubric' => ['rubric', 'tieuchicham', 'tieuchichamdiem'],
        ];

        $columnIndexes = [];

        foreach ($columnAliases as $field => $aliases) {
            foreach ($headers as $index => $header) {
                if (in_array($header, $aliases, true)) {
                    $columnIndexes[$field] = $index;
                    break;
                }
            }
        }

        if (!isset($columnIndexes['content'])) {
            throw new RuntimeException(
                'Excel thiếu cột NoiDung. Hãy dùng đúng mẫu Excel nhập câu hỏi.'
            );
        }

        $result = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $getValue = static function (string $field) use ($columnIndexes, $row): string {
                if (!isset($columnIndexes[$field])) {
                    return '';
                }

                return trim((string)($row[$columnIndexes[$field]] ?? ''));
            };

            $content = $getValue('content');

            if ($content === '') {
                continue;
            }

            $result[] = [
                'content' => $content,
                'topic' => $getValue('topic'),
                'type' => $getValue('type'),
                'difficulty' => $getValue('difficulty'),
                'rubric' => $getValue('rubric'),
            ];
        }

        return $result;
    }
}