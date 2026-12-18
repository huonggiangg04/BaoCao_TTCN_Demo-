# Báo cáo phân tích hệ thống Sổ tay canh tác cà chua

## 1. Phạm vi và kiến trúc tổng quan

Báo cáo này mô tả mã nguồn trong `admin/`, `public/`, `includes/`, `config/`, `assets/`, `docs/`, `tests/`, cùng các tệp SQL và tệp khởi tạo ở thư mục gốc. Đây là phân tích tĩnh mã hiện có; không chạy ứng dụng hoặc cơ sở dữ liệu.

Website được viết bằng PHP thuần, dùng PDO để truy cập MySQL/MariaDB, HTML được dựng trong PHP, JavaScript bổ sung tương tác trình duyệt, Bootstrap 5 làm nền giao diện và CSS riêng tạo phong cách. Người dùng truy cập trực tiếp từng tệp PHP; dự án không có router hay framework trung tâm.

Hệ thống có bốn nhóm chức năng: (1) cẩm nang và tra cứu công khai; (2) quản trị bài viết, sâu bệnh, triệu chứng, chuyên mục, giai đoạn và ảnh; (3) tài khoản người trồng, bình luận và diễn đàn; (4) khu vườn cá nhân với lịch, công việc, nhật ký, theo dõi sâu bệnh và lịch sử vụ. Admin và farmer dùng chung bảng `users`, được phân biệt bằng role và session riêng.

Ảnh nội dung công khai lưu tệp trong `uploads/`. Ảnh nhật ký vườn lưu dạng BLOB trong MySQL, chỉ được phát qua PHP sau khi xác minh quyền sở hữu. Dữ liệu nội dung, tài khoản, forum, kế hoạch và tiến độ lưu trong CSDL.

## 2. Luồng xử lý chung

1. Apache chạy tệp được yêu cầu, ví dụ `public/posts.php` hoặc `admin/posts.php`.
2. Trang nạp các helper cần thiết. `helpers.php` nạp `db.php`, cấu hình cookie và khởi động session.
3. Trang lấy người dùng hiện tại, kiểm tra role/quyền sở hữu, xác minh CSRF cho POST và xác thực dữ liệu đầu vào.
4. `q()` chuẩn bị câu lệnh PDO, gắn tham số và chạy truy vấn.
5. PHP dựng HTML từ dữ liệu truy vấn; header/footer dùng chung tạo khung giao diện.
6. JavaScript/CSS bổ sung menu, xác nhận, xem trước ảnh, đổi chế độ lịch và các tương tác khác.
7. POST thường ghi DB/tệp, đặt flash message rồi redirect sang GET để tránh gửi lại form khi refresh.

Mã truy vấn và giao diện thường nằm cạnh nhau trong tệp trang. Các helper trong `includes/` gom những hành vi dùng chung.

## 3. Luồng nghiệp vụ

### 3.1 Khách tra cứu nội dung

- `public/index.php` hiển thị trang chủ, các lối tắt, giai đoạn, triệu chứng nhanh và chuyên mục. Các danh mục/giai đoạn/triệu chứng lấy từ CSDL.
- `public/posts.php` nhận từ khóa, ID chuyên mục, ID giai đoạn và trang; `get_posts()` chỉ lấy bài `published`. Kết quả dùng template `public/_card.php`.
- `public/post.php` tìm theo slug, tăng lượt xem tối đa một lần mỗi session, render nội dung an toàn, ảnh, nguồn, bài liên quan và bình luận đã duyệt. Farmer có thể lưu bài và gửi bình luận. Bình luận hiện được tạo ở trạng thái `approved`, hiển thị ngay.
- `public/search.php` tra đồng thời bài hướng dẫn và hồ sơ sâu bệnh theo từ khóa, giới hạn kết quả gần nhất.
- `public/pests.php` cung cấp hình cây có vùng tương tác, cho chọn bộ phận và nhiều triệu chứng. GET được gửi tới `search_pests()`, hàm đếm số triệu chứng khớp rồi xếp giảm dần. Hồ sơ chỉ cần khớp ít nhất một dấu hiệu để xuất hiện; đây là đối chiếu tham khảo, không phải mô hình chẩn đoán chắc chắn.
- `public/pest.php` hiển thị hồ sơ sâu/bệnh, ảnh, triệu chứng, mô tả, nguyên nhân, phòng/trừ và nguồn. Người dùng đăng nhập có thể lưu dấu hiệu nghi ngờ vào một vụ.

