# Báo cáo cơ sở dữ liệu và cách hệ thống tương tác

## 1. Mục đích và phạm vi

Tài liệu mô tả lược đồ MySQL của website Sổ tay hướng dẫn canh tác cà chua, dữ liệu được lưu, quan hệ giữa các bảng và luồng ứng dụng đọc/ghi dữ liệu. Nội dung được đối chiếu với `database.sql`, cấu hình PDO và mã PHP trong `public/`, `admin/`, `includes/`.

Hệ thống dùng PHP thuần, PDO và MySQL/MariaDB. CSDL mặc định tên `tomato_guide`, gồm **30 bảng**, chia thành bốn miền nghiệp vụ: nội dung hướng dẫn và chẩn đoán; tài khoản; vườn cá nhân; bình luận và diễn đàn.

## 2. Kiến trúc kết nối và quy ước lưu trữ

### 2.1. Thành phần kết nối

- `config/config.php` chứa máy chủ, tên CSDL, tài khoản MySQL, đường dẫn gốc ứng dụng và thư mục tải ảnh. Giá trị mặc định dành cho XAMPP cục bộ; khi triển khai cần thay bằng thông tin môi trường thực tế.
- `includes/db.php` tạo kết nối PDO theo cơ chế dùng chung một kết nối trong mỗi request. DSN chỉ rõ `charset=utf8mb4`.
- PDO bật `ERRMODE_EXCEPTION`, trả hàng dưới dạng mảng kết hợp và tắt prepared statement giả lập (`ATTR_EMULATE_PREPARES = false`).
- Hàm `q($sql, $params)` chuẩn bị câu SQL, gắn tham số rồi thực thi. Phần lớn truy vấn ứng dụng đi qua hàm này.
- PHP đặt múi giờ `Asia/Ho_Chi_Minh`; các thời điểm trong DB dùng `TIMESTAMP`/`DATETIME`, còn ngày mùa vụ dùng `DATE`.

### 2.2. Mã hóa, lưu ảnh và phiên đăng nhập

Các bảng chính dùng InnoDB và `utf8mb4_unicode_ci`, phù hợp lưu tiếng Việt và hỗ trợ khóa ngoại. Các bảng trợ lý vườn được bổ sung cuối `database.sql` khai báo `utf8mb4` và InnoDB; collation lấy mặc định của máy chủ.

Ảnh nội dung, sâu bệnh, triệu chứng, ảnh đại diện và ảnh diễn đàn thường được lưu thành tệp trong `uploads/`; DB giữ đường dẫn tương đối, văn bản thay thế và khóa liên kết. Riêng ảnh nhật ký trong `garden_journal` được lưu trực tiếp thành `MEDIUMBLOB` kèm MIME trong `photo_mime`. Đây là hai cách lưu khác nhau cần tính đến khi sao lưu hoặc chuyển máy chủ.

ID phiên đăng nhập và một số trạng thái tạm (ví dụ chống tăng lượt xem lặp lại trong cùng phiên) nằm trong PHP session, không nằm trong bảng MySQL. Hồ sơ, quyền, nội dung và dữ liệu nghiệp vụ lâu dài được đọc từ DB.

## 3. Sơ đồ quan hệ nghiệp vụ

```mermaid
erDiagram
    roles ||--o{ users : phan_quyen
    users ||--o{ posts : tac_gia
    categories ||--o{ posts : phan_loai
    growth_stages ||--o{ posts : giai_doan
    posts ||--o{ images : anh
    pests ||--o{ images : anh
    symptoms ||--o{ images : anh
    pests ||--o{ pest_symptoms : lien_ket
    symptoms ||--o{ pest_symptoms : lien_ket
    symptoms ||--o{ symptom_body_parts : bo_phan
    tomato_varieties ||--o{ garden_plans : giong
    users ||--o{ garden_plans : chu_so_huu
    garden_plans ||--o{ garden_plan_tasks : tien_do
    garden_plans ||--o{ garden_observations : ghi_nhan
    pests ||--o{ garden_observations : tham_chieu
    posts ||--o{ post_comments : binh_luan
    users ||--o{ post_comments : nguoi_viet
    forum_categories ||--o{ forum_threads : phan_loai
    users ||--o{ forum_threads : tao
    forum_threads ||--o{ forum_replies : tra_loi
    users ||--o{ forum_replies : nguoi_viet
```

Các bảng `garden_*` bổ sung lưu tùy chọn người dùng, điều chỉnh lịch, nhật ký, công việc riêng, trạng thái đã đọc/lưu/theo dõi và lượt đánh dấu trả lời hữu ích. Chúng tham chiếu người dùng, vụ trồng, bài viết, chủ đề hoặc câu trả lời tương ứng.

