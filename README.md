# AI Health Chatbot (Google Gemini Integration)

Plugin WordPress tích hợp AI (Google Gemini) để tư vấn sức khỏe chuyên nghiệp và hỗ trợ đặt lịch khám tự động qua giao diện Chatbot hiện đại.

## 🌟 Tính năng nổi bật

- **Tư vấn Y khoa AI**: Sử dụng mô hình Gemini 2.5/3.1 mới nhất (phiên bản 2026) để trả lời các thắc mắc về sức khỏe.
- **Hệ thống đặt lịch tự động**: Nhận diện ý định đặt lịch và thu thập thông tin (Tên, SĐT, Thời gian) thông qua hội thoại tự nhiên.
- **Giao diện Premium**: Sử dụng phong cách Glassmorphism (hiệu ứng kính mờ), màu sắc trang nhã và hiệu ứng mượt mà.
- **Quản trị chuyên sâu**: 
    - Quản lý lịch hẹn ngay trong Admin.
    - Cấu hình API Key, System Prompt, Màu sắc và Avatar cho Bot.
- **Hỗ trợ Markdown**: Hiển thị câu trả lời của AI dưới dạng danh sách, chữ in đậm giúp người bệnh dễ dàng nắm bắt thông tin.

## 🚀 Cài đặt

1.  Tải thư mục `ai-health-chatbot` vào đường dẫn `/wp-content/plugins/`.
2.  Kích hoạt plugin trong trang **Plugins** của WordPress.
3.  Truy cập **AI Chatbot > Cài đặt** để nhập **Gemini API Key**.

## 📝 Sử dụng

### Hiển thị Chatbot
Sử dụng Shortcode sau ở bất kỳ trang nào hoặc trong Widget Footer:
`[ai_health_chat]`

### Đặt lịch khám
Người dùng chỉ cần gõ các câu lệnh tự nhiên như:
- "Tôi muốn đặt lịch khám tim mạch."
- "Hẹn bác sĩ vào sáng mai lúc 9h."
- "Tôi bị đau đầu, muốn gặp bác sĩ."

### Quản lý lịch hẹn
Tất cả các yêu cầu đặt lịch sẽ xuất hiện trong **AI Chatbot > Lịch hẹn**. Bạn có thể xác nhận, hủy hoặc xem chi tiết triệu chứng của khách hàng.

## ⚙️ Cấu hình API

Plugin này được tối ưu cho **Google Gemini API v1beta** (phiên bản ổn định năm 2026).
- **Mô hình khuyến nghị**: `gemini-2.5-pro` hoặc `gemini-2.5-flash`.
- **Trường chỉ dẫn**: Sử dụng `system_instruction` để tối ưu hóa vai trò của AI.

## 👨‍💻 Tác giả
Phát triển bởi **Harry Moon**.

---
*Lưu ý: Chatbot này chỉ mang tính chất tham khảo thông tin y tế, không thay thế cho chẩn đoán của bác sĩ chuyên khoa.*
