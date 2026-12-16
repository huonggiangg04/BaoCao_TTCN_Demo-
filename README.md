# Sổ tay hướng dẫn canh tác cà chua (PHP + MySQL)

Website thông tin về canh tác cà chua, gồm trang người xem và trang quản trị. Viết bằng PHP thuần (PDO) + MySQL, giao diện Bootstrap 5.

## Cài đặt (XAMPP)
1. Giải nén vào `C:\xampp\htdocs\tomato-guide` (đúng tên thư mục, nếu đổi tên thì sửa `base_url` trong `config/config.php`).
2. Bật **Apache** và **MySQL** trong XAMPP Control Panel.
3. Mở http://localhost/phpmyadmin → tab **Nhập (Import)** → chọn duy nhất `database.sql` → Thực hiện. File này tạo lược đồ, danh mục cần thiết, dữ liệu cà chua mẫu và các bảng cho tài khoản, lịch canh tác, bình luận, diễn đàn.
4. Đăng nhập quản trị bằng `admin` / `Tomato@123`. Khi import vào CSDL đã có, script có thể bổ sung cấu trúc còn thiếu và đặt lại mật khẩu admin về mặc định. Xem `docs/admin-login.md`, rồi **xóa file `setup_admin.php`** sau cài đặt.
5. Tạo tài khoản người trồng để thử lịch canh tác và diễn đàn. Muốn nạp 50 chủ đề mẫu cho mỗi chuyên mục, import lại `database.sql` sau khi tạo tài khoản người trồng hoạt động; phần này sẽ tự bỏ qua nếu chưa có tài khoản. Có thể đổi `@load_forum_sample_data` thành `0` trong file để bỏ qua dữ liệu diễn đàn mẫu.
6. Xem website: http://localhost/tomato-guide/ — Quản trị: http://localhost/tomato-guide/admin/login.php

Cần internet khi chạy vì Bootstrap tải từ CDN. Mật khẩu MySQL mặc định của XAMPP là rỗng; nếu khác, sửa `config/config.php`.

## Chức năng
**Người xem:** trang chủ; danh sách bài viết có tìm kiếm, lọc theo chuyên mục và giai đoạn sinh trưởng, phân trang; trang chi tiết bài viết (ảnh, bài liên quan, đếm lượt xem); xem và gửi bình luận sau khi đăng nhập; tra cứu sâu bệnh theo tên, loại và nhiều triệu chứng; tìm kiếm tổng hợp; diễn đàn cà chua có chuyên mục, tìm kiếm, chủ đề và trả lời.

**Quản trị:** quản trị viên đăng nhập/đăng xuất và quản lý tổng quan; thêm, xem, sửa, xóa bài viết (nháp/đăng, ảnh đại diện, nhiều ảnh), sâu bệnh (gắn triệu chứng, ảnh), triệu chứng, chuyên mục và giai đoạn sinh trưởng; quản lý thư viện ảnh. Người trồng có tài khoản và khu vườn cá nhân riêng.

**Cá nhân hóa:** tài khoản người trồng; lịch nhiều vụ lưu trong MySQL; mỗi vụ lưu vùng và cách trồng riêng; đánh dấu công việc; theo dõi giai đoạn cây; lưu ngày thu hoạch và sản lượng để so sánh các vụ cùng giống và điều kiện; gợi ý bài viết và sâu bệnh theo giai đoạn; bảng hỏi triệu chứng nhiều bước; nhật ký dấu hiệu sâu bệnh. Thành viên đăng nhập có thể mở chủ đề và trả lời trực tiếp trên diễn đàn. Danh mục giống chỉ gồm Savior/VT3, CVR9, Cherry NT10, Beef và Trang Nông TN30/TN24. Các mốc chín thiếu dữ liệu riêng được gắn nhãn ước tính.

