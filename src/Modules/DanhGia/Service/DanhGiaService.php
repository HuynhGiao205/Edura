
<?php

require_once __DIR__ . '/../Repository/DanhGiaRepository.php';
require_once dirname(__DIR__, 3) . '/AI/RAG/TruyXuatTaiLieu.php';
require_once __DIR__ . '/KiemTraKetQuaDanhGia.php';

/**
 * Điều phối nghiệp vụ đánh giá bài nộp.
 */
class DanhGiaService
{
    private DanhGiaRepository $repository;
    private TruyXuatTaiLieu $truyXuat;
    private KiemTraKetQuaDanhGia $kiemTra;

    public function __construct()
    {
        $this->repository = new DanhGiaRepository();
        $this->truyXuat = new TruyXuatTaiLieu();
        $this->kiemTra = new KiemTraKetQuaDanhGia();
    }

    /**
     * Lấy dữ liệu đầu vào để đánh giá.
     */
    public function layDuLieuDanhGia(int $submissionId): array
    {
        if ($submissionId <= 0) {
            throw new InvalidArgumentException("ID bài nộp không hợp lệ.");
        }

        $submission = $this->repository->layBaiNop($submissionId);

        if (!$submission) {
            throw new RuntimeException("Không tìm thấy bài nộp.");
        }

        if (trim((string)$submission['answer_text']) === '') {
            throw new RuntimeException("Bài làm của sinh viên đang trống.");
        }

        $existing = $this->repository->layDanhGiaGanNhat($submissionId);

        if ($existing && (int)$existing['is_manual_edited'] === 1) {
            return [
                'manual_edited' => true,
                'submission' => $submission,
                'existing' => $existing
            ];
        }

        $criteria = $this->truyXuat->layTieuChiDanhGia(
            (int)$submission['question_id']
        );

        return [
            'manual_edited' => false,
            'submission' => $submission,
            'existing' => $existing,
            'criteria' => $criteria
        ];
    }

    /**
     * Kiểm tra kết quả AI trước khi lưu.
     */
    public function kiemTraKetQua(
        array $result,
        array $criteria
    ): array {
        return $this->kiemTra->kiemTra($result, $criteria);
    }

    /**
     * Lưu kết quả đánh giá đã được kiểm tra.
     */
    public function luuKetQua(
        int $submissionId,
        ?array $existing,
        array $result
    ): int {
        $rawResponse = json_encode(
            $result,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($rawResponse === false) {
            throw new RuntimeException("Không thể mã hóa kết quả AI.");
        }

        return $this->repository->luuKetQua(
            $submissionId,
            $existing,
            $result['score'],
            $result['feedback'],
            $result['competency_level'],
            $rawResponse,
            $result['criteria_results']
        );
    }
}