### 3.2 Quản trị

- `admin/login.php` xác minh CSRF, gọi `attempt_admin_login()` và chuyển tới dashboard khi thành công.
- `admin/index.php` tổng hợp bài đăng/nháp, sâu bệnh, triệu chứng, ảnh, lượt xem, bài xem nhiều và cập nhật gần đây.
- `admin/posts.php` và `admin/pests.php` là danh sách, tìm kiếm/lọc, liên kết sửa và xóa bằng POST có CSRF.
- `admin/post_edit.php` tạo/sửa bài, tạo slug duy nhất, chọn chuyên mục/giai đoạn, đặt nháp/đăng, upload thumbnail và ảnh bài. Ảnh clipboard được gửi bằng AJAX, nội dung nhận marker `[[image:tenfile.jpg]]`; `render_content()` chỉ render marker có định dạng hợp lệ.
- `admin/pest_edit.php` tạo/sửa hồ sơ, nối nhiều triệu chứng qua `pest_symptoms`, upload nhiều ảnh và lưu nguồn.
- `admin/categories.php`, `admin/stages.php`, `admin/symptoms.php` khai báo cấu hình cho hàm CRUD dùng chung `simple_crud()`.
- `admin/images.php` hợp nhất thumbnail và ảnh trong bảng `images`, phân nhóm, phân trang, gỡ liên kết hoặc xóa file không còn dùng. Trang còn đăng ký các marker ảnh inline cũ vào thư viện.
- Trang quản trị kiểm tra `current_admin()` qua `require_login()`. Tên hàm `require_login()` ở đây có nghĩa yêu cầu phiên quản trị; farmer dùng `current_user()`.

### 3.3 Tài khoản farmer

- `public/register.php` kiểm tra username 3–50 ký tự gồm chữ/số/dấu chấm/gạch dưới, tên hiển thị, email tùy chọn và mật khẩu từ 8 ký tự. Mật khẩu dùng `password_hash()`. Tài khoản tạo có role `farmer` và được đăng nhập ngay.
- `public/account.php` xử lý đăng nhập/đăng xuất, sửa username, tên hiển thị, email, bio và ảnh đại diện. Avatar cũ bị xóa nếu không còn được tài khoản nào tham chiếu.
- `includes/account_helpers.php` chỉ cho chuyển hướng trở lại các đích nội bộ cho phép: bài viết, cộng đồng, tạo chủ đề hoặc lịch.
- `includes/auth.php` nạp user từ session và kiểm tra lại role/trạng thái hoạt động trong CSDL. Chỉ một ngữ cảnh auth tồn tại mỗi lần: admin đăng nhập sẽ bỏ phiên farmer và ngược lại. Có di trú session cũ dùng `user_id`.
- Sai mật khẩu 5 lần khóa thử lại 5 phút theo session hiện tại, không phải bộ đếm tập trung theo tài khoản/IP.

### 3.4 Diễn đàn

- `public/community.php` liệt kê chủ đề, lọc theo chuyên mục/từ khóa, sắp xếp theo mới nhất hoặc hoạt động, phân trang và hiển thị thống kê.
- `public/community_new.php` yêu cầu farmer. Cho chọn chuyên mục, tiêu đề, nội dung và chèn một ảnh tại marker `[[Ảnh]]`. Khi mở từ ghi nhận vườn, nội dung mẫu được điền sẵn nhưng người dùng tự xem/sửa trước khi công khai.
- `public/community_thread.php` hiển thị chủ đề và tối đa 200 câu trả lời, tăng lượt xem một lần mỗi session. Tác giả được xóa nội dung của mình; người khác có thể vote hữu ích/theo dõi chủ đề.
- `public/community_profile.php` hiển thị hồ sơ farmer đang hoạt động, số chủ đề/trả lời và tối đa 5 chủ đề gần nhất.
- `public/notifications.php` tạo thông báo nội bộ từ công việc đến hạn, lịch kiểm tra sâu bệnh, phản hồi trên chủ đề của người dùng/theo dõi. Trạng thái đã đọc lưu ở `garden_notice_reads`; đây không phải email hay push notification.