## 4. Danh mục bảng và dữ liệu

### 4.1. Tài khoản và phân quyền

| Bảng | Trường chính và ý nghĩa |
|---|---|
| `roles` | `id INT UNSIGNED` khóa chính tự tăng; `name VARCHAR(30) NOT NULL` duy nhất; `description VARCHAR(255) NULL`. |
| `users` | `id INT UNSIGNED` khóa chính tự tăng; `role_id INT UNSIGNED NOT NULL`; `username VARCHAR(50) NOT NULL` duy nhất; `password_hash VARCHAR(255) NOT NULL`; `full_name VARCHAR(100) NOT NULL`; `email VARCHAR(120) NULL` duy nhất; `avatar_path VARCHAR(255) NULL`; `bio TEXT NULL`; `is_active TINYINT(1) NOT NULL DEFAULT 1`; `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`. Mật khẩu chỉ được lưu dạng băm. |

`users.role_id` tham chiếu `roles.id`, xóa vai trò đang được dùng bị chặn (`RESTRICT`). Cả quản trị viên và người trồng dùng chung bảng `users`, nhưng mã ứng dụng chỉ cho đăng nhập theo vai trò phù hợp. Việc khóa/mở tài khoản được biểu diễn bằng `is_active`.

### 4.2. Cẩm nang và tra cứu sâu bệnh

| Bảng | Trường chính và ý nghĩa |
|---|---|
| `categories` | `id INT UNSIGNED` khóa chính tự tăng; `name VARCHAR(100) NOT NULL`; `slug VARCHAR(120) NOT NULL` duy nhất; `description TEXT NULL`; `sort_order INT NOT NULL DEFAULT 0`. Nhóm bài viết. |
| `growth_stages` | `id INT UNSIGNED` khóa chính tự tăng; `name VARCHAR(100) NOT NULL`; `slug VARCHAR(120) NOT NULL` duy nhất; `description TEXT NULL`; `sort_order INT NOT NULL DEFAULT 0`. Các giai đoạn phát triển cây. |
| `posts` | `id INT UNSIGNED` khóa chính tự tăng; `category_id INT UNSIGNED NOT NULL`; `growth_stage_id INT UNSIGNED NULL`; `author_id INT UNSIGNED NULL`; `title VARCHAR(200) NOT NULL`; `slug VARCHAR(220) NOT NULL` duy nhất; `summary VARCHAR(500) NULL`; `content MEDIUMTEXT NOT NULL`; `thumbnail VARCHAR(255) NULL`; `source VARCHAR(255) NULL`; `status ENUM('draft','published') NOT NULL DEFAULT 'draft'`; `views INT UNSIGNED NOT NULL DEFAULT 0`; `created_at TIMESTAMP`; `updated_at TIMESTAMP` tự cập nhật khi hàng thay đổi. |
| `pests` | `id INT UNSIGNED` khóa chính tự tăng; `name VARCHAR(150) NOT NULL`; `slug VARCHAR(170) NOT NULL` duy nhất; `type ENUM('pest','disease') NOT NULL`; `description`, `cause`, `prevention`, `treatment` kiểu `TEXT NULL`; `source VARCHAR(255) NULL`; `created_at` và `updated_at` kiểu `TIMESTAMP`, cập nhật tự động. |
| `symptoms` | `id INT UNSIGNED` khóa chính tự tăng; `name VARCHAR(150) NOT NULL` duy nhất; `body_part ENUM('leaf','stem','flower','fruit','root','whole_plant') NOT NULL DEFAULT 'leaf'`; `description TEXT NULL`. |
| `symptom_body_parts` | `symptom_id INT UNSIGNED NOT NULL`, `body_part ENUM('leaf','stem','flower','fruit','root','whole_plant') NOT NULL`; khóa chính kép (`symptom_id`, `body_part`); chỉ mục phụ theo `body_part`. Lưu một triệu chứng có thể xuất hiện ở nhiều bộ phận. |
| `pest_symptoms` | `pest_id INT UNSIGNED NOT NULL`, `symptom_id INT UNSIGNED NOT NULL`; khóa chính kép (`pest_id`, `symptom_id`); chỉ mục phụ theo `symptom_id`. Nối sâu bệnh với triệu chứng. |
| `images` | `id INT UNSIGNED` khóa chính tự tăng; `file_path VARCHAR(255) NOT NULL`; `alt_text VARCHAR(200) NULL`; `post_id`, `pest_id`, `symptom_id`, `uploaded_by` kiểu `INT UNSIGNED NULL`; `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`. Các khóa tùy chọn gắn ảnh với nội dung tương ứng. |

