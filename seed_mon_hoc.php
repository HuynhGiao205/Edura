<?php
require __DIR__ . '/config/database.php';

$db = getDB();

// Dữ liệu chuyên ngành thực tế (Chuẩn đầu ra)
$subjects = [
    [
        "topic" => "Cơ sở dữ liệu",
        "title" => "Chuẩn đầu ra môn Cơ sở dữ liệu",
        "content" => "Chuẩn đầu ra: 1) Hiểu và thiết kế được mô hình ER. 2) Chuyển đổi mô hình ER sang lược đồ quan hệ. 3) Thành thạo ngôn ngữ truy vấn SQL (SELECT, JOIN, GROUP BY). 4) Hiểu và áp dụng được các dạng chuẩn hóa (1NF, 2NF, 3NF). 5) Có khả năng thiết kế cơ sở dữ liệu cho một hệ thống thực tế."
    ],
    [
        "topic" => "Lập trình Java",
        "title" => "Chuẩn đầu ra môn Lập trình Java",
        "content" => "Chuẩn đầu ra: 1) Hiểu và áp dụng được các nguyên lý của Lập trình hướng đối tượng (OOP) gồm 4 tính chất: Đóng gói, Kế thừa, Đa hình, Trừu tượng. 2) Sử dụng thành thạo Collections Framework (List, Map, Set). 3) Xử lý ngoại lệ (Exception Handling) đúng chuẩn. 4) Có khả năng kết nối CSDL bằng JDBC và thao tác dữ liệu."
    ],
    [
        "topic" => "Cấu trúc dữ liệu và giải thuật",
        "title" => "Chuẩn đầu ra môn Cấu trúc dữ liệu và giải thuật",
        "content" => "Chuẩn đầu ra: 1) Hiểu và cài đặt được các cấu trúc dữ liệu cơ bản: Mảng, Danh sách liên kết (Linked List), Ngăn xếp (Stack), Hàng đợi (Queue), Cây (Tree). 2) Đánh giá được độ phức tạp thuật toán (Big O). 3) Cài đặt được các thuật toán sắp xếp và tìm kiếm cơ bản. 4) Có tư duy tối ưu hóa thuật toán."
    ],
    [
        "topic" => "Trí tuệ nhân tạo",
        "title" => "Chuẩn đầu ra môn Trí tuệ nhân tạo",
        "content" => "Chuẩn đầu ra: 1) Hiểu các khái niệm cơ bản về AI, Machine Learning và Deep Learning. 2) Cài đặt được các thuật toán tìm kiếm (BFS, DFS, A*). 3) Hiểu cách hoạt động của mạng nơ-ron nhân tạo (Neural Networks). 4) Có khả năng ứng dụng các thư viện Python (Scikit-learn, TensorFlow) vào bài toán thực tế."
    ],
    [
        "topic" => "Mạng máy tính",
        "title" => "Chuẩn đầu ra môn Mạng máy tính",
        "content" => "Chuẩn đầu ra: 1) Hiểu mô hình OSI và TCP/IP. 2) Nắm được nguyên lý hoạt động của các giao thức mạng phổ biến (HTTP, FTP, DNS). 3) Biết cách cấu hình địa chỉ IP, Subnet Mask và định tuyến cơ bản. 4) Hiểu các khái niệm về bảo mật mạng."
    ],
    [
        "topic" => "Công nghệ phần mềm",
        "title" => "Chuẩn đầu ra môn Công nghệ phần mềm",
        "content" => "Chuẩn đầu ra: 1) Hiểu quy trình phát triển phần mềm (SDLC). 2) Thành thạo các mô hình phát triển: Waterfall, Agile/Scrum. 3) Biết cách thu thập yêu cầu và viết tài liệu đặc tả (SRS). 4) Biết thiết kế kiến trúc hệ thống (UML). 5) Hiểu về kiểm thử phần mềm (Testing)."
    ],
    [
        "topic" => "Hệ quản trị cơ sở dữ liệu",
        "title" => "Chuẩn đầu ra môn Hệ quản trị cơ sở dữ liệu",
        "content" => "Chuẩn đầu ra: 1) Hiểu kiến trúc của một hệ quản trị CSDL. 2) Thành thạo việc tạo và quản lý các đối tượng: Table, View, Index, Trigger, Stored Procedure. 3) Biết cách phân quyền và bảo mật CSDL. 4) Biết cách sao lưu và phục hồi dữ liệu (Backup/Restore). 5) Hiểu về xử lý giao dịch (Transaction)."
    ],
    [
        "topic" => "Khai phá dữ liệu",
        "title" => "Chuẩn đầu ra môn Khai phá dữ liệu",
        "content" => "Chuẩn đầu ra: 1) Hiểu quy trình khai phá dữ liệu (CRISP-DM). 2) Thực hiện được các bước tiền xử lý dữ liệu (làm sạch, chuẩn hóa). 3) Áp dụng được các thuật toán phân lớp (Classification), phân cụm (Clustering). 4) Biết cách đánh giá mô hình (Precision, Recall, F1-Score)."
    ]
];

// Các môn còn lại chưa có nội dung chi tiết thì để chung chung
$otherSubjects = [
    "Kiến trúc máy tính", "Lập trình C/C++ căn bản", "Hệ điều hành", 
    "Lập trình C/C++ nâng cao", "Phân tích và thiết kế giải thuật", "Mã nguồn mở",
    "Truyền và bảo mật thông tin", "An toàn thông tin"
];

$count = 0;
$stmt = $db->prepare("
    INSERT INTO learning_materials (title, content, source_type, topic) 
    VALUES (?, ?, 'document', ?)
");

// Chèn dữ liệu chi tiết
foreach ($subjects as $sub) {
    $check = $db->prepare("SELECT id FROM learning_materials WHERE topic = ?");
    $check->execute([$sub['topic']]);
    if (!$check->fetch()) {
        $stmt->execute([$sub['title'], $sub['content'], $sub['topic']]);
        $count++;
    }
}

// Chèn dữ liệu chung cho các môn còn lại
$fakeContent = "Tài liệu này tổng hợp các kiến thức cốt lõi và chuẩn đầu ra của môn học. Sinh viên cần nắm vững các khái niệm cơ bản và biết cách vận dụng vào giải quyết bài tập thực tế.";
foreach ($otherSubjects as $topic) {
    $check = $db->prepare("SELECT id FROM learning_materials WHERE topic = ?");
    $check->execute([$topic]);
    if (!$check->fetch()) {
        $stmt->execute(["Chuẩn đầu ra môn " . $topic, $fakeContent, $topic]);
        $count++;
    }
}

echo "<h2>Đã thêm thành công $count môn học vào Kho dữ liệu RAG!</h2>";
echo "<p>Bây giờ bạn có thể quay lại trang <a href='public/giao_vien/quan_ly_tai_lieu.php'>Quản lý Tài liệu</a> để xem.</p>";
?>