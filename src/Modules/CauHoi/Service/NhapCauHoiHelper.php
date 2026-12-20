<?php

class NhapCauHoiHelper
{
    public static function normalizeHeader(string $value): string
    {
        $value = trim(mb_strtolower($value, 'UTF-8'));

        return preg_replace('/[\s_\-]+/u', '', $value);
    }

    public static function excelColumnIndex(string $cellReference): int
    {
        preg_match('/^[A-Z]+/i', $cellReference, $matches);

        $letters = strtoupper($matches[0] ?? '');
        $index = 0;

        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + ord($letters[$i]) - 64;
        }

        return max(0, $index - 1);
    }

    public static function normalizeType(string $type): string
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
}