`posts.category_id` bắt buộc; bài viết không gắn giai đoạn được phép để `growth_stage_id = NULL`. `pests` và `symptoms` được nối nhiều-nhiều để một dấu hiệu có thể giúp nhận diện nhiều vấn đề và một vấn đề có nhiều dấu hiệu. `symptoms.body_part` là giá trị bộ phận chính tương thích dữ liệu cũ; `symptom_body_parts` lưu quan hệ nhiều bộ phận chi tiết.

`images` cho phép các cột liên kết để `NULL`, nhưng schema không có `CHECK` bắt buộc mỗi hàng chỉ gắn đúng một loại đối tượng. Vì vậy quy tắc “ảnh này thuộc bài viết, sâu bệnh hay triệu chứng” được quản lý ở luồng PHP; khi nạp dữ liệu thủ công cần bảo đảm không tạo hàng ảnh thiếu hoặc gắn nhiều đối tượng ngoài ý muốn.

### 4.3. Giống và vụ canh tác cá nhân

| Bảng | Trường chính và ý nghĩa |
|---|---|
| `tomato_varieties` | `id INT UNSIGNED` khóa chính tự tăng; `code VARCHAR(40) NOT NULL` duy nhất; `name VARCHAR(150)`, `group_label VARCHAR(180)`, `description TEXT`, `growth_habit VARCHAR(100)`, `growing_context VARCHAR(180)` đều bắt buộc; `harvest_min_days_after_transplant` và `harvest_max_days_after_transplant SMALLINT UNSIGNED NOT NULL`; `evidence_note VARCHAR(500) NOT NULL`; hai URL kiểu `VARCHAR(500) NULL`; `sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0`. |
| `garden_plans` | `id BIGINT UNSIGNED` khóa chính tự tăng; `user_id INT UNSIGNED NOT NULL`; `variety_id INT UNSIGNED NOT NULL`; `title VARCHAR(100) NOT NULL`; `sow_date DATE NOT NULL`; `broad_region ENUM('north','central','south','highlands','unspecified') NOT NULL DEFAULT 'unspecified'`; `growing_method ENUM('field','greenhouse','pot') NOT NULL DEFAULT 'field'`; `stage_override ENUM('soil_prep','nursery','vegetative','flowering','fruiting','harvest') NULL`; `status ENUM('active','completed','archived') NOT NULL DEFAULT 'active'`; `first_harvest_date DATE NULL`; `yield_kg DECIMAL(8,2) UNSIGNED NULL`; `notes TEXT NULL`; `created_at`, `updated_at` kiểu `TIMESTAMP`; `completed_at DATETIME NULL`. |
| `garden_plan_tasks` | `plan_id BIGINT UNSIGNED NOT NULL`, `task_key VARCHAR(40) NOT NULL`; khóa chính kép (`plan_id`, `task_key`); `completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`. Lưu mốc mẫu đã hoàn thành. |
| `garden_observations` | `id BIGINT UNSIGNED` khóa chính tự tăng; `plan_id BIGINT UNSIGNED NOT NULL`; `user_id INT UNSIGNED NOT NULL`; `pest_id INT UNSIGNED NULL`; `severity ENUM('low','medium','high') NOT NULL DEFAULT 'low'`; `observation TEXT NOT NULL`; `observed_at DATE NOT NULL`; `resolved_at DATE NULL`; `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`. |
| `garden_preferences` | `user_id INT UNSIGNED` vừa là khóa chính vừa là khóa ngoại; `experience ENUM('new','intermediate','advanced') NOT NULL DEFAULT 'new'`; `purpose ENUM('home','business','learning') NOT NULL DEFAULT 'home'`; `minutes_per_day SMALLINT UNSIGNED NOT NULL DEFAULT 15`; `city VARCHAR(40) NOT NULL DEFAULT ''`; ba cờ thông báo `TINYINT NOT NULL DEFAULT 1`. |
| `garden_schedule_adjustments` | `plan_id BIGINT UNSIGNED` khóa chính; `stage VARCHAR(20) NOT NULL`; `observed_date DATE NOT NULL`; `shift_days SMALLINT NOT NULL`. Giữ độ dịch lịch khi giai đoạn thực tế khác lịch ước tính. |
| `garden_journal` | `id BIGINT UNSIGNED` khóa chính tự tăng; `plan_id BIGINT UNSIGNED NOT NULL`; `entry_date DATE NOT NULL`; `kind ENUM('growth','water','fertilizer','health','harvest','other') NOT NULL`; `note VARCHAR(2000) NOT NULL`; `height_cm DECIMAL(6,1) NULL`; `flowers`, `fruits INT UNSIGNED NULL`; `photo MEDIUMBLOB NULL`; `photo_mime VARCHAR(30) NULL`; `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`. |
| `garden_plan_details` | `plan_id BIGINT UNSIGNED` khóa chính; `plant_count INT UNSIGNED NOT NULL DEFAULT 1`; phần mở rộng một-một cho số cây trong vụ. |
| `garden_followups` | `observation_id BIGINT UNSIGNED` khóa chính; `due_date DATE NOT NULL`; `outcome ENUM('pending','improved','same','worse') NOT NULL DEFAULT 'pending'`; lịch kiểm tra lại ghi nhận sâu bệnh. |
| `garden_custom_tasks` | `id BIGINT UNSIGNED` khóa chính tự tăng; `plan_id BIGINT UNSIGNED NOT NULL`; `title VARCHAR(150) NOT NULL`; `due_date DATE NOT NULL`; `completed TINYINT NOT NULL DEFAULT 0`; chỉ mục `(plan_id,due_date)`. |
| `garden_completed_schedule` | `plan_id BIGINT UNSIGNED NOT NULL`, `task_key VARCHAR(40) NOT NULL`; khóa chính kép (`plan_id`, `task_key`); `scheduled_day SMALLINT UNSIGNED NOT NULL`; chụp lại ngày tương đối của công việc khi hoàn tất để lịch sử không đổi theo điều chỉnh sau đó. |