### 3.5 Khu vườn cá nhân

- Khách chưa đăng nhập vào `public/calendar.php` chỉ thấy trang xem trước và yêu cầu đăng nhập. Farmer có thể lập nhiều vụ gồm tên, giống, ngày gieo, vùng và cách trồng.
- Danh mục giống trong SQL có năm nhóm: Savior/VT3, CVR9, Cherry NT10, Beef, Trang Nông TN30/TN24. Khoảng thu hoạch và ghi chú nguồn/mức độ chứng cứ lưu trong `tomato_varieties`; đây là mốc ước tính.
- `garden_plans` lưu vụ và chủ sở hữu. Trạng thái là active/completed/archived. `garden_plan_tasks` ghi mốc đã hoàn thành.
- `gp_base_starts()` tính các mốc giai đoạn từ ngày gieo; `stage_override` cho phép farmer điều chỉnh theo quan sát. `gp_templates()` định nghĩa 12 mốc mặc định.
- `garden_schedule_adjustments` lưu độ lệch lịch theo giai đoạn; `garden_completed_schedule` lưu snapshot ngày của mốc đã hoàn tất để thay đổi lịch sau này không làm trôi lịch sử.
- `public/calendar.php` dựng dữ liệu vụ, timeline, hướng dẫn theo giai đoạn/giống/phương pháp, bài gợi ý, dịch hại cần quan sát, nhật ký dấu hiệu và lịch sử. Tệp xử lý một số POST lõi; form tính năng mở rộng chuyển tới `garden_action.php`.
- `public/garden_action.php` xử lý sở thích, đánh dấu thông báo, lưu bài, theo dõi forum, vote, toggle việc, điều chỉnh lịch, số cây, nhật ký/ảnh, ghi nhận sâu bệnh và ngày kiểm tra lại. Khi thao tác theo vụ, kiểm tra `plan_id` gắn với user hiện tại.
- `garden_observations` lưu mức độ, ngày, mô tả và hồ sơ dịch hại tùy chọn. `garden_followups` lưu ngày tái kiểm tra và kết quả.
- `garden_journal` lưu loại ghi nhận, ghi chú, chiều cao, hoa/quả và ảnh BLOB. `public/garden_photo.php` kiểm tra quyền sở hữu vụ/MIME rồi mới trả ảnh riêng tư.
- Hoàn tất vụ lưu ngày thu hoạch đầu và sản lượng; dữ liệu lịch sử dùng cho thống kê và so sánh. Xóa vụ sẽ xóa dữ liệu con qua khóa ngoại `ON DELETE CASCADE`.
- `public/index.php` khi farmer đăng nhập thay trang chủ khách bằng `includes/garden_dashboard.php`: KPI, vụ đang xem, việc đến hạn, gợi ý và thời tiết. Open-Meteo chỉ được gọi khi người dùng bấm nút.
- `public/garden.php` là hồ sơ/thiết lập, thống kê vụ, thành tựu, bài đã lưu và chủ đề theo dõi. `public/quick_record.php` là lối tắt chọn vụ và mở form ghi nhận.

## 4. Mô hình dữ liệu

`database.sql` tạo CSDL `tomato_guide`, charset `utf8mb4`, bảng InnoDB, chỉ mục và khóa ngoại. Có 30 bảng:

| Nhóm | Bảng | Ý nghĩa |
|---|---|---|
| Tài khoản | `roles`, `users` | Vai trò, username, password hash, hồ sơ, trạng thái hoạt động. |
| Nội dung | `categories`, `growth_stages`, `posts` | Phân loại, giai đoạn, tác giả, nội dung, nguồn, trạng thái, lượt xem. |
| Tra cứu | `pests`, `symptoms`, `symptom_body_parts`, `pest_symptoms` | Hồ sơ sâu/bệnh, triệu chứng, bộ phận và quan hệ nhiều-nhiều. |
| Ảnh công khai | `images` | Tên tệp, alt text, liên kết bài/sâu bệnh/triệu chứng/người upload. |
| Khu vườn lõi | `tomato_varieties`, `garden_plans`, `garden_plan_tasks`, `garden_observations` | Giống, vụ, tiến độ mốc và theo dõi dịch hại. |
| Bình luận | `post_comments` | Bình luận, trạng thái và người duyệt. |
| Diễn đàn | `forum_categories`, `forum_threads`, `forum_replies` | Chuyên mục, chủ đề, lượt xem/ghim, trả lời và ảnh. |
| Vườn mở rộng | `garden_preferences`, `garden_schedule_adjustments`, `garden_journal`, `garden_plan_details`, `garden_followups`, `garden_custom_tasks` | Sở thích, điều chỉnh lịch, nhật ký, số cây, tái kiểm tra, việc tự thêm. |
| Lưu/nhắc | `garden_saved_posts`, `garden_read_posts`, `garden_forum_follows`, `garden_reply_votes`, `garden_notice_reads`, `garden_completed_schedule` | Bài lưu/đã đọc, theo dõi forum, vote, đã đọc thông báo, snapshot lịch. |

Quan hệ chính: role 1-n users; category/giai đoạn 1-n posts; pest n-n symptoms qua `pest_symptoms`; symptom n-n bộ phận qua `symptom_body_parts`; user 1-n plans, threads, replies/comments; plan 1-n tasks, observations, nhật ký/việc tự thêm; thread 1-n replies. Khóa ngoại bảo toàn dữ liệu và xóa dây chuyền dữ liệu phụ tương ứng.

Một số trang tự kiểm tra/sửa schema khi chạy: `get_symptoms()`/`simple_crud()`/`admin/images.php` thêm `images.symptom_id` nếu thiếu; `community_thread.php` thêm `forum_replies.image_path`; `calendar.php` sửa ENUM `stage_override`. `gp_ready()` kiểm tra đủ 12 bảng mở rộng. Cài chuẩn vẫn nên nhập `database.sql`; migration trong request cần quyền ALTER và có thể tạo khác biệt giữa môi trường.

## 5. Giải thích từng tệp

### 5.1 Thư mục gốc, cấu hình và tài liệu

| Tệp | Vai trò và tác dụng |
|---|---|
| `index.php` | Chuyển hướng từ thư mục gốc tới `public/index.php`. |
| `config/config.php` | Cấu hình MySQL, `base_url`, thư mục upload và giới hạn ảnh 10 MiB; đổi khi chuyển môi trường. |
| `database.sql` | Tạo schema, admin mặc định, danh mục/giai đoạn, giống, dữ liệu mẫu, forum và bảng mở rộng; đoạn upsert admin đặt lại mật khẩu mặc định nếu nhập lại. |
| `sample_data.sql` | Dump dữ liệu nội dung cơ bản, không tạo schema; nhập sau `database.sql`. Các tên ảnh chỉ là tham chiếu, ảnh thật không có trong repo hiện tại. |
| `setup_admin.php` | Tạo admin mặc định nếu chưa có; không đổi mật khẩu tài khoản đã tồn tại. In credential, nên xóa sau cài đặt. |
| `.gitignore` | Bỏ qua nội dung upload, session, log và tệp rác, nhưng giữ `.gitkeep` và `.htaccess`. |
| `.vscode/settings.json` | Thêm PHP XAMPP vào PATH terminal tích hợp VS Code trên Windows. |
| `README.md` | Hướng dẫn cài XAMPP, import SQL, tài khoản, chức năng, bảo mật, thư mục và kiểm tra; một số mô tả lịch đã cũ. |
| `docs/admin-login.md` | Ghi credential mặc định và lưu ý import SQL có thể reset password, xóa setup script. |
| `docs/erd.mmd` | ERD Mermaid dạng văn bản, thể hiện quan hệ lõi nhưng thiếu một số bảng mở rộng gần đây. |
| `docs/.gitkeep` | Giữ thư mục docs trong Git. |
| `tests/garden_logic_test.php` | Kiểm tra CLI không cần DB cho ngày, tuổi, ranh giới giai đoạn và dịch/snapshot lịch. |

### 5.2 Từng tệp trong `admin/`

