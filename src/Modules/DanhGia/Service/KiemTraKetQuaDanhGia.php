
<?php

/**
 * Kiểm tra và chuẩn hóa kết quả đánh giá từ AI.
 */
class KiemTraKetQuaDanhGia
{
    public function kiemTra(array $result, array $criteria): array
    {
        if (
            !isset(
                $result['score'],
                $result['competency_level'],
                $result['feedback']
            ) ||
            !is_numeric($result['score'])
        ) {
            throw new RuntimeException("Kết quả AI không hợp lệ.");
        }

        $score = max(0, min(10, (float)$result['score']));
        $criteriaMap = $this->taoBanDoTieuChi($criteria);
        $validated = $this->locKetQua($result, $criteriaMap);

        $this->kiemTraTieuChiDayDu($criteria, $validated);

        return [
            'score' => $score,
            'competency_level' => (string)$result['competency_level'],
            'feedback' => (string)$result['feedback'],
            'criteria_results' => $validated
        ];
    }

    private function taoBanDoTieuChi(array $criteria): array
    {
        $map = [];

        foreach ($criteria as $item) {
            $map[(int)$item['criteria_id']] = $item;
        }

        return $map;
    }

    private function locKetQua(array $result, array $criteriaMap): array
    {
        $validated = [];

        foreach (($result['criteria_results'] ?? []) as $item) {
            $id = (int)($item['criteria_id'] ?? 0);

            if (
                !isset($criteriaMap[$id]) ||
                !isset($item['score']) ||
                !is_numeric($item['score'])
            ) {
                continue;
            }

            $maxScore = (float)$criteriaMap[$id]['max_score'];
            $criteriaScore = (float)$item['score'];

            if ($criteriaScore < 0 || $criteriaScore > $maxScore) {
                continue;
            }

            $validated[$id] = [
                'score' => $criteriaScore,
                'feedback' => (string)($item['feedback'] ?? ''),
                'evidence' => (string)($item['evidence'] ?? '')
            ];
        }

        return $validated;
    }

    private function kiemTraTieuChiDayDu(
        array $criteria,
        array $validated
    ): void {
        if (empty($criteria)) {
            return;
        }

        $expectedIds = array_map(
            'intval',
            array_column($criteria, 'criteria_id')
        );

        $missingIds = array_diff(
            $expectedIds,
            array_keys($validated)
        );

        if (!empty($missingIds)) {
            throw new RuntimeException(
                'AI trả về kết quả thiếu tiêu chí: ' .
                implode(', ', $missingIds) .
                '. Vui lòng thực hiện chấm lại.'
            );
        }
    }
}
