<?php
require __DIR__ . '/config/database.php';
$db = getDB();

// Danh sách Mã HP và Tên Môn (Trích từ file của bạn)
$courses = [
    '31231363' => 'Kiến trúc máy tính',
    '31231389' => 'Lập trình C/C++ căn bản',
    '31241014' => 'Toán rời rạc',
    '31231051' => 'Cấu trúc dữ liệu và giải thuật',
    '31231214' => 'Đồ họa máy tính',
    '31231281' => 'Hệ điều hành',
    '31231387' => 'Lập trình C/C++ nâng cao',
    '31231907' => 'Tối ưu tuyến tính',
    '31231456' => 'Mạng máy tính',
    '31231545' => 'Phân tích và thiết kế giải thuật',
    '31241015' => 'Lập trình Java',
    '31241036' => 'Trí tuệ nhân tạo',
    '31221049' => 'Phương pháp luận nghiên cứu khoa học chuyên ngành CNTT',
    '31231074' => 'Cơ sở dữ liệu',
    '31231455' => 'Mã nguồn mở',
    '31231918' => 'Truyền và bảo mật thông tin',
    '31221010' => 'An toàn thông tin',
    '31231207' => 'Đồ án chuyên ngành',
    '31231016' => 'Công nghệ phần mềm',
    '31231330' => 'Khai phá dữ liệu',
    '31231755' => 'Thiết kế và lập trình web',
    '31241283' => 'Hệ quản trị cơ sở dữ liệu',
    '31231076' => 'Cơ sở dữ liệu nâng cao',
    '31231391' => 'Lập trình di động',
    '31231397' => 'Lập trình JavaScript',
    '31231546' => 'Phân tích và thiết kế hệ thống thông tin',
    '31221638' => 'Quản lý dự án phần mềm',
    '31231352' => 'Kiểm thử phần mềm',
    '31231538' => 'Phân tích thiết kế hướng đối tượng',
    '31231282' => 'Hệ phân tán',
    '31231398' => 'Lập trình mạng',
    '31231198' => 'Điện toán đám mây',
    '31231390' => 'Lập trình cơ sở dữ liệu',
    '31231022' => 'Phân tích dữ liệu lớn',
    '31231052' => 'Xử lý song song'
];

$stmt = $db->prepare("INSERT IGNORE INTO courses (course_code, course_name) VALUES (?, ?)");
$count = 0;
foreach ($courses as $code => $name) {
    $stmt->execute([$code, $name]);
    if ($stmt->rowCount() > 0) $count++;
}

echo "<h2>Đã nạp thành công $count Học phần vào hệ thống!</h2>";
echo "<p>Quay lại trang <a href='public/giao_vien/quan_ly_lop.php'>Quản lý Lớp</a></p>";
?>