Lịch không lưu từng ngày dự kiến thành hàng riêng. Ứng dụng tính lịch nền từ ngày gieo, giống và các mốc mẫu trong PHP; DB lưu vụ, trạng thái hoàn thành và các điều chỉnh cần giữ lại. `garden_plan_details`, `garden_schedule_adjustments`, `garden_journal`, `garden_followups`, `garden_custom_tasks` và `garden_completed_schedule` đều gắn với một vụ để dữ liệu có thể được xóa theo vụ.

### 4.4. Bình luận và diễn đàn

| Bảng | Trường chính và ý nghĩa |
|---|---|
| `post_comments` | `id BIGINT UNSIGNED` khóa chính tự tăng; `post_id`, `user_id INT UNSIGNED NOT NULL`; `body TEXT NOT NULL`; `status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved'`; `reviewed_by INT UNSIGNED NULL`; `reviewed_at DATETIME NULL`; `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`. |
| `forum_categories` | `id SMALLINT UNSIGNED` khóa chính tự tăng; `slug VARCHAR(80) NOT NULL` duy nhất; `name VARCHAR(120) NOT NULL`; `description VARCHAR(300) NOT NULL DEFAULT ''`; `sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0`. |
| `forum_threads` | `id BIGINT UNSIGNED` khóa chính tự tăng; `category_id SMALLINT UNSIGNED NOT NULL`; `user_id INT UNSIGNED NOT NULL`; `title VARCHAR(180) NOT NULL`; `body TEXT NOT NULL`; `image_path VARCHAR(255) NULL`; `view_count INT UNSIGNED NOT NULL DEFAULT 0`; `is_pinned TINYINT(1) NOT NULL DEFAULT 0`; `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`; `last_reply_at DATETIME NULL`. |
| `forum_replies` | `id BIGINT UNSIGNED` khóa chính tự tăng; `thread_id BIGINT UNSIGNED NOT NULL`; `user_id INT UNSIGNED NOT NULL`; `body TEXT NOT NULL`; `image_path VARCHAR(255) NULL`; `created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`. |

### 4.5. Bảng mở rộng tương tác cá nhân

| Bảng | Khóa và nội dung |
|---|---|
| `garden_saved_posts` | `user_id INT UNSIGNED`, `post_id INT UNSIGNED`; khóa chính kép; bài người dùng đã lưu. |
| `garden_read_posts` | `user_id INT UNSIGNED`, `post_id INT UNSIGNED`; khóa chính kép; bài đã mở/đọc, dùng thống kê cá nhân. |
| `garden_forum_follows` | `user_id INT UNSIGNED`, `thread_id BIGINT UNSIGNED`, `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`; khóa chính kép; chủ đề đang theo dõi. |
| `garden_reply_votes` | `user_id INT UNSIGNED`, `reply_id BIGINT UNSIGNED`; khóa chính kép; câu trả lời được thành viên đánh dấu hữu ích. |
| `garden_notice_reads` | `user_id INT UNSIGNED`, `notice_key VARCHAR(100)`; khóa chính kép; trạng thái đã đọc thông báo. |

## 5. Khóa ngoại, ràng buộc và xóa dữ liệu

