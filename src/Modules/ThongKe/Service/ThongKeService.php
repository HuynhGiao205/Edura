<?php
require_once __DIR__ . '/../Repository/ThongKeRepository.php';

class ThongKeService
{
    private ThongKeRepository $repository;

    public function __construct()
    {
        $this->repository = new ThongKeRepository();
    }

    public function layDuLieu(int $userId, bool $isAdmin, int $selectedCourseId): array
    {
        $topics = [];
        $courses = $isAdmin
            ? $this->repository->layTatCaHocPhan()
            : [];

        if (!$isAdmin) {
            $department = $this->repository->layBoMon($userId);
            $topics = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $department))));
            $courses = $this->repository->layHocPhanTheoChuDe($topics);
        }

        $validIds = array_map('intval', array_column($courses, 'id'));

        if ($selectedCourseId !== 0 && !in_array($selectedCourseId, $validIds, true)) {
            $selectedCourseId = 0;
        }

        $scopeSql = '';
        $scopeParams = [];

        if (!$isAdmin) {
            if ($topics) {
                $in = implode(',', array_fill(0, count($topics), '?'));
                $scopeSql = " AND q.topic IN ($in) ";
                $scopeParams = $topics;
            } else {
                $scopeSql = " AND 1=0 ";
            }
        }

        $filterSql = '';
        $filterParams = [];

        if ($selectedCourseId > 0) {
            $filterSql = " AND q.course_id = ? ";
            $filterParams[] = $selectedCourseId;
        }

        $criteriaSql = '';
        $criteriaParams = [];

        if (!$isAdmin) {
            if ($validIds) {
                $in = implode(',', array_fill(0, count($validIds), '?'));
                $criteriaSql = " AND co.course_id IN ($in) ";
                $criteriaParams = $validIds;
            } else {
                $criteriaSql = " AND 1=0 ";
            }
        }

        if ($selectedCourseId > 0) {
            $criteriaSql .= " AND co.course_id = ? ";
            $criteriaParams[] = $selectedCourseId;
        }

        $stats = ($isAdmin || $topics)
            ? $this->repository->layThongKe(
                $scopeSql . $filterSql,
                array_merge($scopeParams, $filterParams),
                $criteriaSql,
                $criteriaParams
            )
            : [];

        $colorMap = [
            'Xuất sắc' => '#10b981',
            'Giỏi' => '#3b82f6',
            'Khá' => '#f59e0b',
            'Trung bình' => '#f97316',
            'Yếu' => '#ef4444',
            'Kém' => '#dc2626',
            'Chưa xếp loại' => '#64748b'
        ];

        $convert = function (array $rows) use ($colorMap): array {
            $labels = $data = $colors = [];
            foreach ($rows as $row) {
                $level = trim((string)$row['competency_level']) ?: 'Chưa xếp loại';
                $labels[] = $level;
                $data[] = (int)$row['total'];
                $colors[] = $colorMap[$level] ?? '#64748b';
            }
            return [$labels, $data, $colors];
        };

        [$officialLabels, $officialData, $officialColors] = $convert($stats['official'] ?? []);
        [$analysisLabels, $analysisData, $analysisColors] = $convert($stats['analysis'] ?? []);

        $counts = $stats['tongQuan'] ?? [];

        return [
            'availableCourses' => $courses,
            'teacherTopics' => $topics,
            'canViewStats' => $isAdmin || !empty($topics),
            'selectedCourseId' => $selectedCourseId,
            'totalCount' => (int)($counts['total_count'] ?? 0),
            'gradedCount' => (int)($counts['graded_count'] ?? 0),
            'pendingCount' => (int)($counts['pending_count'] ?? 0),
            'publishedCount' => (int)($counts['published_count'] ?? 0),
            'averageScore' => isset($counts['average_score']) ? (float)$counts['average_score'] : null,
            'officialLabels' => $officialLabels,
            'officialData' => $officialData,
            'officialColors' => $officialColors,
            'analysisLabels' => $analysisLabels,
            'analysisData' => $analysisData,
            'analysisColors' => $analysisColors,
            'criteriaStats' => $stats['criteria'] ?? [],
            'outcomeStats' => $stats['outcomes'] ?? []
        ];
    }
}