## Cấu trúc thư mục
| Mảng / thư mục chính | Phụ trách | Phạm vi công việc |
|---|---|---|
| `database.sql`, `config/`, `includes/db.php` | Trung | Lược đồ, dữ liệu khởi tạo, cấu hình và kết nối CSDL |
| `admin/`, `setup_admin.php`, `includes/auth.php`, `includes/admin_*.php`, `includes/simple_crud.php`, `uploads/.htaccess` | Dũng | Đăng nhập và phân quyền; CRUD quản trị; luồng upload và bảo vệ tệp |
| `public/posts.php`, `public/post.php`, `public/pests.php`, `public/pest.php`, `public/search.php`, `public/_card.php`, `includes/functions_public.php`, `assets/js/diagnosis.js` | Quang Anh | Cẩm nang, tra cứu sâu bệnh, tìm kiếm và truy vấn nội dung công khai |
| `public/community*.php`, `public/account.php`, `public/register.php`, `includes/account_helpers.php`, `docs/`, `sample_data.sql` | Giang | Tài khoản và diễn đàn; báo cáo, ERD và tài liệu hướng dẫn |
| `public/index.php`, `public/calendar.php`, `public/garden*.php`, `public/quick_record.php`, `public/notifications.php`, `includes/garden_*.php`, `assets/css/`, `assets/img/`, `assets/js/app.js`, `assets/js/calendar.js`, `assets/js/garden-plus.js`, `includes/header.php`, `includes/footer.php`, `tests/` | Vũ | Giao diện chung; trang chủ sau đăng nhập, lịch, các chức năng khu vườn cá nhân và kiểm tra logic lịch |
| `includes/helpers.php` | Dũng (đầu mối), cả nhóm phối hợp | Hàm dùng chung về CSRF, escape, slug, upload và phân trang; báo các nhóm liên quan trước khi đổi chữ ký hoặc hành vi |

Mỗi người chủ động cập nhật các tệp thuộc mảng mình phụ trách. Thay đổi cấu trúc hoặc dữ liệu CSDL cần phối hợp với Trung; thay đổi hàm dùng chung cần báo các mảng đang sử dụng.

## Cách nhập nội dung bài viết
Trong ô Nội dung: dòng bắt đầu bằng `## ` là tiêu đề mục; dòng bắt đầu bằng `- ` là gạch đầu dòng; để trống một dòng để xuống đoạn mới. Nội dung luôn được escape, không chèn được HTML hay script.

## Bảo mật đã áp dụng
- PDO prepared statement cho mọi truy vấn (chống SQL injection); từ khóa LIKE được escape ký tự đặc biệt.
- `htmlspecialchars` khi in dữ liệu ra HTML (chống XSS); nội dung bài viết qua `render_content()`.
- CSRF token cho mọi form POST; mật khẩu băm bằng `password_hash`; `session_regenerate_id` khi đăng nhập; khóa 5 phút sau 5 lần đăng nhập sai.
- Upload ảnh: kiểm tra nội dung thật bằng `getimagesize` (không tin phần mở rộng), giới hạn dung lượng, đổi tên ngẫu nhiên; `uploads/.htaccess` chặn chạy PHP.

## Quy ước làm việc nhóm
- Tên bảng, cột: tiếng Anh, `snake_case`. Chỉ Trung được đổi cấu trúc bảng; cần thêm cột thì báo Trung.
- Mỗi người một nhánh: `trung-data`, `dung-admin`, `quanganh-public`, `giang-community`, `vu-garden-ui`. Chỉ Trung gộp vào `main`.
- Không commit `config/config.php` và ảnh trong `uploads/`. Đẩy code lên GitHub cuối mỗi buổi làm.

## Lưu ý
- Dữ liệu nội dung mẫu trong `database.sql` dùng để thử giao diện; cần đối chiếu với tài liệu có nguồn rõ ràng trước khi sử dụng làm nội dung chính thức.
- Khi triển khai lên hosting: đổi `base_url`, `db_*` trong `config/config.php`, xóa `setup_admin.php`, đổi mật khẩu admin.

## Yêu cầu môi trường
- PHP 8.x, PDO MySQL và mbstring; MySQL/MariaDB tương thích với dự án.
- Trình duyệt hiện đại có JavaScript.
- Internet cho Bootstrap CDN và API thời tiết Open-Meteo. Ảnh tải lên tối đa 10 MB mỗi tệp; nếu tải ảnh lỗi, kiểm tra `upload_max_filesize`, `post_max_size`, `max_allowed_packet`, quyền ghi và dung lượng CSDL.

## Kiểm thử đã thực hiện cho bản nâng cấp
- `php -l` cho mã PHP; `node --check assets/js/garden-plus.js`.
- `php tests/garden_logic_test.php`: 22 kiểm tra về ngày, ranh giới giai đoạn, mốc dự kiến, độ lệch và snapshot.
- Đã render trang chủ, lịch (vụ đang trồng/lịch sử), hồ sơ, thông báo và ghi nhận nhanh với dữ liệu giả lập; Chromium kiểm tra ba chế độ lịch, chuyển tháng, mở giai đoạn và điều hướng điện thoại. Bootstrap CDN không được tải trong lần kiểm tra này.
- Chưa kiểm thử tích hợp với MySQL thực tế, upload/ghi CSDL, API thời tiết trực tiếp hoặc toàn bộ quy trình admin do môi trường kiểm tra không có MySQL/PDO MySQL. Hãy kiểm tra trên XAMPP trước khi dùng dữ liệu quan trọng.

