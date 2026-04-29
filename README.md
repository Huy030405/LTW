# Đồ án Phân tích Thiết kế Hệ thống - Tích điểm Thế Giới Di Động

![Sơ đồ Use Case](./Image/usecase.png)

Dự án mô phỏng giao diện (UI Demo) cho hệ thống quản lý và tích điểm thành viên dành cho Thế Giới Di Động (TGDĐ). Hệ thống bao gồm đầy đủ các phân hệ từ phía khách hàng, nhân viên bán hàng (POS), quản trị viên đến quản lý kho.

## 📂 Cơ cấu thư mục

Dự án được chia thành 5 khu vực chính:

1.  **[Phân hệ Khách hàng (Web/App)](./1.%20Ph%C3%A2n%20h%E1%BB%87%20Kh%C3%A1ch%20h%C3%A0ng%20(Web/App)/)**: Dành cho người dùng cuối tra cứu sản phẩm, giỏ hàng, hồ sơ cá nhân và hạng thẻ.
2.  **[POS (Nhân viên)](./2.%20POS%20(Nh%C3%A2n%20vi%C3%AAn)/)**: Giao diện dành cho nhân viên tại cửa hàng để thực hiện bán hàng, tra cứu khách hàng và in hóa đơn.
3.  **[Admin (Quản trị)](./3.%20Admin%20(Qu%E1%BA%A3n%20tr%E1%BB%8B)/)**: Công cụ quản lý dành cho Manager để cấu hình tỷ lệ tích điểm, quản lý người dùng và xem báo cáo loyalty.
4.  **[Kho Đối tác](./4.%20Kho%20%C4%90%E1%BB%91i%20t%C3%A1c/)**: Quản lý tồn kho, nhập hàng và danh sách nhà cung cấp.
5.  **[Trang phụ](./5.%20Trang%20ph%E1%BB%A5/)**: Chứa Sitemap tổng hợp và các trang lỗi.

## Cách chạy Demo

1.  Tải toàn bộ thư mục về máy.
2.  Truy cập vào thư mục `5. Trang phụ`.
3.  Mở file **[index.html](./5.%20Trang%20ph%E1%BB%A5/index.html)** bằng trình duyệt web. Đây là trang Sitemap tổng hợp giúp bạn điều hướng đến tất cả 40 màn hình demo của hệ thống.

## Cấu hình gửi OTP qua Gmail

Hệ thống đã hỗ trợ gửi OTP cho:

- Xác thực email hồ sơ người dùng
- Quên mật khẩu

Để gửi email thật, cấu hình trong [backend/config/database.php](backend/config/database.php):

- `MAIL_DRIVER = 'smtp'` (hoặc giữ `auto`)
- `SMTP_HOST = 'smtp.gmail.com'`
- `SMTP_PORT = 465`
- `SMTP_SECURE = 'ssl'`
- `SMTP_USERNAME = '<gmail-cua-ban>@gmail.com'`
- `SMTP_PASSWORD = '<gmail-app-password>'`

Lưu ý:

- Gmail yêu cầu App Password (bật xác minh 2 bước trước khi tạo App Password).
- Ở môi trường demo/local có thể giữ `MAIL_ENABLE_OTP_DEBUG = 1` để nhận thêm `otp_debug` khi SMTP chưa hoạt động.
- Trên production nên đặt `MAIL_ENABLE_OTP_DEBUG = 0`.


## 📸 Tài nguyên

-   Toàn bộ hình ảnh avatar người dùng được lưu trữ tại thư mục `/Image`.
-   Sử dụng hình ảnh trực tiếp từ CDN của TGDĐ, Cellphones để đảm bảo tính thực tế của sản phẩm.

---
*Dự án thực hiện cho học phần.*