<?php
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../src/Auth.php';
header('Content-Type: application/json; charset=utf-8');
Auth::require();

// Lấy top 10 học viên có điểm trung bình cao nhất
$stmt = getDB()->query("
    SELECT u.full_name, u.lop, AVG(e.score) as avg_score, COUNT(e.id) as total_exams
    FROM users u
    JOIN submissions s ON s.user_id = u.id
    JOIN evaluations e ON e.submission_id = s.id
    WHERE u.role = 'student'
    GROUP BY u.id
    ORDER BY avg_score DESC, total_exams DESC
    LIMIT 10
");
$data = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $data]);