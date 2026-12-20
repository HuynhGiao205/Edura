# Edura AI – Hệ thống đánh giá năng lực và đánh giá tự động bằng AI dựa trên mô hình ngôn ngữ lớn, Agentic RAG và dữ liệu học tập đa nguồn

## 1. Giới thiệu

Edura AI là hệ thống hỗ trợ giảng viên đánh giá năng lực người học và tự động chấm điểm bài làm bằng trí tuệ nhân tạo. Hệ thống ứng dụng mô hình ngôn ngữ lớn (LLM), Agentic RAG và dữ liệu học tập đa nguồn nhằm hỗ trợ quá trình đánh giá.

AI đóng vai trò hỗ trợ giảng viên, không thay thế quyết định chuyên môn của giảng viên.

## 2. Công nghệ sử dụng

- **Backend:** PHP.
- **Cơ sở dữ liệu:** MySQL/MariaDB.
- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5.
- **Biểu đồ:** Chart.js.
- **AI:** Groq API, mô hình `openai/gpt-oss-120b`.
- **Kiến trúc:** Agentic RAG.

## 3. Chức năng chính

### Quản trị viên
- Quản lý tài khoản giảng viên và sinh viên.
- Theo dõi thống kê hệ thống.
- Quản lý và cấu hình chế độ bảo trì.

### Giảng viên
- Quản lý học phần và lớp học.
- Quản lý chuẩn đầu ra và tiêu chí đánh giá.
- Quản lý tài liệu, câu hỏi và bài tập.
- Theo dõi bài nộp và chấm điểm bằng AI.
- Xem xét và công bố kết quả đánh giá.

### Sinh viên
- Tham gia làm bài tập và bài kiểm tra.
- Theo dõi lịch sử làm bài và kết quả.
- Tra cứu thông tin qua trợ lý AI.

## 4. Yêu cầu môi trường

- XAMPP.
- PHP từ 8.1 trở lên.
- MySQL hoặc MariaDB.
- PHP extensions: `PDO`, `pdo_mysql`, `curl`, `mbstring`.
- Trình duyệt web hiện đại.

Các thư viện PHP hiện được cung cấp trong thư mục `vendor`. Dự án chưa sử dụng `composer.json` và `composer.lock` để cài đặt lại thư viện.

## 5. Cài đặt

### Bước 1. Lấy mã nguồn

Clone dự án vào thư mục `htdocs`:

```bash
git clone https://github.com/HuynhGiao205/Edura.git
```

Đảm bảo thư mục dự án có tên `Edura`.

### Bước 2. Tạo cơ sở dữ liệu

1. Khởi động Apache và MySQL trong XAMPP.
2. Mở `http://localhost/phpmyadmin`.
3. Tạo database tên `edura`.
4. Chọn database vừa tạo.
5. Import file `database/edura_schema_public.sql`.

File SQL công khai cung cấp cấu trúc bảng, không chứa tài khoản mẫu.

### Bước 3. Cấu hình môi trường

Tạo file `.env` tại thư mục gốc dự án:

```env
DB_HOST=localhost
DB_NAME=edura
DB_USER=root
DB_PASS=

LLM_API_KEY=your_groq_api_key
LLM_ENDPOINT=https://api.groq.com/openai/v1/chat/completions
LLM_MODEL=openai/gpt-oss-120b
```

Thay `your_groq_api_key` bằng API key của bạn.

Điều chỉnh thông tin database theo cấu hình MySQL trên máy.

### Bước 4. Tạo tài khoản quản trị

Sau khi import database, chạy công cụ khởi tạo tài khoản quản trị bằng PHP CLI:

```bash
php scripts/create_admin.php
```

Công cụ chỉ tạo tài khoản admin khi database chưa có tài khoản quản trị. Không sử dụng công cụ này để xóa hoặc thay thế tài khoản hiện có.

### Bước 5. Truy cập hệ thống

- Trang chủ: `http://localhost/Edura/public/trang_chu.php`
- Đăng nhập: `http://localhost/Edura/public/dang_nhap.php`

Đăng nhập bằng tài khoản quản trị đã được khởi tạo.

## 6. Cấu trúc thư mục

```text
Edura/
├── config/                 # Cấu hình hệ thống và database
├── database/               # SQL schema công khai
├── public/                 # Giao diện và điểm truy cập
│   ├── admin/              # Chức năng quản trị
│   ├── api/                # API
│   ├── assets/             # CSS, JavaScript, tài nguyên
│   ├── giang_vien/         # Chức năng giảng viên
│   ├── sinh_vien/          # Chức năng sinh viên
│   └── uploads/            # Tệp tải lên
├── scripts/                # Công cụ hỗ trợ quản trị
├── src/                    # Logic nghiệp vụ và các module
├── vendor/                 # Thư viện PHP
├── .env                    # Cấu hình môi trường
├── .gitignore
├── .htaccess
└── README.md
```

## 7. Lưu ý bảo mật

- Không đưa file `.env` lên GitHub.
- Không công khai database dump chứa dữ liệu cá nhân hoặc tài khoản.
- Không đưa tài liệu tải lên của người dùng vào repository.
- Không sử dụng tài khoản MySQL có quyền quản trị trong môi trường triển khai thực tế.
- Tắt hiển thị lỗi PHP trên môi trường production.
- Sử dụng HTTPS khi triển khai.
- Giữ các thư mục nội bộ như `config`, `database`, `scripts`, `src` và `vendor` không thể truy cập trực tiếp từ web.

## 8. Định hướng phát triển

- Hoàn thiện khả năng truy xuất dữ liệu học tập đa nguồn.
- Nâng cao độ chính xác và khả năng giải thích kết quả chấm điểm AI.
- Mở rộng báo cáo đánh giá năng lực.
- Tối ưu hiệu năng và trải nghiệm người dùng.