| Tệp | Vai trò và tác dụng |
|---|---|
| `admin/login.php` | Form đăng nhập quản trị có CSRF. |
| `admin/logout.php` | POST có CSRF, hủy phiên admin và chuyển về login. |
| `admin/index.php` | Dashboard số liệu, bài xem nhiều/cập nhật gần đây và lối tắt tạo nội dung. |
| `admin/posts.php` | Danh sách bài, tìm kiếm/lọc trạng thái, phân trang, sửa/xóa bài và ảnh. |
| `admin/post_edit.php` | Tạo/sửa bài, validation, slug, trạng thái, chuyên mục/giai đoạn, thumbnail/ảnh và AJAX clipboard. |
| `admin/pests.php` | Danh sách sâu/bệnh, tìm tên, đếm triệu chứng/ảnh, sửa/xóa. |
| `admin/pest_edit.php` | Tạo/sửa hồ sơ, liên kết triệu chứng và ảnh. |
| `admin/categories.php` | Cấu hình cho CRUD chuyên mục: tên/mô tả/thứ tự/slug. |
| `admin/stages.php` | Cấu hình CRUD giai đoạn: tên/mô tả/thứ tự/slug. |
| `admin/symptoms.php` | Cấu hình CRUD triệu chứng, bộ phận cây và ảnh minh họa. |
| `admin/images.php` | Thư viện ảnh hợp nhất thumbnail và bản ghi ảnh, phân nhóm, phân trang và xóa/gỡ. |

### 5.3 Từng tệp trong `public/`

| Tệp | Vai trò và tác dụng |
|---|---|
| `public/index.php` | Trang chủ khách hoặc dashboard farmer sau đăng nhập. |
| `public/posts.php` | Danh sách bài công khai, tìm kiếm/lọc/phân trang. |
| `public/_card.php` | Template thẻ bài dùng chung, yêu cầu biến `$p`. |
| `public/post.php` | Chi tiết bài, render an toàn, ảnh, nguồn, bài liên quan, lưu bài và bình luận. |
| `public/search.php` | Tìm kiếm tổng hợp bài hướng dẫn và hồ sơ sâu bệnh. |
| `public/pests.php` | Giao diện tra cứu đa triệu chứng; hình cây và SVG hotspot đặt trực tiếp trong tệp; nạp `diagnosis.js`. |
| `public/pest.php` | Chi tiết hồ sơ sâu/bệnh và form lưu dấu hiệu vào vườn. |
| `public/account.php` | Đăng nhập/đăng xuất, hồ sơ farmer, sửa thông tin và avatar. |
| `public/register.php` | Tạo tài khoản farmer, kiểm tra đầu vào, hash password, đăng nhập tức thời. |
| `public/community.php` | Danh sách forum, tìm kiếm/lọc/sắp xếp/phân trang và thống kê. |
| `public/community_new.php` | Tạo chủ đề, chèn ảnh, bản nháp chia sẻ từ ghi nhận vườn. |
| `public/community_thread.php` | Chi tiết chủ đề/trả lời, ảnh, lượt xem, xóa nội dung của tác giả, theo dõi/vote. |
| `public/community_profile.php` | Hồ sơ công khai farmer và chủ đề gần đây. |
| `public/calendar.php` | Trang lịch DB-backed: tạo/sửa/hoàn tất/lưu trữ vụ, timeline, hướng dẫn, quan sát và lịch sử. Xử lý một số POST lõi. |
| `public/garden_action.php` | Bộ xử lý POST cho tính năng vườn mở rộng, xác minh CSRF/quyền sở hữu và ghi dữ liệu. |
| `public/garden.php` | Thiết lập, thống kê, thành tựu, bài lưu và chủ đề theo dõi. |
| `public/garden_photo.php` | Endpoint BLOB ảnh riêng tư, chỉ trả ảnh thuộc vụ của user hiện tại. |
| `public/quick_record.php` | Lối tắt chọn vụ và mở form ghi nhận nhanh/tra cứu. |
| `public/notifications.php` | Hiển thị/đánh dấu thông báo trong website. |

### 5.4 Từng tệp trong `includes/`

