<?php
require __DIR__ . '/config/database.php';

$db = getDB();

// Hàm chuyển tiếng Việt có dấu thành không dấu (Đã xử lý cả chữ Đ in hoa)
function removeAccents($str) {
    $accents = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
        'd' => 'đ|Đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
        'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
        'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
    ];
    foreach ($accents as $nonAccent => $accent) {
        $str = preg_replace("/($accent)/i", $nonAccent, $str);
    }
    return $str;
}

// Danh sách giảng viên
$teachers = [
    ['fullname' => 'Nguyễn Thị Ngọc Anh', 'dept' => 'Khai phá dữ liệu'],
    ['fullname' => 'Đặng Hùng Vĩ', 'dept' => 'Lập trình Java'],
    ['fullname' => 'Vũ Thị Trà', 'dept' => 'Công nghệ phần mềm, An toàn thông tin, Truyền và bảo mật thông tin, Kiến trúc máy tính'],
    ['fullname' => 'Đoàn Duy Bình', 'dept' => 'Hệ quản trị cơ sở dữ liệu, An toàn thông tin, Mã nguồn mở'],
    ['fullname' => 'Phạm Anh Phương', 'dept' => 'Phân tích và thiết kế giải thuật, Lập trình C/C++ nâng cao, Lập trình C/C++ căn bản, Cấu trúc dữ liệu và giải thuật'],
    ['fullname' => 'Nguyễn Đình Lầu', 'dept' => 'Phân tích và thiết kế giải thuật, Cấu trúc dữ liệu và giải thuật'],
    ['fullname' => 'Lê Văn Mỹ', 'dept' => 'Mạng máy tính'],
    ['fullname' => 'Lê Thị Thanh Bình', 'dept' => 'Hệ điều hành'],
    ['fullname' => 'Phạm Dương Thu Hằng', 'dept' => 'Cơ sở dữ liệu'],
];

$defaultPassword = 'Teacher@123';
$count = 0;

$stmt = $db->prepare("
    INSERT INTO users (username, password_hash, role, full_name, department) 
    VALUES (?, ?, 'teacher', ?, ?)
");

foreach ($teachers as $t) {
    // Tạo username: Xóa dấu -> Xóa khoảng trắng -> Viết thường
    $username = strtolower(str_replace(' ', '', removeAccents($t['fullname'])));
    
    $stmt->execute([
        $username,
        password_hash($defaultPassword, PASSWORD_DEFAULT),
        $t['fullname'],
        $t['dept']
    ]);
    $count++;
}

echo "<h2>Đã nạp thành công $count tài khoản Giảng viên!</h2>";
echo "<p>Mật khẩu chung: <b>$defaultPassword</b></p>";
echo "<p>Ví dụ: Đoàn Duy Bình -> Tên đăng nhập: <b>" . strtolower(str_replace(' ', '', removeAccents('Đoàn Duy Bình'))) . "</b></p>";
echo "<p>Ví dụ: Nguyễn Đình Lầu -> Tên đăng nhập: <b>" . strtolower(str_replace(' ', '', removeAccents('Nguyễn Đình Lầu'))) . "</b></p>";
echo "<p>Bây giờ bạn có thể quay lại trang <a href='public/admin/quan_ly_giang_vien.php'>Quản lý Giảng viên</a> để kiểm tra.</p>";
?>