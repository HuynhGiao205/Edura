<?php

class KiemTraNguCanh
{
    public function tinhDiemTongHop(
        array $criteria,
        array $criteriaResults
    ): ?float {
        if (empty($criteria)) {
            return null;
        }

        $tongDiemCoTrongSo = 0;
        $tongTrongSo = 0;

        foreach ($criteria as $item) {
            $id = (int)$item['criteria_id'];
            $maxScore = (float)$item['max_score'];
            $weight = (float)$item['weight'];

            if ($maxScore <= 0 || $weight <= 0) {
                throw new RuntimeException(
                    "Điểm tối đa hoặc trọng số tiêu chí không hợp lệ: " . $id
                );
            }

            if (!isset($criteriaResults[$id])) {
                throw new RuntimeException(
                    "Thiếu kết quả đánh giá tiêu chí: " . $id
                );
            }

            $score = (float)$criteriaResults[$id]['score'];
            $normalizedScore = ($score / $maxScore) * 10;

            $tongDiemCoTrongSo += $normalizedScore * $weight;
            $tongTrongSo += $weight;
        }

        if ($tongTrongSo <= 0) {
            throw new RuntimeException(
                "Tổng trọng số tiêu chí không hợp lệ."
            );
        }

        return round($tongDiemCoTrongSo / $tongTrongSo, 2);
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