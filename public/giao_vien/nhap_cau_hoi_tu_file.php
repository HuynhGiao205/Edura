
<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
require __DIR__ . '/../../src/Repository/CauHoiRepository.php';

Auth::require();

$user = Auth::user();

if (!in_array($user['role'] ?? '', ['teacher', 'admin'], true)) {
    http_response_code(403);
    die('Bạn không có quyền truy cập trang này.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['import_question_token'])) {
    $_SESSION['import_question_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['import_question_token'];
$error = '';
$questions = [];
$defaultTopic = '';

function normalizeImportHeader(string $value): string
{
    $value = trim(mb_strtolower($value, 'UTF-8'));
    return preg_replace('/[\s_\-]+/u', '', $value);
}

function readImportPdf(string $filePath): string
{
    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';

    if (!file_exists($autoloadPath)) {
        throw new RuntimeException('Không tìm thấy vendor/autoload.php.');
    }

    require_once $autoloadPath;

    if (!class_exists(\Smalot\PdfParser\Parser::class)) {
        throw new RuntimeException('Thư viện đọc PDF chưa được nạp.');
    }

    $parser = new \Smalot\PdfParser\Parser();
    $pdf = $parser->parseFile($filePath);

    return trim($pdf->getText());
}

function readImportDocx(string $filePath): string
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

function excelColumnIndex(string $cellReference): int
{
    preg_match('/^[A-Z]+/i', $cellReference, $matches);

    $letters = strtoupper($matches[0] ?? '');
    $index = 0;

    for ($i = 0; $i < strlen($letters); $i++) {
        $index = $index * 26 + ord($letters[$i]) - 64;
    }

    return max(0, $index - 1);
}

function readImportXlsx(string $filePath): array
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
            $columnIndex = excelColumnIndex($reference);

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

    $headers = array_map('normalizeImportHeader', $rows[0]);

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

function splitImportQuestions(string $text): array
{
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/[ \t]+/u', ' ', $text);
    $lines = explode("\n", $text);

    $result = [];
    $current = [];

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '') {
            if ($current) {
                $current[] = '';
            }
            continue;
        }

        $isQuestionStart = preg_match(
            '/^(?:(?:Câu|Câu hỏi)\s*)?\d{1,3}\s*[\.\):\-]\s*\S+/iu',
            $line
        );

        if ($isQuestionStart && $current) {
            $content = trim(implode("\n", $current));

            if ($content !== '') {
                $result[] = $content;
            }

            $current = [];
        }

        $current[] = $line;
    }

    if ($current) {
        $content = trim(implode("\n", $current));

        if ($content !== '') {
            $result[] = $content;
        }
    }

    if (!$result && trim($text) !== '') {
        $result[] = trim($text);
    }

    return $result;
}

function normalizeImportType(string $type): string
{
    $type = mb_strtolower(trim($type), 'UTF-8');

    $map = [
        'essay' => 'essay',
        'tuluan' => 'essay',
        'tự luận' => 'essay',
        'code' => 'code',
        'laptrinh' => 'code',
        'lập trình' => 'code',
        'multiple_choice' => 'multiple_choice',
        'multiplechoice' => 'multiple_choice',
        'tracnghiem' => 'multiple_choice',
        'trắc nghiệm' => 'multiple_choice',
    ];

    return $map[$type] ?? 'essay';
}

function buildImportQuestions(string $text, string $topic): array
{
    $items = splitImportQuestions($text);
    $questions = [];

    foreach ($items as $content) {
        $questions[] = [
            'content' => $content,
            'topic' => $topic,
            'type' => 'essay',
            'difficulty' => 3,
            'rubric' => '',
        ];
    }

    return $questions;
}

// ==========================================
// XỬ LÝ TẢI TỆP VÀ TRÍCH XUẤT
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'preview') {
            $defaultTopic = trim($_POST['default_topic'] ?? '');

            if (
                !isset($_FILES['import_file']) ||
                $_FILES['import_file']['error'] !== UPLOAD_ERR_OK
            ) {
                $error = 'Vui lòng chọn tệp hợp lệ để tải lên.';
            } elseif ($_FILES['import_file']['size'] > 5 * 1024 * 1024) {
                $error = 'Tệp vượt quá dung lượng cho phép 5 MB.';
            } else {
                $filePath = $_FILES['import_file']['tmp_name'];
                $extension = strtolower(
                    pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION)
                );

                try {
                    if ($extension === 'pdf') {
                        $text = readImportPdf($filePath);
                        $questions = buildImportQuestions($text, $defaultTopic);

                    } elseif ($extension === 'docx') {
                        $text = readImportDocx($filePath);
                        $questions = buildImportQuestions($text, $defaultTopic);

                    } elseif ($extension === 'txt') {
                        $text = file_get_contents($filePath);

                        if ($text === false) {
                            throw new RuntimeException('Không thể đọc tệp TXT.');
                        }

                        // Chỉ chấp nhận UTF-8 hợp lệ để tránh lỗi Windows-1258.
                        if (!mb_check_encoding($text, 'UTF-8')) {
                            throw new RuntimeException(
                                'Tệp TXT không sử dụng mã hóa UTF-8. ' .
                                'Hãy mở bằng Notepad, chọn Save As và lưu với Encoding UTF-8.'
                            );
                        }

                        // Loại bỏ BOM UTF-8 nếu có.
                        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);

                        $questions = buildImportQuestions($text, $defaultTopic);

                    } elseif ($extension === 'xlsx') {
                        $rows = readImportXlsx($filePath);

                        foreach ($rows as $row) {
                            $questions[] = [
                                'content' => $row['content'],
                                'topic' => $row['topic'] !== ''
                                    ? $row['topic']
                                    : $defaultTopic,
                                'type' => normalizeImportType($row['type']),
                                'difficulty' => is_numeric($row['difficulty'])
                                    ? max(1, min(5, (int)$row['difficulty']))
                                    : 3,
                                'rubric' => $row['rubric'],
                            ];
                        }

                    } else {
                        throw new RuntimeException(
                            'Định dạng chưa hỗ trợ. Chỉ nhận PDF, DOCX, XLSX và TXT.'
                        );
                    }

                    if (!$questions) {
                        throw new RuntimeException(
                            'Không tìm thấy câu hỏi trong tệp. Hãy kiểm tra nội dung hoặc mẫu Excel.'
                        );
                    }

                    if (count($questions) > 100) {
                        throw new RuntimeException(
                            'Tệp có hơn 100 câu hỏi. Vui lòng chia thành nhiều tệp nhỏ.'
                        );
                    }

                } catch (Throwable $e) {
                    $error = 'Không thể xử lý tệp: ' . $e->getMessage();
                    $questions = [];
                }
            }
        }

        elseif ($action === 'save') {
            $submittedQuestions = $_POST['questions'] ?? [];
            $selected = $_POST['selected'] ?? [];

            if (!is_array($submittedQuestions) || !is_array($selected) || !$selected) {
                $error = 'Em chưa chọn câu hỏi nào để lưu.';
            } else {
                $repo = new CauHoiRepository();
                $savedCount = 0;
                $db = getDB();

                try {
                    $db->beginTransaction();

                    foreach ($selected as $index) {
                        if (
                            !ctype_digit((string)$index) ||
                            !isset($submittedQuestions[$index]) ||
                            !is_array($submittedQuestions[$index])
                        ) {
                            continue;
                        }

                        $item = $submittedQuestions[$index];

                        $content = trim($item['content'] ?? '');
                        $topic = trim($item['topic'] ?? '');
                        $type = normalizeImportType($item['type'] ?? 'essay');
                        $difficulty = (int)($item['difficulty'] ?? 3);
                        $rubric = trim($item['rubric'] ?? '');

                        if ($content === '' || $topic === '') {
                            continue;
                        }

                        if (!in_array($type, ['essay', 'code', 'multiple_choice'], true)) {
                            $type = 'essay';
                        }

                        $difficulty = max(1, min(5, $difficulty));

                        $repo->taoMoi([
                            'content' => $content,
                            'type' => $type,
                            'topic' => $topic,
                            'difficulty' => $difficulty,
                            'rubric' => $rubric,
                            'created_by' => (int)$user['id'],
                            'attachment' => null,
                            'options' => null,
                            'correct_answer' => null,
                            'deadline' => null,
                            'duration' => null,
                        ]);

                        $savedCount++;
                    }

                    if ($savedCount === 0) {
                        throw new RuntimeException(
                            'Không có câu hỏi hợp lệ. Hãy kiểm tra nội dung và chủ đề.'
                        );
                    }

                    $db->commit();

                    header(
                        'Location: danh_sach_cau_hoi.php?status=imported&count=' . $savedCount
                    );
                    exit;

                } catch (Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }

                    $error = 'Không thể lưu câu hỏi: ' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhập câu hỏi từ tệp - Edura AI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            background: #f3f6f9;
            font-family: 'Segoe UI', sans-serif;
        }

        .wrapper {
            display: flex;
            width: 100%;
            min-height: calc(100vh - 64px);
        }

        .main-content {
            width: 100%;
            min-width: 0;
            padding: 30px;
        }

        .card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
        }

        .question-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
            padding: 20px;
            margin-bottom: 16px;
        }

        .upload-area {
            border: 2px dashed #b8c7dc;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            background: #f8fbff;
        }

        .step-number {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e8f0ff;
            color: #0d6efd;
            font-weight: bold;
            margin-right: 8px;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<?php require __DIR__ . '/../../src/Navbar.php'; ?>

<div class="wrapper">

    <?php require __DIR__ . '/../../src/Sidebar.php'; ?>

    <main class="main-content">

        <div class="container-fluid" style="max-width: 1100px;">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                <div>
                    <h3 class="fw-bold text-primary mb-1">
                        <i class="fas fa-file-import"></i>
                        Nhập câu hỏi từ tệp
                    </h3>
                    <p class="text-muted mb-0">
                        Tải tài liệu lên, xem trước và xác nhận nhập vào ngân hàng câu hỏi.
                    </p>
                </div>

                <a href="danh_sach_cau_hoi.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại
                </a>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <div class="card p-4 mb-4">

                <h5 class="fw-bold mb-3">
                    <span class="step-number">1</span>
                    Tải tệp tài liệu
                </h5>

                <form method="POST" enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" value="preview">

                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            Chủ đề mặc định
                        </label>

                        <input
                            type="text"
                            name="default_topic"
                            class="form-control"
                            value="<?= htmlspecialchars($defaultTopic, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Ví dụ: Cơ sở dữ liệu"
                        >

                        <small class="text-muted">
                            Sử dụng khi câu hỏi trong tệp chưa có chủ đề.
                        </small>
                    </div>

                    <div class="upload-area mb-3">
                        <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>

                        <h6 class="fw-bold">Chọn tệp cần nhập</h6>

                        <p class="text-muted mb-3">
                            Hỗ trợ PDF, DOCX, XLSX và TXT. Dung lượng tối đa 5 MB.
                        </p>

                        <input
                            type="file"
                            name="import_file"
                            class="form-control"
                            accept=".pdf,.docx,.xlsx,.txt"
                            required
                        >
                    </div>

                    <div class="alert alert-info small">
                        <strong>Lưu ý:</strong>
                        <ul class="mb-0 mt-2">
                            <li>PDF cần có văn bản có thể trích xuất; PDF scan dạng ảnh chưa hỗ trợ OCR.</li>
                            <li>Word cũ (.doc) và Excel cũ (.xls) cần chuyển sang DOCX và XLSX.</li>
                            <li>Với Excel, mỗi hàng là một câu hỏi. Trang đầu tiên cần có hàng tiêu đề.</li>
                            <li>Câu hỏi từ PDF, Word và TXT được phân tách theo số thứ tự như Câu 1:, 2., 3)...</li>
                        </ul>
                    </div>

                    <button type="submit" class="btn btn-primary fw-bold">
                        <i class="fas fa-search"></i>
                        Đọc tệp và xem trước
                    </button>

                </form>
            </div>

            <?php if ($questions): ?>

                <div class="card p-4">

                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <h5 class="fw-bold mb-0">
                            <span class="step-number">2</span>
                            Kiểm tra và chỉnh sửa câu hỏi
                        </h5>

                        <span class="badge bg-primary">
                            <?= count($questions) ?> câu hỏi tìm thấy
                        </span>
                    </div>

                    <div class="alert alert-warning small">
                        Hãy kiểm tra nội dung và chủ đề trước khi lưu.
                        Chỉ những câu hỏi được tích chọn mới được nhập vào hệ thống.
                    </div>

                    <form method="POST">

                        <input type="hidden" name="csrf_token"
                               value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <input type="hidden" name="action" value="save">

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                    onclick="selectAllQuestions(true)">
                                <i class="fas fa-check-square"></i> Chọn tất cả
                            </button>

                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    onclick="selectAllQuestions(false)">
                                Bỏ chọn tất cả
                            </button>
                        </div>

                        <?php foreach ($questions as $index => $question): ?>

                            <div class="question-card">

                                <div class="d-flex justify-content-between align-items-center mb-3">

                                    <div class="form-check">
                                        <input
                                            class="form-check-input question-checkbox"
                                            type="checkbox"
                                            name="selected[]"
                                            value="<?= $index ?>"
                                            id="question_<?= $index ?>"
                                            checked
                                        >

                                        <label class="form-check-label fw-bold"
                                               for="question_<?= $index ?>">
                                            Câu hỏi <?= $index + 1 ?>
                                        </label>
                                    </div>

                                    <span class="badge bg-light text-dark">
                                        #<?= $index + 1 ?>
                                    </span>

                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        Nội dung câu hỏi
                                    </label>

                                    <textarea
                                        name="questions[<?= $index ?>][content]"
                                        class="form-control"
                                        rows="4"
                                        required
                                    ><?= htmlspecialchars($question['content'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="row">

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Chủ đề</label>

                                        <input
                                            type="text"
                                            name="questions[<?= $index ?>][topic]"
                                            class="form-control"
                                            value="<?= htmlspecialchars($question['topic'], ENT_QUOTES, 'UTF-8') ?>"
                                            placeholder="Nhập chủ đề"
                                            required
                                        >
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-bold">Loại câu hỏi</label>

                                        <select
                                            name="questions[<?= $index ?>][type]"
                                            class="form-select"
                                        >
                                            <option value="essay"
                                                <?= $question['type'] === 'essay' ? 'selected' : '' ?>>
                                                Tự luận
                                            </option>

                                            <option value="code"
                                                <?= $question['type'] === 'code' ? 'selected' : '' ?>>
                                                Lập trình
                                            </option>

                                            <option value="multiple_choice"
                                                <?= $question['type'] === 'multiple_choice' ? 'selected' : '' ?>>
                                                Trắc nghiệm
                                            </option>
                                        </select>
                                    </div>

                                    <div class="col-md-3 mb-3">
                                        <label class="form-label fw-bold">Độ khó</label>

                                        <select
                                            name="questions[<?= $index ?>][difficulty]"
                                            class="form-select"
                                        >
                                            <?php for ($level = 1; $level <= 5; $level++): ?>
                                                <option value="<?= $level ?>"
                                                    <?= (int)$question['difficulty'] === $level ? 'selected' : '' ?>>
                                                    <?= $level ?> -
                                                    <?= [
                                                        1 => 'Rất dễ',
                                                        2 => 'Dễ',
                                                        3 => 'Trung bình',
                                                        4 => 'Khó',
                                                        5 => 'Rất khó'
                                                    ][$level] ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>

                                </div>

                                <div>
                                    <label class="form-label fw-bold">
                                        Tiêu chí chấm điểm (Rubric)
                                    </label>

                                    <textarea
                                        name="questions[<?= $index ?>][rubric]"
                                        class="form-control"
                                        rows="2"
                                        placeholder="Có thể để trống"
                                    ><?= htmlspecialchars($question['rubric'], ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                            </div>

                        <?php endforeach; ?>

                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">

                            <a href="nhap_cau_hoi_tu_file.php"
                               class="btn btn-outline-secondary">
                                <i class="fas fa-redo"></i>
                                Nhập tệp khác
                            </a>

                            <button type="submit"
                                    class="btn btn-success fw-bold"
                                    onclick="return confirm('Xác nhận lưu các câu hỏi đã chọn vào ngân hàng câu hỏi?')">
                                <i class="fas fa-save"></i>
                                Xác nhận lưu câu hỏi
                            </button>

                        </div>

                    </form>

                </div>

            <?php endif; ?>

        </div>

    </main>

</div>

<script>
function selectAllQuestions(checked) {
    document.querySelectorAll('.question-checkbox').forEach(function (checkbox) {
        checkbox.checked = checked;
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