| Tệp | Vai trò và tác dụng |
|---|---|
| `includes/db.php` | Nạp config, tạo một PDO dùng chung, cấu hình UTF-8/exception/native prepare; `q()` là wrapper prepare/execute. |
| `includes/helpers.php` | Session, escape HTML, URL/redirect, flash, CSRF, slug, excerpt, LIKE escape, render nội dung, phân trang, upload/xóa ảnh. |
| `includes/auth.php` | Nạp user/admin từ session, role, tương thích session cũ, login lockout, đổi session ID và logout. |
| `includes/account_helpers.php` | Chọn đích nội bộ sau đăng nhập/đăng ký. |
| `includes/functions_public.php` | Truy vấn danh mục, giai đoạn, triệu chứng, bài/ảnh/bài liên quan/lượt xem và sâu bệnh. |
| `includes/simple_crud.php` | CRUD dùng chung cho category/stage/symptom; kiểm tra whitelist bảng, field, quan hệ, slug, ảnh và transaction. |
| `includes/header.php` | Header public, auth context, nav, tìm kiếm, thông báo chưa đọc, Bootstrap/CSS và mở `<main>`. |
| `includes/footer.php` | Footer public, thanh điều hướng farmer trên di động và nạp JS. |
| `includes/admin_header.php` | Kiểm tra admin, dựng navbar/layout quản trị và nạp CSS; hiện cũng tự đóng main/body/html và nạp JS. |
| `includes/admin_footer.php` | Đóng main/body/html và nạp JS lần nữa; hiện lặp với phần cuối admin_header. |
| `includes/garden_plus.php` | Helper ngày/giai đoạn/mốc, snapshot, truy vấn plan/tasks/journal/recommendations và tính thông báo. |
| `includes/garden_ui.php` | Các form và component HTML tái sử dụng cho khu vườn: stage nav, task row, journal card, diagnosis form. |
| `includes/garden_dashboard.php` | Nội dung dashboard farmer: thời tiết, KPI, vụ hiện tại, việc đến hạn, tư vấn và gợi ý. |
| `includes/garden_calendar_views.php` | Chuyển đổi hành trình/tháng/danh sách, truyền JSON lịch tháng cho JS. |
| `includes/garden_phase_extra.php` | Form việc tự thêm, nhật ký/ảnh và danh sách ghi nhận theo giai đoạn. |

### 5.5 Từng tệp trong `assets/` và `uploads/`

| Tệp | Vai trò và tác dụng |
|---|---|
| `assets/js/app.js` | Date input/date picker, menu mobile, xác nhận form và xem trước ảnh client-side. |
| `assets/js/diagnosis.js` | Đồng bộ chọn bộ phận cây/triệu chứng, cập nhật xem trước và chặn gửi khi chưa chọn dấu hiệu. |
| `assets/js/garden-plus.js` | Đổi chế độ lịch, dựng lịch tháng, gọi Open-Meteo theo thao tác người dùng và xem trước độ lệch lịch. |
| `assets/js/calendar.js` | Prototype lịch cũ dùng `localStorage`, định nghĩa mốc theo giống; không được trang nào hiện nạp. Lịch thật là PHP/MySQL. |
| `assets/css/style.css` | Stylesheet lớn: màu, header/footer responsive, trang chủ, forum, account, tra cứu, calendar, admin, form và breakpoint. |
| `assets/css/garden-plus.css` | CSS cho dashboard, KPI, journal, lịch tháng, album, thông báo, thời tiết, nav và focus khu vườn. |
| `assets/img/Tomato_tree.png` | Hình cây nền cho các vùng SVG tương tác ở trang tra cứu triệu chứng. |
| `assets/img/.gitkeep`, `assets/js/.gitkeep` | Giữ thư mục trống trong Git. |
| `uploads/.htaccess` | Apache chặn thực thi file PHP và tắt directory listing trong uploads. |
| `uploads/.gitkeep` | Giữ thư mục upload; file ảnh thực tế bị `.gitignore` bỏ qua. |

## 6. Bảo mật và dữ liệu

