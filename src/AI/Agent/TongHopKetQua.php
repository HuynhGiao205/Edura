<?php

class TongHopKetQua
{
    public function ghepKetQua(array $original, array $additional): array
    {
        return array_replace($original, $additional);
    }

    public function kiemTraKetQua(
        array $criteriaMap,
        array $resultMap
    ): array {
        $results = [];

        foreach ($criteriaMap as $id => $item) {
            if (!isset($resultMap[$id])) {
                throw new RuntimeException(
                    "AI vẫn chưa trả về kết quả cho tiêu chí ID: $id. Vui lòng kiểm tra lại phản hồi AI."
                );
            }

            $results[] = $resultMap[$id];
        }

        return $results;
    }

    public function tinhDiem(
        array $criteria,
        array $results
    ): float {
        if (empty($criteria)) {
            return 0;
        }

        $totalScore = 0;
        $totalWeight = 0;

        foreach ($criteria as $item) {
            $id = (int)$item['criteria_id'];
            $maxScore = (float)$item['max_score'];
            $weight = (float)$item['weight'];

            if ($maxScore <= 0 || $weight <= 0) {
                throw new RuntimeException(
                    "Điểm tối đa hoặc trọng số tiêu chí không hợp lệ: $id"
                );
            }

            if (!isset($results[$id])) {
                throw new RuntimeException(
                    "Thiếu kết quả đánh giá tiêu chí: $id"
                );
            }

            $normalized = ((float)$results[$id]['score'] / $maxScore) * 10;

            $totalScore += $normalized * $weight;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0) {
            throw new RuntimeException('Tổng trọng số tiêu chí không hợp lệ.');
        }

        return round($totalScore / $totalWeight, 2);
    }

    public function xacDinhMucNangLuc(float $score): string
    {
        if ($score < 4.0) return 'Yếu';
        if ($score < 5.5) return 'Trung bình';
        if ($score < 7.0) return 'Khá';
        if ($score < 8.5) return 'Giỏi';

        return 'Xuất sắc';
    }
}