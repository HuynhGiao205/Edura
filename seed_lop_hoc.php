<?php
require __DIR__ . '/config/database.php';
$db = getDB();

$classes = ['24CNTT1', '24CNTT2', '24CNTT3'];
$count = 0;

// Lấy ID của admin hoặc teacher đầu tiên làm người tạo lớp
$teacherId = $db->query("SELECT id FROM users WHERE role IN ('admin', 'teacher') LIMIT 1")->fetchColumn();

$stmt = $db->prepare("INSERT INTO classes (class_name, teacher_id) VALUES (?, ?)");

foreach ($classes as $c) {
    // Kiểm tra xem lớp đã tồn tại chưa
    $check = $db->prepare("SELECT id FROM classes WHERE class_name = ?");
    $check->execute([$c]);
    if (!$check->fetch()) {
        $stmt->execute([$c, $teacherId]);
        $count++;
    }
}

echo "<h2>Đã tạo thành công $count lớp học mới!</h2>";
echo "<p>Bây giờ bạn có thể quay lại trang <a href='public/giao_vien/quan_ly_hoc_vien.php'>Quản lý Học viên</a> để kiểm tra Dropdown.</p>";
?>