- PDO prepared statements bảo vệ giá trị truy vấn; tên bảng ghép động bị whitelist hoặc lấy từ cấu hình nội bộ.
- `e()` dùng `htmlspecialchars`; nội dung bài render dạng cấu trúc văn bản đơn giản, escape từng dòng; không nhận HTML tự do.
- Form POST dùng CSRF token; mật khẩu hash bằng `password_hash()`/verify bằng `password_verify()`; đổi session ID khi login/logout.
- Upload mặc định kiểm tra lỗi, kích thước, MIME thực qua `getimagesize()`, chỉ nhận JPG/PNG/GIF/WEBP và đổi tên ngẫu nhiên. `.htaccess` giảm nguy cơ thực thi script trên Apache.
- Các tác vụ vườn kiểm tra quyền sở hữu vụ; ảnh BLOB kiểm tra user/vụ/MIME; thao tác xóa forum giới hạn tác giả.
- Session cookie đặt `httponly` và `SameSite=Lax`; mã hiện chưa đặt cờ `secure`, cần rà soát khi triển khai HTTPS.

## 7. Những điểm cần lưu ý

1. **Đóng HTML quản trị lặp:** `admin_header.php` đóng `main`, nạp JS và đóng `body/html` trước khi trang con in nội dung; `admin_footer.php` lặp lại các thẻ đóng. Trình duyệt có thể tự sửa DOM nhưng cấu trúc không hợp lệ.
2. **Test lệch số mốc:** `gp_templates()` tạo 12 mốc, còn `tests/garden_logic_test.php` khẳng định 10. Test hiện không khớp mã; README ghi 22 kiểm tra và cũng cần đồng bộ khi sửa.
3. **Snapshot mốc ngày âm:** `gp_task_day()` có thể trả `-14`/`-3`, nhưng `garden_completed_schedule.scheduled_day` là `SMALLINT UNSIGNED`. Đánh dấu hoàn tất mốc chuẩn bị đất không tương thích với kiểu này; strict SQL có thể từ chối, chế độ khác có thể ép giá trị.
4. **Hai thế hệ lịch:** `assets/js/calendar.js` là prototype localStorage không được nạp; lịch đang chạy là PHP/MySQL. README còn nhắc JS cũ.
5. **Migration khi mở trang:** một số trang chạy ALTER TABLE nếu thiếu cột/enum, cần quyền DDL và có thể gây lỗi/chậm ở hosting hạn chế. Nên nhập schema chuẩn trước.
6. **Giới hạn ảnh chưa đồng nhất:** đa số upload dùng 10 MiB; `community_new.php` truyền `0` vào helper làm tắt giới hạn ứng dụng, chỉ còn các giới hạn PHP.
7. **Ảnh dump không kèm repo:** `sample_data.sql` tạo tham chiếu tên ảnh, nhưng uploads hiện chỉ có `.gitkeep` và `.htaccess`.
8. **Bình luận được đăng tức thời:** schema có trạng thái duyệt nhưng bình luận từ public được chèn `approved`; không thấy màn hình quản trị duyệt bình luận.
9. **ERD rút gọn:** `docs/erd.mmd` chưa thể hiện hết bảng khu vườn mở rộng/lưu/nhắc và trường mới.
10. **Nội dung nông học:** dữ liệu seed có ghi chú nguồn/ước tính cho giống; nội dung và mốc vẫn cần kiểm chứng chuyên môn trước khi coi là khuyến cáo chính thức.
11. **Điều kiện vận hành:** PHP 8.x, PDO MySQL, mbstring, MySQL/MariaDB tương thích, Apache hỗ trợ `.htaccess`, quyền ghi uploads; Bootstrap CDN và Open-Meteo cần Internet.

## 8. Sơ đồ luồng tổng quát

```text
Trình duyệt
   │ GET/POST tới public/*.php hoặc admin/*.php
   ▼
Tệp trang PHP ──► auth.php / helpers.php / functions_public.php
   │                         │
   │ quyền, CSRF              ├──► db.php ──► PDO/MySQL
   │                         └──► garden_*.php
   ├── GET: truy vấn → dựng HTML
   └── POST: xác thực → ghi DB/tệp → flash → redirect
                              ▼
                 header/footer + CSS/JavaScript
```

## 9. Kết luận

Hệ thống kết hợp nội dung do admin biên tập, tra cứu công khai và dữ liệu cá nhân của farmer. Khu vườn lưu trạng thái trên máy chủ và liên kết lịch với nội dung hướng dẫn/diễn đàn. Các ưu tiên kỹ thuật khi bảo trì là cấu trúc include quản trị, đồng bộ test với 12 mốc, kiểu signed cho snapshot ngày âm, migration schema, giới hạn upload và cập nhật README/ERD.
