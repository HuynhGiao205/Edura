<?php
require __DIR__ . '/config/database.php';

$db = getDB();

// Lấy ID của Admin/Giáo viên để gán làm người tạo
$stmt = $db->query("SELECT id FROM users WHERE role IN ('admin', 'teacher') LIMIT 1");
$teacherId = $stmt->fetchColumn() ?: 1;

$questions = [
    [
        'content' => "Trình bày khái niệm về các dạng chuẩn hóa cơ sở dữ liệu (1NF, 2NF, 3NF). Cho ví dụ minh họa về việc chuyển đổi một bảng từ dạng chuẩn 1 sang dạng chuẩn 2.",
        'type' => 'essay',
        'topic' => 'Cơ sở dữ liệu',
        'difficulty' => 4,
        'rubric' => "1) Trình bày đúng khái niệm 1NF (1đ), 2NF (1đ), 3NF (1đ). 2) Lấy được ví dụ thực tế (2đ). 3) Phân tích và chỉ ra được sự dư thừa dữ liệu nếu không chuẩn hóa (3đ). 4) Trình bày rõ cách tách bảng để đạt 2NF (2đ)."
    ],
    [
        'content' => "Viết một đoạn code SQL để tạo bảng 'SinhVien' gồm các cột: MaSV (khóa chính), HoTen, NgaySinh, GioiTinh, MaLop (khóa ngoại tham chiếu đến bảng Lop). Sau đó viết câu lệnh truy vấn lấy ra danh sách sinh viên nữ của lớp 'CNTT1'.",
        'type' => 'code',
        'topic' => 'Hệ quản trị cơ sở dữ liệu',
        'difficulty' => 3,
        'rubric' => "1) Tạo bảng đúng cú pháp (2đ). 2) Khai báo đúng Khóa chính, Khóa ngoại (2đ). 3) Câu lệnh SELECT đúng (2đ). 4) Sử dụng đúng mệnh đề WHERE với điều kiện GioiTinh và MaLop (3đ). 5) Code có chú thích rõ ràng (1đ)."
    ],
    [
        'content' => "Phân biệt sự khác nhau giữa Lớp (Class) và Đối tượng (Object) trong lập trình hướng đối tượng Java. Trình bày 4 tính chất cơ bản của OOP.",
        'type' => 'essay',
        'topic' => 'Lập trình Java',
        'difficulty' => 3,
        'rubric' => "1) Phân biệt được Class và Object (2đ). 2) Kể tên đúng 4 tính chất: Đóng gói, Kế thừa, Đa hình, Trừu tượng (2đ). 3) Giải thích được từng tính chất (4đ). 4) Cho ví dụ minh họa kèm theo (2đ)."
    ],
    [
        'content' => "Trình bày nguyên lý hoạt động của mô hình OSI 7 tầng. Tại sao mô hình OSI lại quan trọng trong việc thiết kế mạng máy tính?",
        'type' => 'essay',
        'topic' => 'Mạng máy tính',
        'difficulty' => 4,
        'rubric' => "1) Kể tên đúng 7 tầng (2đ). 2) Nêu chức năng cơ bản của từng tầng (4đ). 3) Giải thích được vai trò của mô hình OSI trong thiết kế mạng (2đ). 4) Có liên hệ thực tế hoặc so sánh với TCP/IP (2đ)."
    ],
    [
        'content' => "Viết một hàm trong Java để tính giai thừa của một số nguyên dương N. Yêu cầu sử dụng đệ quy và xử lý trường hợp N <= 0.",
        'type' => 'code',
        'topic' => 'Lập trình Java',
        'difficulty' => 2,
        'rubric' => "1) Viết đúng hàm đệ quy (4đ). 2) Xử lý được điều kiện dừng (N=1 hoặc N=0) (3đ). 3) Xử lý ngoại lệ hoặc trả về giá trị mặc định khi N <= 0 (2đ). 4) Code sạch, đặt tên biến rõ ràng (1đ)."
    ],
    [
        'content' => "Trình bày thuật toán sắp xếp nổi bọt (Bubble Sort). Đánh giá độ phức tạp thời gian của thuật toán này trong trường hợp xấu nhất và tốt nhất.",
        'type' => 'essay',
        'topic' => 'Cấu trúc dữ liệu và giải thuật',
        'difficulty' => 3,
        'rubric' => "1) Mô tả đúng nguyên lý thuật toán (3đ). 2) Viết được mã giả (Pseudo-code) hoặc code minh họa (3đ). 3) Đánh giá đúng độ phức tạp O(n^2) (2đ). 4) Giải thích được khi nào thuật toán đạt O(n) (2đ)."
    ],
    [
        'content' => "Phân tích và thiết kế giải thuật cho bài toán tìm đường đi ngắn nhất từ một đỉnh đến tất cả các đỉnh còn lại trong đồ thị có trọng số không âm. Trình bày thuật toán Dijkstra.",
        'type' => 'essay',
        'topic' => 'Phân tích và thiết kế giải thuật',
        'difficulty' => 4,
        'rubric' => "1) Phát biểu bài toán rõ ràng (1đ). 2) Trình bày ý tưởng thuật toán Dijkstra (3đ). 3) Viết được mã giả (3đ). 4) Chứng minh được tính đúng đắn hoặc phân tích độ phức tạp (3đ)."
    ],
    [
        'content' => "Trình bày quy trình phát triển phần mềm Agile/Scrum. So sánh sự khác biệt cơ bản giữa mô hình Thác nước (Waterfall) và Agile.",
        'type' => 'essay',
        'topic' => 'Công nghệ phần mềm',
        'difficulty' => 3,
        'rubric' => "1) Trình bày đúng quy trình Scrum (Product Backlog, Sprint, Daily Meeting...) (3đ). 2) Nêu được đặc điểm của Waterfall (2đ). 3) So sánh được tính linh hoạt, rủi ro (3đ). 4) Nêu được ưu/nhược điểm của 2 mô hình (2đ)."
    ],
    [
        'content' => "Trình bày khái niệm mạng nơ-ron nhân tạo (Neural Networks). Nêu sự khác biệt giữa học có giám sát (Supervised Learning) và học không giám sát (Unsupervised Learning).",
        'type' => 'essay',
        'topic' => 'Trí tuệ nhân tạo',
        'difficulty' => 4,
        'rubric' => "1) Trình bày được cấu trúc mạng nơ-ron (Input, Hidden, Output) (3đ). 2) Phân biệt được Supervised và Unsupervised (3đ). 3) Cho ví dụ thực tế cho từng loại (2đ). 4) Trình bày ngắn gọn về quá trình huấn luyện (2đ)."
    ],
    [
        'content' => "Viết câu lệnh SQL để tính điểm trung bình môn của từng sinh viên trong bảng 'BangDiem' (gồm MaSV, MaMon, Diem). Sau đó lọc ra những sinh viên có điểm trung bình lớn hơn 8.0.",
        'type' => 'code',
        'topic' => 'Cơ sở dữ liệu',
        'difficulty' => 3,
        'rubric' => "1) Sử dụng đúng hàm AVG() (2đ). 2) Sử dụng đúng mệnh đề GROUP BY (3đ). 3) Sử dụng đúng mệnh đề HAVING để lọc điểm > 8.0 (3đ). 4) Kết quả hiển thị rõ ràng (2đ)."
    ]
];

$count = 0;
$stmt = $db->prepare("
    INSERT INTO questions (content, type, topic, difficulty, rubric, created_by) 
    VALUES (?, ?, ?, ?, ?, ?)
");

foreach ($questions as $q) {
    $stmt->execute([
        $q['content'],
        $q['type'],
        $q['topic'],
        $q['difficulty'],
        $q['rubric'],
        $teacherId
    ]);
    $count++;
}

echo "<h2>Đã thêm thành công $count câu hỏi mẫu vào Ngân hàng đề thi!</h2>";
echo "<p>Bây giờ bạn có thể quay lại trang <a href='public/giao_vien/danh_sach_cau_hoi.php'>Quản lý Câu hỏi</a> để xem.</p>";
?>

....