Các hành vi xóa quan trọng được khai báo ở CSDL:

- Xóa vụ (`garden_plans`) sẽ xóa theo các công việc đã hoàn tất, quan sát, nhật ký, điều chỉnh lịch, công việc tự tạo, số cây và ảnh trạng thái liên quan nhờ `ON DELETE CASCADE`.
- Xóa tài khoản sẽ xóa các vụ, bình luận, chủ đề/trả lời và dữ liệu cá nhân gắn với tài khoản. Với bài viết do tài khoản làm tác giả, ảnh tải lên và người duyệt bình luận, khóa người dùng được đặt `NULL` thay vì xóa nội dung.
- Xóa bài viết sẽ xóa ảnh được liên kết, bình luận và trạng thái bài đã lưu/đọc theo khóa ngoại.
- Xóa sâu bệnh hoặc triệu chứng sẽ xóa các liên kết triệu chứng và ảnh minh họa tương ứng. Khi sâu bệnh bị xóa, quan sát vườn giữ nguyên nội dung nhưng `pest_id` được đặt `NULL`.
- Không thể xóa chuyên mục đang có bài viết, giai đoạn đang dùng sẽ được đặt `NULL`, và không thể xóa giống đang được một vụ tham chiếu (`RESTRICT`). Chuyên mục diễn đàn đang chứa chủ đề cũng bị chặn xóa.

Các khóa `UNIQUE` bảo đảm không trùng tên vai trò, tên đăng nhập/email, slug, mã giống và tên triệu chứng. Những bảng liên kết dùng khóa chính kép để ngăn cùng một liên kết được ghi hai lần. Các trường `ENUM`, `NOT NULL`, giá trị mặc định và kiểm tra nghiệp vụ trong PHP giới hạn các trạng thái hợp lệ.

## 6. Chỉ mục và tìm kiếm

- Khóa chính `id` trên các bảng thực thể; các bảng nối dùng khóa chính kép theo quan hệ.
- `users.username`, `users.email`, slug bài viết/sâu bệnh/chuyên mục/giai đoạn/chuyên mục diễn đàn và mã giống có chỉ mục duy nhất.
- `posts` có chỉ mục ghép `(status, created_at)` phục vụ danh sách bài theo trạng thái/thời gian và FULLTEXT trên `(title, summary, content)`.
- `pests` có FULLTEXT trên `(name, description)`.
- `garden_plans` có chỉ mục `(user_id, status, sow_date)` và chỉ mục `variety_id`; `garden_observations` có `(plan_id, observed_at)`.
- `post_comments`, chủ đề và trả lời diễn đàn có chỉ mục theo bài/chủ đề, trạng thái hoặc thứ tự hoạt động.
- Mã danh sách hiện tại chủ yếu tìm nội dung bằng `LIKE` và lọc SQL, kể cả khi có FULLTEXT. FULLTEXT được khai báo trong schema nhưng không phải đường tìm kiếm chính của `get_posts()`/`search_pests()`.

## 7. Cách ứng dụng tương tác với CSDL

### 7.1. Mở kết nối và thực thi truy vấn

Khi một trang cần dữ liệu, trang nạp các include liên quan; `db()` tạo PDO một lần trong request và tái sử dụng. `q()` dùng `prepare()`/`execute()` cho truy vấn có tham số. Các kết quả thường dùng `fetch()`, `fetchAll()` hoặc `fetchColumn()`. Các cột/tên bảng động trong CRUD được giới hạn bằng cấu hình nội bộ, còn giá trị do người dùng gửi được kiểm tra và truyền thành tham số.

### 7.2. Danh sách và chi tiết bài hướng dẫn

`public/posts.php` gọi hàm trong `includes/functions_public.php`: truy vấn chỉ lấy bài `published`, nối `categories` và `growth_stages`, lọc từ khóa/chuyên mục/giai đoạn, đếm tổng số hàng rồi lấy trang hiện tại. `public/post.php` lấy bài bằng slug, nối tác giả và danh mục, lấy ảnh, bài liên quan và bình luận đã duyệt. Lượt xem được tăng bằng `UPDATE posts SET views = views + 1`; session giúp không tăng lại cho cùng bài trong phiên đó.

Khi thành viên đăng nhập mở bài, ứng dụng có thể ghi `garden_read_posts` để thống kê số bài đã xem. Nút lưu bài thêm/xóa cặp trong `garden_saved_posts`. Bình luận được chèn vào `post_comments`; mã hiện tại ghi trạng thái `approved`, sau đó chỉ truy vấn/hiển thị bình luận đã duyệt.

### 7.3. Tra cứu sâu bệnh theo tên và triệu chứng

