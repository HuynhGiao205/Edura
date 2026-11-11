# Hệ thống Đánh giá Năng lực và Tự động Đánh giá bằng AI (Agentic RAG)

## 1. Giới thiệu
Đây là đồ án xây dựng hệ thống thi trắc nghiệm/tự luận, tích hợp Trí tuệ nhân tạo (LLM) để tự động chấm điểm và nhận xét bài làm của học viên. Hệ thống sử dụng kiến trúc **Agentic RAG** cho phép AI tự động truy xuất dữ liệu Rubric (tiêu chí chấm điểm) trong cơ sở dữ liệu để tăng độ chính xác.

## 2. Công nghệ sử dụng
- **Backend:** PHP thuần (Mô hình MVC cơ bản).
- **Database:** MySQL (MariaDB).
- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5, Chart.js.
- **AI Integration:** Groq API (Mô hình Llama 3), cURL.
- **Kiến trúc AI:** Agentic RAG (ReAct Pattern).

## 3. Cài đặt
1. Cài đặt XAMPP (PHP >= 8.1).
2. Clone hoặc copy thư mục dự án vào `htdocs/capstone-ai`.
3. Mở phpMyAdmin, tạo database `capstone_ai` và import file `database/schema.sql`.
4. Tạo file `.env` ở thư mục gốc với nội dung:
   ```env
   LLM_API_KEY=your_groq_api_key
   LLM_ENDPOINT=https://api.groq.com/openai/v1/chat/completions
   LLM_MODEL=llama-3.1-70b-versatile