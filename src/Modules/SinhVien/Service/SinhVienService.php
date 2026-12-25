<?php

require_once __DIR__ . '/../Repository/SinhVienRepository.php';

class SinhVienService
{
    private SinhVienRepository $repository;

    public function __construct()
    {
        $this->repository = new SinhVienRepository();
    }

    public function layDanhSach(array $user, string $filter): array
    {
        $department = $this->repository->layChuyenMon((int)$user['id']);
        $topics = array_filter(array_map('trim', preg_split('/[,;]/', $department)));

        $all = ($user['role'] === 'admin' || empty($topics));

        $data = $this->repository->layDanhSach($topics, $filter, $all);
        $groupedStudents = [];

        foreach ($data['students'] as $student) {
            if (!empty($student['course_code'])) {
                $groupName = "Mã HP: {$student['course_code']} - {$student['topic']}";
            } else {
                $groupName = 'Chưa phân lớp';
            }

            $groupedStudents[$groupName][] = $student;
        }

        return [
            'groupedStudents' => $groupedStudents,
            'classesList' => $data['classes']
        ];
    }

    public function capNhatLop(int $studentId, ?int $classId): void
    {
        if ($studentId > 0) {
            $this->repository->capNhatLop($studentId, $classId);
        }
    }

    public function doiTrangThai(int $studentId): void
    {
        if ($studentId > 0) {
            $this->repository->doiTrangThai($studentId);
        }
    }

    public function khoaNhieu(array $ids): int
    {
        return $this->repository->khoaNhieu($ids);
    }
}