`public/pests.php` và `includes/functions_public.php` truy vấn `pests`, lọc theo loại sâu/bệnh và từ khóa. Khi người xem chọn nhiều triệu chứng, SQL nối `pest_symptoms`, đếm số triệu chứng khớp, loại hồ sơ không có kết quả khớp và xếp kết quả theo số khớp giảm dần. Trang chi tiết nối `pests`, `pest_symptoms`, `symptoms`, `symptom_body_parts` và `images` để hiển thị dấu hiệu, bộ phận bị ảnh hưởng và ảnh.

### 7.4. Đăng ký, đăng nhập, hồ sơ và phân quyền

Đăng ký tra cứu role `farmer`, kiểm tra username/email trùng rồi chèn người dùng mới vào `users`. Mật khẩu được băm bằng `password_hash()`. Đăng nhập nối `users` với `roles`, xác minh bằng `password_verify()`, từ chối tài khoản không hoạt động hoặc sai vai trò, rồi lưu ID vào session; mỗi request xác thực lại tài khoản/role cần thiết từ DB. Đăng nhập thành công đổi session ID; sau năm lần thất bại có khóa đăng nhập tạm 5 phút trong session.

Thông tin công khai của hồ sơ được đọc từ `users`; cập nhật hồ sơ ghi `username`, `full_name`, `email`, `bio`, `avatar_path`. Ảnh đại diện là tệp trong `uploads/`, DB chỉ giữ đường dẫn.

### 7.5. Khu vườn và lịch canh tác

`public/calendar.php` lấy danh sách giống từ `tomato_varieties`, tạo vụ trong `garden_plans`, và trong mọi thao tác truy vấn vụ theo cả `id` lẫn `user_id` để chỉ chủ sở hữu mới được sửa. Trang tải các vụ của thành viên, công việc `garden_plan_tasks`, ghi nhận `garden_observations`, cùng các bảng mở rộng nếu đã có.

- Tạo/sửa vụ ghi giống, ngày gieo, vùng trồng và cách trồng. Hoàn tất vụ cập nhật trạng thái, ngày thu hoạch đầu, sản lượng và thời điểm hoàn tất. Lưu trữ đổi trạng thái; xóa vụ kích hoạt xóa dây chuyền dữ liệu con.
- Giai đoạn hiện tại và ngày công việc được tính trong PHP từ ngày gieo và thông tin giống. `stage_override` cho phép người trồng sửa giai đoạn theo quan sát; `garden_schedule_adjustments` lưu độ lệch lịch thực tế.
- Đánh dấu công việc dùng cặp (`plan_id`, `task_key`) trong `garden_plan_tasks`. Bảng `garden_completed_schedule` lưu ảnh chụp ngày dự kiến tại thời điểm hoàn thành để lịch sử không bị xê dịch sau đó.
- Nhật ký ghi vào `garden_journal`; nếu có ảnh thì byte ảnh được lưu trong BLOB. Dấu hiệu sức khỏe ghi vào `garden_observations`, có thể liên kết `pest_id`; bảng `garden_followups` lưu ngày kiểm tra lại và kết quả.
- `garden_preferences` lưu lựa chọn cá nhân và tùy chọn thông báo. `garden_custom_tasks` lưu việc người dùng tự thêm; `garden_plan_details` lưu số cây để tính sản lượng/cây.
- `garden_saved_posts`, `garden_read_posts`, `garden_forum_follows`, `garden_reply_votes`, `garden_notice_reads` hỗ trợ bài đã lưu/đọc, theo dõi chủ đề, đánh dấu hữu ích và thông báo đã đọc.

`includes/garden_plus.php` kiểm tra nhóm bảng mở rộng qua `gp_ready()`. Nếu thiếu một trong các bảng, một số chức năng cá nhân hóa không hoạt động và `public/garden_action.php` yêu cầu chạy bản nâng cấp DB. Dữ liệu cốt lõi của lịch như `garden_plans`, `garden_plan_tasks`, `garden_observations` vẫn là phần riêng.

### 7.6. Bình luận và diễn đàn

Trang diễn đàn đọc danh mục từ `forum_categories`, chủ đề từ `forum_threads`, số trả lời từ `forum_replies` và hồ sơ tác giả từ `users`. Thành viên tạo chủ đề sẽ chèn `forum_threads`; thêm trả lời sẽ chèn `forum_replies` và cập nhật `last_reply_at` của chủ đề. Mở chủ đề tăng `view_count`. Thành viên có thể xóa nội dung của chính mình; việc xóa chủ đề xóa trả lời kèm theo.

