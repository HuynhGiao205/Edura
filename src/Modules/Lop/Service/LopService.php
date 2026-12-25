<?php
require_once __DIR__ . '/../Repository/LopRepository.php';

class LopService {
    private LopRepository $repo;

    public function __construct() {
        $this->repo = new LopRepository();
    }

    public function layDuLieu(array $user): array {
        $department = $this->repo->layBoMon((int)$user['id']);
        $topics = array_filter(array_map('trim', preg_split('/[,;]/', $department)));
        $all = $user['role'] === 'admin' || empty($topics);

        return [
            'topics' => $topics,
            'courses' => $this->repo->layHocPhan($topics, $all),
            'classes' => $this->repo->layDanhSachLop($topics, $all)
        ];
    }

    private function processRow(array $row): array {
        $mssv = $fullname = $ngaySinh = $className = '';

        for ($i = 0; $i < count($row); $i++) {
            $value = trim((string)($row[$i] ?? ''));

            if (preg_match('/^\d{8,12}$/', $value)) {
                $mssv = $value;
                $fullname = trim((string)($row[$i + 1] ?? '') . ' ' . (string)($row[$i + 2] ?? ''));

                for ($j = $i + 1; $j < count($row); $j++) {
                    $test = trim((string)($row[$j] ?? ''));

                    if (preg_match('/\d{1,4}[\/\-]\d{1,2}[\/\-]\d{1,4}/', $test)
                        || (is_numeric($test) && $test > 40000)) {
                        $ngaySinh = $test;
                    }

                    if (preg_match('/^(K\d+|\d{2}[A-Za-z]+)/i', $test)) {
                        $className = $test;
                    }
                }
                break;
            }
        }

        return [$mssv, $fullname, $ngaySinh, $className];
    }

    private function themVaoDanhSach(array &$result, array $row): void {
        [$mssv, $fullname, $ngaySinh, $className] = $this->processRow($row);

        if ($mssv && $fullname) {
            $result[] = [
                'mssv' => $mssv,
                'fullname' => $fullname,
                'ngay_sinh' => $ngaySinh,
                'class_name' => $className
            ];
        }
    }

    private function extractDocxText(string $path): string|false {
        if (!class_exists('ZipArchive')) return false;

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) return false;

        $content = $zip->getFromName('word/document.xml');
        $zip->close();

        if (!$content) return false;

        $content = str_replace('</w:r></w:p></w:tc><w:tc>', ' | ', $content);
        $content = str_replace('</w:r></w:p>', "\r\n", $content);
        return strip_tags($content);
    }

    public function xemTruocFile(array $file): array {
        $result = [];

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $result;
        }

        $path = $file['tmp_name'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
                foreach ($xlsx->rows() as $row) {
                    $this->themVaoDanhSach($result, $row);
                }
            }
        } elseif ($extension === 'csv') {
            if (($handle = fopen($path, 'r')) !== false) {
                while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                    $this->themVaoDanhSach($result, $row);
                }
                fclose($handle);
            }
        } elseif ($extension === 'docx') {
            $text = $this->extractDocxText($path);

            if ($text) {
                foreach (explode("\r\n", $text) as $line) {
                    $parts = explode(' | ', $line);
                    if (count($parts) >= 3) {
                        $this->themVaoDanhSach($result, $parts);
                    }
                }
            }
        }

        return $result;
    }

    public function xemTruocVanBan(string $text): array {
        $result = [];

        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') continue;

            $this->themVaoDanhSach($result, preg_split('/[,\t]+/', $line));
        }

        return $result;
    }

    public function nhapSinhVien(array $students, int $courseId, string $password, int $teacherId): string {
        if ($courseId <= 0) return 'Lỗi: Vui lòng chọn Học Phần!';

        $course = $this->repo->layHocPhanTheoId($courseId);
        if (!$course) return '';

        $success = 0;
        $failed = 0;

        foreach ($students as $student) {
            if ($this->repo->luuSinhVien($student, $course, $password, $teacherId)) {
                $success++;
            } else {
                $failed++;
            }
        }

        return "Đã xử lý thành công $success sinh viên vào Lớp Học Phần. Thất bại: $failed.";
    }
    public function xoaLop(int $classId, array $user): string
{
    $userId = (int) ($user['id'] ?? 0);
    $isAdmin = ($user['role'] ?? '') === 'admin';

    if ($userId <= 0) {
        return 'invalid';
    }

    return $this->repo->xoaLop($classId, $userId, $isAdmin);
}
}
