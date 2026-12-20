<?php

class PhanTichYeuCau
{
    public function giaiMa($response): array
    {
        if (is_array($response)) {
            return $response;
        }

        $response = trim((string)$response);
        $response = preg_replace('/^```(?:json)?\s*/i', '', $response);
        $response = preg_replace('/\s*```$/', '', $response);

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new RuntimeException('AI trả về JSON không hợp lệ.');
        }

        return $data;
    }

    public function kiemTraThongTin(array $data): void
    {
        if (!isset($data['score'], $data['competency_level'], $data['feedback'])) {
            throw new RuntimeException(
                'AI không trả về đầy đủ thông tin đánh giá tổng thể.'
            );
        }
    }

    public function taoBanDoTieuChi(array $criteria): array
    {
        $map = [];

        foreach ($criteria as $item) {
            $map[(int)$item['criteria_id']] = $item;
        }

        return $map;
    }

    private function chuanHoaTieuChi(array $item, array $map): ?array
    {
        $id = (int)($item['criteria_id'] ?? 0);

        if (
            !isset($map[$id]) ||
            !isset($item['score']) ||
            !is_numeric($item['score'])
        ) {
            return null;
        }

        $score = (float)$item['score'];
        $maxScore = (float)$map[$id]['max_score'];

        if ($score < 0 || $score > $maxScore) {
            return null;
        }

        return [
            'criteria_id' => $id,
            'score' => $score,
            'feedback' => (string)($item['feedback'] ?? ''),
            'evidence' => (string)($item['evidence'] ?? '')
        ];
    }

    public function locKetQua(array $results, array $map): array
    {
        $resultMap = [];

        foreach ($results as $item) {
            if (!is_array($item)) {
                continue;
            }

            $result = $this->chuanHoaTieuChi($item, $map);

            if ($result !== null) {
                $resultMap[$result['criteria_id']] = $result;
            }
        }

        return $resultMap;
    }

    public function timTieuChiConThieu(array $map, array $results): array
    {
        return array_diff_key($map, $results);
    }
}