Tùy chọn theo dõi chủ đề và đánh dấu hữu ích ghi vào `garden_forum_follows`/`garden_reply_votes`. Mục thông báo phản hồi được tổng hợp từ trả lời mới, chủ đề người dùng tạo hoặc đang theo dõi; cờ đã đọc được lưu theo `garden_notice_reads`.

### 7.7. Trang quản trị và CRUD nội dung

`admin/` xác minh vai trò admin qua `includes/auth.php`. Các trang quản lý bài viết, sâu bệnh, triệu chứng, danh mục và giai đoạn thực hiện `SELECT`, `INSERT`, `UPDATE`, `DELETE` trên các bảng nội dung. `includes/simple_crud.php` dùng chung cho danh mục, giai đoạn và triệu chứng. Khi lưu sâu bệnh/bài viết và các bảng liên quan, mã sử dụng transaction để cập nhật bản ghi chính, quan hệ triệu chứng/ảnh trong cùng một thao tác.

Upload ảnh được kiểm tra kiểu ảnh và dung lượng, đổi tên trước khi lưu trong `uploads/`, sau đó ghi đường dẫn vào `images` hoặc cột ảnh phù hợp. Khi xóa, ứng dụng xóa hàng DB và tệp nếu không còn được tham chiếu. Trang tổng quan quản trị đọc số lượng bài, sâu bệnh, triệu chứng, ảnh và lượt xem.

## 8. Transaction và tính nhất quán

Các thao tác nhiều bảng như lưu bài viết kèm quan hệ/ảnh, lưu sâu bệnh kèm triệu chứng, đánh dấu công việc, điều chỉnh lịch và ghi nhận dấu hiệu kèm lịch tái kiểm tra dùng transaction ở các luồng tương ứng. Nếu có ngoại lệ, mã rollback; lỗi truy vấn được PDO ném thành exception. Những thao tác đơn bảng thường thực thi một câu lệnh trực tiếp.

Việc lưu tệp và ghi DB không phải một transaction phân tán. Mã xử lý theo thứ tự và cố gắng xóa tệp vừa upload nếu bước lưu DB lỗi; vận hành vẫn nên theo dõi tệp mồ côi sau sự cố giữa hai bước.

## 9. Khởi tạo, dữ liệu mẫu và nâng cấp

`database.sql` là tập lệnh cài đặt chính được README hướng dẫn import. Tập lệnh tạo CSDL nếu chưa có, chọn `tomato_guide`, tạo bảng, bổ sung một số cột/bảng, rồi nạp vai trò, tài khoản admin, 7 danh mục bài viết, 6 giai đoạn, 5 nhóm giống, 7 chuyên mục diễn đàn và dữ liệu nội dung thử nghiệm. Nhiều phần dùng `IF NOT EXISTS`/`INSERT IGNORE` để có thể nhập lại mà không tạo trùng một số dữ liệu nền.

Điểm cần chú ý khi vận hành:

1. Import lại `database.sql` sẽ đặt lại mật khẩu tài khoản `admin` về mật khẩu mặc định đã băm trong file; hãy đổi quy trình này trước khi dùng dữ liệu thật.
2. Phần chủ đề mẫu bật cờ `@load_forum_sample_data = 1`; nó chỉ tạo chủ đề khi đã có tài khoản farmer hoạt động. Có thể đặt biến thành `0` trước phần đó để bỏ qua nội dung diễn đàn mẫu.
3. Cuối `database.sql` có nhóm bảng mở rộng trợ lý canh tác. Cần chạy đầy đủ tập lệnh để các chức năng hồ sơ vườn mới hoạt động.
4. Một số mã tương thích cũ (`get_symptoms()`, CRUD triệu chứng và trang ảnh quản trị) có thể tự kiểm tra rồi `ALTER TABLE images` để thêm `symptom_id` nếu thiếu. Đây là thay đổi schema lúc chạy; tài khoản DB của ứng dụng khi ấy cần quyền ALTER.
5. Tập lệnh hiện chưa dùng bảng phiên bản migration riêng. Khi nâng cấp, nên sao lưu DB trước, chạy đúng `database.sql` phiên bản của mã và xác nhận các bảng mở rộng đã tồn tại.
6. `sample_data.sql` là bản dump dữ liệu riêng, có `INSERT IGNORE` và giả định schema cùng ID đã tồn tại; không thay thế tập lệnh tạo cấu trúc. Tránh import nó chồng lên dữ liệu đang dùng nếu chưa kiểm tra xung đột ID và nội dung.

## 10. Bảo mật và giới hạn dữ liệu

- Prepared statements giúp ngăn nối dữ liệu nhập trực tiếp vào giá trị SQL; từ khóa `LIKE` được escape trước khi truy vấn.
- Mật khẩu lưu dạng hash; trạng thái role/active được kiểm tra trước khi xác thực phiên.
- Hành động POST có CSRF token. Ứng dụng escape dữ liệu khi xuất HTML; nội dung bài viết/diễn đàn đi qua hàm render an toàn.
- Khóa ngoại InnoDB là lớp bảo vệ cuối cùng chống bản ghi mồ côi và định nghĩa rõ cách xóa.
- File upload giới hạn kích thước/định dạng, dùng tên ngẫu nhiên; cấu hình `.htaccess` chặn thực thi PHP trong `uploads/`.
- Trường `ENUM` và validate ở PHP kiểm soát role, trạng thái, loại sâu bệnh, bộ phận cây, mức độ nghiêm trọng và các lựa chọn mùa vụ.

Lược đồ không có trigger, stored procedure hoặc view nghiệp vụ; phần lớn quy tắc và tính toán lịch nằm trong PHP. `FULLTEXT` có khai báo nhưng đường tìm kiếm hiện tại dùng điều kiện `LIKE`. Mặc định và ví dụ trong cấu hình phù hợp XAMPP phát triển; trước môi trường công khai cần quản lý thông tin DB riêng, đổi mật khẩu admin mặc định, sao lưu cả DB lẫn thư mục ảnh và kiểm tra tương thích phiên bản MariaDB/MySQL với các câu `ALTER ... IF NOT EXISTS`.

## 11. Đề xuất hoàn thiện và vận hành

1. Quản lý thay đổi schema bằng các migration có số phiên bản và ghi nhận migration đã chạy; hạn chế `ALTER TABLE` tự phát trong request người dùng.
2. Tách dữ liệu mẫu khỏi nâng cấp cấu trúc ở môi trường thật; không chạy lại phần seed admin mặc định sau khi đã đặt mật khẩu riêng.
3. Quyết định rõ quy trình duyệt bình luận: schema có `pending`/`rejected` và thông tin người duyệt, trong khi luồng gửi bình luận hiện đặt `approved` ngay.
4. Khi sao lưu/khôi phục, đồng bộ CSDL với `uploads/`; file ảnh ở filesystem không tự được bảo vệ bởi transaction MySQL.
5. Chạy kiểm tra cài đặt trên đúng phiên bản MySQL/MariaDB mục tiêu, nhất là các lệnh nâng cấp `ALTER TABLE ... IF NOT EXISTS` và các giá trị `ENUM`.

## 12. Kết luận

CSDL được thiết kế theo hướng quan hệ: bảng nội dung tra cứu tách khỏi bảng liên kết; dữ liệu người trồng được gắn chủ sở hữu; dữ liệu diễn đàn tách chủ đề/trả lời; khóa ngoại và khóa ghép bảo vệ tính nhất quán. PHP/PDO là lớp truy cập duy nhất của ứng dụng, truy vấn đọc dữ liệu để dựng trang và dùng các câu lệnh ghi có tham số để cập nhật nghiệp vụ. Các luồng có nhiều thay đổi liên quan dùng transaction, còn việc quản lý tệp ảnh phối hợp giữa filesystem và đường dẫn lưu trong DB.

### Tệp tham chiếu trong dự án

- Lược đồ và dữ liệu khởi tạo: [`database.sql`](../database.sql)
- Kết nối PDO: [`includes/db.php`](../includes/db.php)
- Cấu hình kết nối: [`config/config.php`](../config/config.php)
- Truy vấn cẩm nang và tra cứu: [`includes/functions_public.php`](../includes/functions_public.php)
- Xác thực và phân quyền: [`includes/auth.php`](../includes/auth.php)
- Logic dữ liệu cá nhân: [`includes/garden_plus.php`](../includes/garden_plus.php), [`public/calendar.php`](../public/calendar.php), [`public/garden_action.php`](../public/garden_action.php)
- Thiết kế quan hệ ban đầu: [`docs/erd.mmd`](erd.mmd)
- Hướng dẫn cài đặt: [`README.md`](../README.md)
 trình duyệt bình luận: schema có `pending`/`rejected` và thông tin người duyệt, trong khi luồng gửi bình luận hiện đặt `approved` ngay.
4. Khi sao lưu/khôi phục, đồng bộ CSDL với `uploads/`; file ảnh ở filesystem không tự được bảo vệ bởi transaction MySQL.
5. Chạy kiểm tra cài đặt trên đúng phiên bản MySQL/MariaDB mục tiêu, nhất là các lệnh nâng cấp `ALTER TABLE ... IF NOT EXISTS` và các giá trị `ENUM`.
