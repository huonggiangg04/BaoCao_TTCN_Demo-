SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS tomato_guide
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tomato_guide;

-- 1. Vai trò
CREATE TABLE IF NOT EXISTS roles (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(30) NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tài khoản người dùng; chỉ lưu mật khẩu đã băm bằng password_hash().
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_id       INT UNSIGNED NOT NULL,
  username      VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NULL,
  avatar_path   VARCHAR(255) NULL,
  bio           TEXT NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT fk_users_role
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Chuyên mục bài viết
CREATE TABLE IF NOT EXISTS categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(120) NOT NULL,
  description TEXT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Giai đoạn sinh trưởng của cây cà chua
CREATE TABLE IF NOT EXISTS growth_stages (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(120) NOT NULL,
  description TEXT NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_growth_stages_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Bài viết hướng dẫn canh tác
CREATE TABLE IF NOT EXISTS posts (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id     INT UNSIGNED NOT NULL,
  growth_stage_id INT UNSIGNED NULL COMMENT 'NULL = bai viet chung',
  author_id       INT UNSIGNED NULL,
  title           VARCHAR(200) NOT NULL,
  slug            VARCHAR(220) NOT NULL,
  summary         VARCHAR(500) NULL,
  content         MEDIUMTEXT NOT NULL,
  thumbnail       VARCHAR(255) NULL,
  source          VARCHAR(255) NULL,
  status          ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
  views           INT UNSIGNED NOT NULL DEFAULT 0,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_posts_slug (slug),
  KEY idx_posts_status_created (status, created_at),
  CONSTRAINT fk_posts_category
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_posts_growth_stage
    FOREIGN KEY (growth_stage_id) REFERENCES growth_stages(id) ON DELETE SET NULL,
  CONSTRAINT fk_posts_author
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
  FULLTEXT KEY ft_posts (title, summary, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Sâu hại và bệnh trên cây cà chua
CREATE TABLE IF NOT EXISTS pests (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(150) NOT NULL,
  slug        VARCHAR(170) NOT NULL,
  type        ENUM('pest', 'disease') NOT NULL COMMENT 'pest = sau hai, disease = benh',
  description TEXT NULL,
  cause       TEXT NULL,
  prevention  TEXT NULL,
  treatment   TEXT NULL,
  source      VARCHAR(255) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pests_slug (slug),
  FULLTEXT KEY ft_pests (name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Triệu chứng và bộ phận bị ảnh hưởng
CREATE TABLE IF NOT EXISTS symptoms (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(150) NOT NULL,
  body_part   ENUM('leaf', 'stem', 'flower', 'fruit', 'root', 'whole_plant')
              NOT NULL DEFAULT 'leaf',
  description TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_symptoms_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Quan hệ nhiều-nhiều giữa triệu chứng và bộ phận bị ảnh hưởng
CREATE TABLE IF NOT EXISTS symptom_body_parts (
  symptom_id INT UNSIGNED NOT NULL,
  body_part  ENUM('leaf', 'stem', 'flower', 'fruit', 'root', 'whole_plant') NOT NULL,
  PRIMARY KEY (symptom_id, body_part),
  KEY idx_symptom_body_parts_part (body_part),
  CONSTRAINT fk_symptom_body_parts_symptom
    FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Quan hệ nhiều-nhiều giữa sâu bệnh và triệu chứng
CREATE TABLE IF NOT EXISTS pest_symptoms (
  pest_id    INT UNSIGNED NOT NULL,
  symptom_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (pest_id, symptom_id),
  KEY idx_pest_symptoms_symptom (symptom_id),
  CONSTRAINT fk_pest_symptoms_pest
    FOREIGN KEY (pest_id) REFERENCES pests(id) ON DELETE CASCADE,
  CONSTRAINT fk_pest_symptoms_symptom
    FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Ảnh gắn với bài viết, sâu bệnh hoặc triệu chứng.
CREATE TABLE IF NOT EXISTS images (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  file_path   VARCHAR(255) NOT NULL,
  alt_text    VARCHAR(200) NULL,
  post_id     INT UNSIGNED NULL,
  pest_id     INT UNSIGNED NULL,
  symptom_id  INT UNSIGNED NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_images_symptom (symptom_id),
  CONSTRAINT fk_images_post
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_images_pest
    FOREIGN KEY (pest_id) REFERENCES pests(id) ON DELETE CASCADE,
  CONSTRAINT fk_images_symptom
    FOREIGN KEY (symptom_id) REFERENCES symptoms(id) ON DELETE CASCADE,
  CONSTRAINT fk_images_uploader
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo vai trò admin để liên kết với tài khoản mặc định.
INSERT INTO roles (name, description) VALUES
  ('admin', 'Quan tri vien: toan quyen, quan ly tai khoan')
ON DUPLICATE KEY UPDATE description = VALUES(description);

-- Tài khoản mặc định: admin / Tomato@123.
INSERT INTO users (role_id, username, password_hash, full_name)
SELECT r.id, 'admin',
       '$2y$10$cZliAWxH2dLw7AxS8akYv.sQVgb/ylL.AAOKYyaVAtan50i7bA9by',
       'Quan tri vien'
FROM roles AS r
WHERE r.name = 'admin'
ON DUPLICATE KEY UPDATE
  role_id = VALUES(role_id),
  password_hash = VALUES(password_hash),
  full_name = VALUES(full_name),
  is_active = 1;

-- Dữ liệu danh mục nền. INSERT IGNORE tránh tạo bản ghi trùng khi nhập lại.
-- Xóa vai trò biên tập viên cũ nếu không còn tài khoản nào sử dụng.
DELETE r FROM roles r
LEFT JOIN users u ON u.role_id=r.id
WHERE r.name='editor' AND u.id IS NULL;

INSERT IGNORE INTO categories (name, slug, sort_order) VALUES
  ('Giới thiệu cây cà chua và các giống phổ biến', 'gioi-thieu-giong', 1),
  ('Chuẩn bị đất và làm đất', 'chuan-bi-dat', 2),
  ('Gieo hạt và ươm cây con', 'gieo-hat-uom-cay', 3),
  ('Trồng, làm giàn, tỉa cành', 'trong-lam-gian-tia-canh', 4),
  ('Tưới nước và bón phân', 'tuoi-nuoc-bon-phan', 5),
  ('Sâu bệnh hại và cách phòng trừ', 'sau-benh-hai', 6),
  ('Thu hoạch và bảo quản', 'thu-hoach-bao-quan', 7);

INSERT IGNORE INTO growth_stages (name, slug, sort_order) VALUES
  ('Chuẩn bị đất', 'chuan-bi-dat', 1),
  ('Gieo hạt, ươm cây con', 'gieo-uom', 2),
  ('Cây con sau trồng', 'cay-con', 3),
  ('Sinh trưởng thân lá', 'sinh-truong', 4),
  ('Ra hoa, đậu quả', 'ra-hoa-dau-qua', 5),
  ('Thu hoạch', 'thu-hoach', 6);

-- 11. Danh mục giống và lịch canh tác

INSERT IGNORE INTO roles (name, description) VALUES
  ('farmer', 'Người trồng: quản lý lịch canh tác và ghi nhận sâu bệnh');

CREATE TABLE IF NOT EXISTS tomato_varieties (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  group_label VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  growth_habit VARCHAR(100) NOT NULL,
  growing_context VARCHAR(180) NOT NULL,
  harvest_min_days_after_transplant SMALLINT UNSIGNED NOT NULL,
  harvest_max_days_after_transplant SMALLINT UNSIGNED NOT NULL,
  evidence_note VARCHAR(500) NOT NULL,
  source_url VARCHAR(500) NULL,
  secondary_source_url VARCHAR(500) NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tomato_varieties_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  variety_id INT UNSIGNED NOT NULL,
  title VARCHAR(100) NOT NULL,
  sow_date DATE NOT NULL,
  broad_region ENUM('north','central','south','highlands','unspecified') NOT NULL DEFAULT 'unspecified',
  growing_method ENUM('field','greenhouse','pot') NOT NULL DEFAULT 'field',
  stage_override ENUM('soil_prep','nursery','vegetative','flowering','fruiting','harvest') NULL,
  status ENUM('active','completed','archived') NOT NULL DEFAULT 'active',
  first_harvest_date DATE NULL,
  yield_kg DECIMAL(8,2) UNSIGNED NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_garden_plans_user_status (user_id, status, sow_date),
  KEY idx_garden_plans_variety (variety_id),
  CONSTRAINT fk_garden_plans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_plans_variety FOREIGN KEY (variety_id) REFERENCES tomato_varieties(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE garden_plans
  MODIFY stage_override ENUM('soil_prep','nursery','vegetative','flowering','fruiting','harvest') NULL;

CREATE TABLE IF NOT EXISTS garden_plan_tasks (
  plan_id BIGINT UNSIGNED NOT NULL,
  task_key VARCHAR(40) NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (plan_id, task_key),
  CONSTRAINT fk_garden_plan_tasks_plan FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_observations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  pest_id INT UNSIGNED NULL,
  severity ENUM('low','medium','high') NOT NULL DEFAULT 'low',
  observation TEXT NOT NULL,
  observed_at DATE NOT NULL,
  resolved_at DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_garden_observations_plan (plan_id, observed_at),
  CONSTRAINT fk_garden_observations_plan FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_observations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_observations_pest FOREIGN KEY (pest_id) REFERENCES pests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tomato_varieties
  (code, name, group_label, description, growth_habit, growing_context, harvest_min_days_after_transplant, harvest_max_days_after_transplant, evidence_note, source_url, secondary_source_url, sort_order)
VALUES
  ('savior-vt3', 'Cà chua Savior (hoặc VT3)', 'Đại diện Nhóm sản xuất đại trà & Phổ thông', 'Nhóm giống hướng đến sản xuất phổ thông. Chọn lịch chăm sóc theo ngày trồng thực tế và theo dõi cây vì thời vụ có thể làm thay đổi tốc độ phát triển.', 'Bán hữu hạn / tùy dòng giống', 'Sản xuất phổ thông, có thể điều chỉnh theo vùng trồng', 60, 85, 'Khoảng 60–65 ngày từ trồng đến thu hoạch được công bố cho Savior; VT3 có tài liệu ghi nhận thu quả sớm 75–85 ngày sau trồng. Khoảng trong lịch là khung lập kế hoạch tổng hợp, không phải cam kết cho mọi điều kiện.', 'https://www.syngenta.com.vn/savior', 'https://journal.vaas.vn/vi/giong/giong-ca-chua-vt3', 1),
  ('cvr9', 'Cà chua CVR9', 'Đại diện Nhóm nội địa Kháng đa bệnh (Hướng tới Nông nghiệp sạch/IPM)', 'Giống lai được nghiên cứu về khả năng chống chịu một số bệnh. Chống chịu không đồng nghĩa miễn nhiễm; vẫn cần vệ sinh vườn và theo dõi triệu chứng.', 'Sinh trưởng vô hạn', 'IPM, theo dõi dịch hại và canh tác sạch', 70, 90, 'Chưa có số ngày chín đầu tiên đáng tin cậy trong hồ sơ giống được dùng ở đây; dùng khoảng tham khảo chung để lập lịch và cần cập nhật bằng quan sát thực tế.', 'https://tapchi.vaas.vn/vi/tap-chi/ung-dung-chi-thi-phan-tu-trong-lai-tao-giong-ca-chua-solanum-lycopersicum-chong-chiu-benh', NULL, 2),
  ('cherry-nt10', 'Cà chua Bi / Cherry NT10', 'Đại diện Nhóm canh tác Nhà màng & Trái cây ăn tươi', 'Nhóm quả nhỏ phù hợp theo dõi chất lượng ăn tươi; chú ý độ thông thoáng và lịch thu hái nhiều đợt khi trồng trong nhà màng.', 'Sinh trưởng vô hạn', 'Nhà màng, nhà lưới hoặc trồng ăn tươi', 70, 75, 'Mốc 70–75 ngày là tham khảo cho nhóm cà chua cherry từ trồng; chưa xác nhận là số liệu riêng cho NT10. Hãy coi đây là ước tính để theo dõi.', 'https://www.vaas.org.vn/index.php/vi/khoa-hoc/lai-tao-bo-giong-ca-chua-an-tuoi-trai-ngot-nhu-nho-tao', 'https://www.vaas.org.vn/index.php/vi/giong/giong-ca-chua-nt10', 3),
  ('beef', 'Cà chua Beef', 'Đại diện Nhóm phân khúc Cao cấp & Quả to', 'Nhóm quả to cần giữ ẩm và dinh dưỡng ổn định để hạn chế rối loạn sinh lý trên quả; chọn giàn và khoảng cách phù hợp với giống cụ thể.', 'Thường cần cọc hoặc giàn chắc', 'Phân khúc quả lớn, chăm sóc theo điều kiện vườn', 90, 105, 'Khoảng 93 ngày đến bắt đầu chín và 104 ngày đến chín rộ được ghi nhận trong một thí nghiệm với giống Beef; điều kiện và giống cụ thể có thể khác.', 'https://elib.vnuf.edu.vn/bitstream/123456789/6533/1/2018_59_QLDD_Nguyen%20Quynh%20Trang.pdf', NULL, 4),
  ('trang-nong-tn30-tn24', 'Cà chua Trang Nông (TN30 / TN24)', 'Đại diện Nhóm linh hoạt vùng miền & Dễ trồng quanh năm', 'Nhóm giống linh hoạt theo vùng; người trồng nên điều chỉnh lịch gieo theo mùa và ghi lại thời gian sinh trưởng của vườn mình.', 'Tùy giống và điều kiện vùng', 'Linh hoạt vùng miền; điều chỉnh theo mùa vụ', 70, 90, 'Chưa dùng mốc chín riêng cho TN30/TN24 vì tài liệu hiện có không thống nhất. Khoảng này chỉ là tham khảo chung, cần cập nhật từ nhật ký vườn.', 'https://khoahocnongnghiep.haiphong.gov.vn/includes/main/news/print/?itemid=1099&lang=vn', NULL, 5);

-- 12. Bổ sung cột ảnh đại diện và giới thiệu cho CSDL đã có từ bản cũ

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS avatar_path VARCHAR(255) NULL AFTER email,
  ADD COLUMN IF NOT EXISTS bio TEXT NULL AFTER avatar_path;

-- 13. Bình luận bài viết

CREATE TABLE IF NOT EXISTS post_comments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  post_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_post_comments_post_status (post_id, status, created_at),
  KEY idx_post_comments_status (status, created_at),
  CONSTRAINT fk_post_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_post_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_post_comments_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE post_comments
  MODIFY status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved';

-- 14. Diễn đàn cộng đồng

CREATE TABLE IF NOT EXISTS forum_categories (
  id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(80) NOT NULL,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(300) NOT NULL DEFAULT '',
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_forum_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_threads (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id SMALLINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  body TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  view_count INT UNSIGNED NOT NULL DEFAULT 0,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_reply_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_forum_threads_category_activity (category_id, is_pinned, last_reply_at),
  KEY idx_forum_threads_user (user_id, created_at),
  CONSTRAINT fk_forum_threads_category FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_forum_threads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE forum_threads
  ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER body;

CREATE TABLE IF NOT EXISTS forum_replies (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  thread_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_forum_replies_thread_created (thread_id, created_at),
  CONSTRAINT fk_forum_replies_thread FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE,
  CONSTRAINT fk_forum_replies_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE forum_replies
  ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER body;

INSERT IGNORE INTO forum_categories (slug, name, description, sort_order) VALUES
  ('thong-bao-huong-dan', 'Thông báo & hướng dẫn', 'Thông tin sử dụng diễn đàn và tài liệu dành cho người trồng.', 1),
  ('hoi-dap-trong-ca-chua', 'Hỏi đáp trồng cà chua', 'Đặt câu hỏi về gieo trồng, chăm sóc và xử lý tình huống.', 2),
  ('sau-benh-chan-doan', 'Sâu bệnh & chẩn đoán', 'Chia sẻ hình ảnh, dấu hiệu và cách xử lý sâu bệnh.', 3),
  ('giong-va-hat-giong', 'Giống cà chua & hạt giống', 'Trao đổi về giống, chọn hạt và kinh nghiệm ươm cây.', 4),
  ('dat-nuoc-phan-bon', 'Đất, nước & dinh dưỡng', 'Giá thể, tưới tiêu, phân bón và dinh dưỡng cây.', 5),
  ('nhat-ky-vuon-thu-hoach', 'Nhật ký vườn & thu hoạch', 'Kể chuyện khu vườn, mùa vụ và kết quả thu hoạch.', 6),
  ('trong-chau-ban-cong', 'Trồng chậu & ban công', 'Kinh nghiệm trồng cà chua tại nhà, sân thượng và ban công.', 7);

-- 15. Nội dung mẫu cho bài viết, sâu bệnh và triệu chứng

-- DỮ LIỆU MẪU để chạy thử website. Nhập sau database.sql.
-- Bảng sâu bệnh được chuyển từ bang-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx; nguồn được lưu theo từng bản ghi.
-- Khuyến cáo thuốc trong tài liệu được giữ nguyên, cần đối chiếu nhãn đăng ký tại địa phương trước khi áp dụng.
-- Bài viết hướng dẫn mẫu. Có thể import lặp lại; slug được dùng để cập nhật bài đã có.
INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, NULL, NULL,
  'Chọn giống cà chua phù hợp với khu vườn',
  'chon-giong-ca-chua-phu-hop-khu-vuon',
  'So sánh năm nhóm giống đang được hệ thống hỗ trợ theo mục đích và điều kiện trồng.',
  '## Xác định nhu cầu trước khi chọn giống\n- Cà chua Savior (VT3): đại diện nhóm sản xuất đại trà và phổ thông.\n- Cà chua CVR9: đại diện nhóm nội địa kháng đa bệnh, hướng tới nông nghiệp sạch và IPM.\n- Cà chua bi Cherry NT10: đại diện nhóm nhà màng và ăn tươi.\n- Cà chua Beef: đại diện phân khúc cao cấp và quả to.\n- Cà chua Trang Nông TN30 hoặc TN24: đại diện nhóm linh hoạt vùng miền, dễ trồng quanh năm.\n\n## Kiểm tra trước khi gieo\n- Đọc thông tin trên bao bì hạt giống và chọn giống phù hợp mùa vụ, nơi trồng, mục đích sử dụng.\n- Ghi lại tên giống và ngày gieo để theo dõi kết quả qua từng vụ.\n- Nếu chưa chắc điều kiện vườn phù hợp, hãy thử trên diện tích nhỏ trước.',
  'Nội dung minh họa nội bộ; đối chiếu thông tin trên bao bì giống và khuyến cáo địa phương.',
  'published'
FROM categories c WHERE c.slug = 'gioi-thieu-giong'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, s.id, NULL,
  'Chuẩn bị đất và giá thể trước khi trồng cà chua',
  'chuan-bi-dat-va-gia-the-trong-ca-chua',
  'Các bước kiểm tra khu trồng, thoát nước và vệ sinh vật liệu trước khi bắt đầu vụ mới.',
  '## Chọn vị trí trồng\nCà chua cần nơi có ánh sáng phù hợp và thoát nước tốt. Tránh vị trí đọng nước sau mưa hoặc tưới.\n\n## Chuẩn bị đất hoặc giá thể\n- Dọn tàn dư cây trồng và cỏ dại; dùng dụng cụ sạch.\n- Làm đất tơi vừa phải, bổ sung vật liệu hữu cơ đã hoai mục nếu có nguồn bảo đảm.\n- Với chậu hoặc nhà màng, dùng giá thể sạch, thoát nước và có lỗ thoát ở đáy.\n- Làm ẩm đất trước khi trồng, không để đất sũng nước.\n\n## Ghi chép\nGhi lại loại đất hoặc giá thể, ngày chuẩn bị và nguồn vật liệu để so sánh giữa các vụ.',
  'Nội dung minh họa nội bộ; điều chỉnh theo điều kiện đất, nguồn nước và hướng dẫn khuyến nông địa phương.',
  'published'
FROM categories c JOIN growth_stages s ON s.slug = 'chuan-bi-dat'
WHERE c.slug = 'chuan-bi-dat'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, s.id, NULL,
  'Gieo hạt và chăm sóc cây cà chua con',
  'gieo-hat-cham-soc-cay-ca-chua-con',
  'Hướng dẫn minh họa cách gieo hạt, giữ ẩm và theo dõi cây con trước khi chuyển trồng.',
  '## Gieo hạt\n- Dùng khay hoặc bầu sạch có lỗ thoát nước và giá thể ẩm đều.\n- Gieo theo hướng dẫn trên bao bì hạt; phủ một lớp giá thể mỏng.\n- Đặt khay ở nơi sáng, thông thoáng và tránh mưa lớn trực tiếp.\n\n## Chăm sóc cây con\n- Kiểm tra độ ẩm mỗi ngày; tưới nhẹ khi bề mặt bắt đầu khô.\n- Không để khay ngâm trong nước hoặc cây chen chúc kéo dài.\n- Loại bỏ cây yếu, cây có dấu hiệu bất thường và vệ sinh dụng cụ.\n\n## Trước khi chuyển trồng\nChọn cây khỏe, thân đứng vững và có lá thật. Làm quen cây với điều kiện ngoài vườn từ từ, tránh chuyển cây đang héo hoặc bị úng.',
  'Nội dung minh họa nội bộ; thời gian nảy mầm và cách xử lý hạt tùy giống, xem hướng dẫn của nhà cung cấp.',
  'published'
FROM categories c JOIN growth_stages s ON s.slug = 'gieo-uom'
WHERE c.slug = 'gieo-hat-uom-cay'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, s.id, NULL,
  'Trồng cây con, làm giàn và tỉa cành cà chua',
  'trong-cay-con-lam-gian-tia-canh-ca-chua',
  'Những việc cần theo dõi trong thời gian cây bén rễ và bắt đầu phát triển ở vị trí trồng chính.',
  '## Chuyển cây ra vị trí trồng\n- Chọn thời điểm mát trong ngày và tưới ẩm bầu trước khi trồng.\n- Đặt cây thẳng, lấp đất quanh bầu vừa chắc và tưới nhẹ sau khi trồng.\n- Theo dõi cây trong vài ngày đầu; che nắng tạm thời nếu cây bị héo do thay đổi môi trường.\n\n## Làm giàn và tỉa cành\n- Chuẩn bị cọc hoặc giàn chắc chắn trước khi cây lớn.\n- Buộc thân bằng dây mềm, tránh siết làm tổn thương thân.\n- Tỉa lá già sát đất và cành yếu bằng dụng cụ sạch; cách tạo tán tùy giống và cách canh tác.\n\n## Quan sát\nGhi lại cây bị héo, gãy hoặc có đốm lạ để kiểm tra nguyên nhân sớm.',
  'Nội dung minh họa nội bộ; mật độ trồng và cách tạo tán tùy giống, phương thức canh tác.',
  'published'
FROM categories c JOIN growth_stages s ON s.slug = 'cay-con'
WHERE c.slug = 'trong-lam-gian-tia-canh'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, s.id, NULL,
  'Theo dõi nước và dinh dưỡng khi cà chua ra hoa, đậu quả',
  'theo-doi-nuoc-dinh-duong-ca-chua-ra-hoa-dau-qua',
  'Gợi ý ghi chép độ ẩm, thời tiết và biểu hiện cây trong giai đoạn ra hoa, đậu quả.',
  '## Tưới nước ổn định\n- Kiểm tra đất trước khi tưới; giữ ẩm phù hợp, tránh để khô kiệt rồi tưới quá nhiều cùng lúc.\n- Ưu tiên tưới vào gốc, hạn chế làm ướt lá kéo dài.\n- Đảm bảo nước thừa thoát được khỏi luống hoặc chậu.\n\n## Theo dõi dinh dưỡng\n- Dùng phân bón theo nhãn sản phẩm và hướng dẫn tại địa phương.\n- Không tự ý tăng liều khi cây sinh trưởng chậm; hãy kiểm tra nước tưới, rễ, ánh sáng và dấu hiệu sâu bệnh trước.\n- Ghi ngày bón, loại sản phẩm và phản ứng của cây.\n\n## Khi hoa rụng hoặc quả non phát triển kém\nGhi lại nhiệt độ, độ ẩm, chế độ tưới và tình trạng cây để tìm nguyên nhân; hỏi cán bộ khuyến nông khi vấn đề lan rộng.',
  'Nội dung minh họa nội bộ; luôn làm theo nhãn phân bón và khuyến cáo tại địa phương.',
  'published'
FROM categories c JOIN growth_stages s ON s.slug = 'ra-hoa-dau-qua'
WHERE c.slug = 'tuoi-nuoc-bon-phan'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, s.id, NULL,
  'Theo dõi sâu bệnh cà chua theo hướng IPM',
  'theo-doi-sau-benh-ca-chua-ipm',
  'Mẫu quy trình quan sát, ghi nhận và ưu tiên biện pháp phòng ngừa trong vườn cà chua.',
  '## Kiểm tra vườn định kỳ\n- Quan sát cả mặt trên và mặt dưới lá, thân, hoa và quả.\n- Ghi ngày phát hiện, vị trí, số cây bị ảnh hưởng và diễn biến sau đó.\n- Chụp ảnh để so sánh các lần kiểm tra; không kết luận chỉ từ một dấu hiệu đơn lẻ.\n\n## Ưu tiên phòng ngừa\n- Vệ sinh dụng cụ, dọn cây bệnh và tàn dư phù hợp.\n- Giữ vườn thông thoáng, tưới vào gốc và kiểm tra cây giống trước khi trồng.\n- Bảo vệ sinh vật có ích và luân canh khi điều kiện cho phép.\n\n## Khi cần xử lý\nXác định đúng đối tượng gây hại trước khi chọn biện pháp. Nếu cân nhắc thuốc bảo vệ thực vật, chỉ dùng sản phẩm được phép cho cây trồng và đối tượng đó, theo đúng nhãn và quy định địa phương; hỏi cán bộ chuyên môn khi chưa rõ.',
  'Nội dung minh họa nội bộ; cần xác định đúng đối tượng gây hại và tuân thủ quy định địa phương.',
  'published'
FROM categories c JOIN growth_stages s ON s.slug = 'sinh-truong'
WHERE c.slug = 'sau-benh-hai'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

INSERT INTO posts (category_id, growth_stage_id, author_id, title, slug, summary, content, source, status)
SELECT c.id, s.id, NULL,
  'Thu hoạch và bảo quản cà chua sau khi hái',
  'thu-hoach-bao-quan-ca-chua-sau-khi-hai',
  'Cách nhận biết độ chín phù hợp mục đích sử dụng và giữ quả sạch, nguyên vẹn sau thu hoạch.',
  '## Thu hoạch\n- Chọn quả đạt độ chín phù hợp với nhu cầu ăn tươi, vận chuyển hoặc chế biến.\n- Dùng tay sạch hoặc kéo sạch, tránh giật làm gãy cành.\n- Loại riêng quả dập, nứt hoặc có dấu hiệu thối.\n\n## Sau khi hái\n- Xếp quả nhẹ tay vào khay sạch, tránh nắng trực tiếp và nơi ẩm đọng.\n- Không rửa quả trước khi cất nếu chưa làm khô hoàn toàn.\n- Kiểm tra và loại bỏ quả hư để hạn chế ảnh hưởng các quả khác.\n\n## Ghi chép vụ trồng\nGhi ngày thu đầu tiên, thời gian thu và lượng quả để rút kinh nghiệm cho vụ tiếp theo.',
  'Nội dung minh họa nội bộ; thời điểm thu hoạch thay đổi theo giống và mục đích sử dụng.',
  'published'
FROM categories c JOIN growth_stages s ON s.slug = 'thu-hoach'
WHERE c.slug = 'thu-hoach-bao-quan'
ON DUPLICATE KEY UPDATE category_id=VALUES(category_id), growth_stage_id=VALUES(growth_stage_id), title=VALUES(title), summary=VALUES(summary), content=VALUES(content), source=VALUES(source), status=VALUES(status);

-- Xóa các bản ghi sâu bệnh mẫu cũ trước khi nạp bộ dữ liệu hiện tại.
DELETE FROM pests WHERE slug IN (
  'benh-moc-suong',
  'benh-heo-xanh-vi-khuan',
  'sau-duc-qua',
  'thoi-day-qua',
  'benh-xoan-la-do-virus'
);

-- Dữ liệu sâu bệnh và triệu chứng chuyển từ bảng trong tài liệu Word.
-- Rối loạn sinh lý dùng type='disease' vì schema chỉ hỗ trợ pest/disease.
INSERT INTO pests (name, slug, type, description, cause, prevention, treatment, source) VALUES
('Bệnh đốm vi khuẩn(Bacterial Spot)', 'benh-dom-vi-khuan', 'disease', 'Đốm lá nhỏ úng nước, sau hoại tử xám nâu ở trung tâm; vết bệnh lõm mặt trên, lồi mặt dưới. Quả có đốm tròn nâu sẫm-đen lồi nhẹ.', 'Vi khuẩn Xanthomonas axonopodis pv. vesicatoria', 'Dùng hạt sạch kiểm định; ngâm nước nóng 50°C 25 phút. Luân canh 1 năm.', 'Phun phòng định kỳ thuốc gốc đồng (copper) + maneb bao phủ tán lá.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh đốm vi khuẩn nhỏ(Bacterial Speck)', 'benh-dom-vi-khuan-nho', 'disease', 'Đốm lá rất nhỏ, tròn, nâu đậm-đen; thời tiết mát ẩm làm lá chết mảng lớn. Quả có đốm ti li bao quanh bởi quầng màu xanh.', 'Vi khuẩn Pseudomonas syringae pv. tomato', 'Hạt giống sạch, xử lý nước nóng, sản xuất cây giống xa ruộng thương mại.', 'Phun thuốc gốc đồng + maneb phòng ngừa khi thời tiết ẩm mát.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh héo vi khuẩn(Bacterial Wilt)', 'benh-heo-vi-khuan', 'disease', 'Cây héo rũ đột ngột khi lá vẫn giữ màu xanh tươi rồi chết toàn bộ. Cắt thân ngâm nước thấy dịch vi khuẩn màu trắng sữa chảy ra.', 'Vi khuẩn Ralstonia solanacearum trong đất', 'Luân canh nhiều năm khỏi đất nhiễm bệnh (rất ít giống thương mại kháng).', 'Nhổ bỏ tiêu hủy cây bệnh; xông hơi khử trùng đất trước khi trồng.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Virus héo đốm cà chua(TSWV)', 'virus-heo-dom-ca-chua', 'disease', 'Cây còi cọc nghiêm trọng; lá xuất hiện đốm vòng biến màu đồng rõ rệt. Quả biến dạng nặng, xuất hiện sọc đen hoặc đốm úa vàng.', 'Tomato Spotted Wilt Virus (TSWV), truyền qua bọ trĩ', 'Trồng giống kháng (Amelia, BHN 444...); phủ màng phản quang; diệt cỏ dại.', 'Phun thuốc diệt bọ trĩ môi giới kịp thời ngăn lây lan.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Virus khảm dưa chuột(CMV)', 'virus-kham-dua-chuot', 'disease', 'Lá, thân biến dạng nghiêm trọng, co quắp, dẹt/dạng dải (strapped/faciated) giống ngộ độc thuốc trừ cỏ phenoxy (2,4-D).', 'Cucumber Mosaic Virus (CMV), truyền qua rệp mồi', 'Phát quang cỏ dại ký chủ quanh ruộng; dùng màng phủ xua đuổi rệp.', 'Phun thuốc trừ sâu kiểm soát mật độ rệp mồi môi giới.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Virus xoăn vàng lá(TYLCV)', 'virus-xoan-vang-la', 'disease', 'Toàn cây bị lùn còi cọc nặng, mất khả năng cho quả. Lá ngọn thu nhỏ dạng ''tai chuột'' và mép lá bị úa vàng rõ rệt.', 'Tomato Yellow Leaf Curl Virus, truyền qua bọ phấn trắng', 'Cây giống sạch bọ phấn; nhổ bỏ tiêu hủy cây bệnh ngay; dùng giống kháng.', 'Bón/phun thuốc trừ sâu hệ thống diệt bọ phấn trắng.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Virus khảm thuốc lá(TMV)', 'virus-kham-thuoc-la', 'disease', 'Vách ngoài quả xám lõm, cắt quả thấy các mảng mô hoại tử thâm nâu cứng kéo dài bên trong thịt quả.', 'Tobacco Mosaic Virus (TMV), lây qua tiếp xúc cơ học, dụng cụ', 'Sử dụng giống kháng TMV; vệ sinh dụng cụ, rửa tay xà phòng trước khi làm.', 'Loại bỏ cây bệnh; không có thuốc hóa học trị virus.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh sương mai sớm(Early Blight)', 'benh-suong-mai-som', 'disease', 'Đốm lá tròn-thuôn dài màu nâu sẫm có vòng đồng tâm rõ rệt kèm quầng vàng, gây rụng lá nặng. Cuống quả thối đen phủ mốc nâu/đen.', 'Nấm Alternaria solani trên tàn dư thực vật', 'Trồng giống kháng; luân canh cây trồng; cày lật sâu tàn dư vụ trước.', 'Phun thuốc trừ nấm (chlorothalonil, mancozeb...) định kỳ.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh sương mai muộn(Late Blight)', 'benh-suong-mai-muon', 'disease', 'Vết bệnh tối màu úng nước (bỏng mỡ) trên thân lá. Mặt dưới lá có lớp mốc xốp màu trắng-xám khi ẩm cao. Quả thối mềm nhũn.', 'Oomycete Phytophthora infestans phát tán theo gió mưa', 'Tiêu hủy tàn dư; tránh trồng vùng trũng thấp ẩm ướt; luân canh.', 'Phun phòng ngừa thuốc trừ nấm (copper, dimethomorph, metalaxyl...).', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh đốm lá Septoria & Đốm mục tiêu', 'benh-dom-la-septoria-dom-muc-tieu', 'disease', 'Vết đốm nhỏ hoại tử có viền nâu đen xuất hiện nhiều trên lá làm lá bị úa vàng và rụng hàng loạt, trọc thân cây.', 'Nấm Septoria lycopersici & Corynespora cassiicola', 'Trồng giống kháng, luân canh, vệ sinh đồng ruộng, tưới nước gốc.', 'Phun thuốc trừ nấm bảo vệ lá khi thời tiết ẩm ướt.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh héo Fusarium(Fusarium Wilt)', 'benh-heo-fusarium', 'disease', 'Cây bị vàng lá và héo ở một bên trước (lúc nắng nóng), sau héo toàn cây chết. Cắt dọc thân thấy mạch dẫn bị đổi màu nâu.', 'Nấm đất Fusarium oxysporum f.sp. lycopersici', 'Trồng giống kháng (Races 1, 2, 3); dùng giống sạch; luân canh 5-7 năm.', 'Khử trùng/xông hơi đất (fumigation) trước khi trồng.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bệnh thối gốc mốc trắng(Southern Stem Blight)', 'benh-thoi-goc-moc-trang', 'disease', 'Nấm tấn công gốc thân sát mặt đất tạo lớp mốc trắng lụa, sau hình thành hạt nâu như hạt cải (thể quả); cây héo suy yếu chết dần.', 'Nấm Sclerotium rolfsii tồn tại dạng hạch trong đất', 'Cày lật sâu tàn dư vùi thể quả >6 inch; luân canh cây trồng.', 'Khử trùng đất; bón thuốc trừ nấm chuyên trị vào gốc/tưới nhỏ giọt.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Thối đít quả(Blossom-End Rot)', 'thoi-dit-qua', 'disease', 'Mô phần rốn hoa (đít quả) bị hoại tử lõm sâu màu nâu sẫm đến đen. Thường xuất hiện trên quả non đang phát triển nhanh.', 'Thiếu Canxi cục bộ ở quả non do độ ẩm biến động hoặc thoát hơi nước mạnh', 'Duy trì độ ẩm đất đồng đều; tránh biến động khô/ướt; bón vôi nâng pH.', 'Phun phân bón lá Canxi nitrat/Canxi clorua từ khi bắt đầu ra hoa.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Rụng hoa sinh lý(Blossom Drop)', 'rung-hoa-sinh-ly', 'disease', 'Nụ hoa và hoa nở bị vàng cuống rồi rụng hàng loạt, cản trở hình thành quả non.', 'Nhiệt độ ban đêm >70°F (21°C) hoặc ban ngày >90°F', 'Bố trí thời vụ né nắng nóng; chọn giống chịu nhiệt (''hot set'').', 'Không có thuốc hóa học; điều chỉnh chế độ tưới che mát.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Nứt quả xuyên tâm(Radial Cracking)', 'nut-qua-xuyen-tam', 'disease', 'Vỏ quả bị xé nứt sâu dọc từ cuống ra ngoài, làm lộ thịt quả và dễ bị nấm vi khuẩn xâm nhiễm gây thối.', 'Mưa lớn hoặc tưới nhiều đột ngột sau đợt khô hạn + nhiệt độ cao', 'Duy trì độ ẩm đất ổn định; phủ bạt/rơm giữ ẩm; chọn giống kháng nứt.', 'Thu hoạch sớm quả sắp chín trước khi dự báo có mưa lớn.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Nứt quả đồng tâm(Concentric Cracking)', 'nut-qua-dong-tam', 'disease', 'Các đường nứt hình tròn đồng tâm xuất hiện xung quanh vai quả gần cuống khi quả chuyển sang chín.', 'Chu kỳ sinh trưởng tăng giảm đột ngột (nắng khô xen kẽ tưới đậm/mưa)', 'Cung cấp nước đồng đều; tránh tỉa lá quá tay làm nắng gắt chiếu quả.', 'Quản lý chế độ tưới tiêu nghiêm ngặt và cân đối.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Biến dạng đít quả(Catfacing)', 'bien-dang-dit-qua', 'disease', 'Quả phát triển không đều, đít biến dạng nhăn nheo gồ ghề với dải sẹo chai như mô gỗ.', 'Hoa hình thành trong thời tiết quá lạnh (<50-55°F) hoặc quá ẩm', 'Tránh để cây giống chịu lạnh; trồng đúng vụ; chọn giống ít bị mặt mèo.', 'Nhổ bỏ quả dị dạng sớm trong đợt tỉa quả đầu tiên.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Sẹo khóa kéo(Zippering)', 'seo-khoa-keo', 'disease', 'Vệt sẹo mỏng dài chai sần như dải khóa kéo chạy dọc bề mặt quả từ đít lên cuống.', 'Bao phấn dính chặt vào vách quả non trong thời tiết ẩm mát khi thụ phấn', 'Chọn giống ít nhạy cảm; giữ nhà kính thông thoáng khi ra hoa.', 'Loại bỏ quả bị sẹo nặng trong đợt tỉa quả.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Quả rỗng(Puffiness)', 'qua-rong', 'disease', 'Bề ngoài quả bình thường nhưng cắt ra thấy các khoang chứa hạt bị rỗng, thiếu lớp gel nhầy và hạt.', 'Thụ phấn kém do quá lạnh (<55°F) hoặc quá nóng (>90°F), dư Nitơ', 'Trồng đúng thời vụ; cân đối Nitơ; chọn giống chịu nhiệt thụ phấn tốt.', 'Điều chỉnh tỷ lệ phân bón N-P-K cân đối.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Cháy nắng(Sunscald)', 'chay-nang', 'disease', 'Mảng tổn thương màu trắng khô như giấy hoặc mảng chai vàng cứng trên phần quả hướng nắng.', 'Ánh nắng gắt chiếu trực tiếp do rụng lá hoặc tỉa lá quá mức', 'Duy trì tán lá che phủ quả; tránh tỉa lá quá tay; phòng bệnh rụng lá.', 'Phun chất phản quang kaolin lên quả nếu thiếu lá che.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Xám vách / Chín không đều(Graywall)', 'xam-vach-chin-khong-deu', 'disease', 'Vách ngoài quả xám sụp; cắt quả thấy mô hoại tử thâm nâu; quả chín vằn mảng xanh vàng đỏ.', 'Dư Nitơ, thiếu Kali, đất nén chặt, bọ phấn chích hút hoặc TMV', 'Cân đối phân bón (tăng Kali, giảm Nitơ); quản lý bọ phấn trắng & TMV.', 'Phun bổ sung phân bón lá giàu Kali giai đoạn quả chín.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Mô trắng bên trong(Internal White Tissue)', 'mo-trang-ben-trong', 'disease', 'Cắt quả thấy các mảng mô thịt màu trắng cứng xuất hiện ở vách ngăn bên trong quả.', 'Thiếu hụt phân bón Kali trong giai đoạn quả phát triển lớn', 'Cung cấp đầy đủ dinh dưỡng Kali theo đúng nhu cầu cây.', 'Phun phân bón lá Kali nitrat hoặc Kali sulfat.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Vết nứt vi mô do mưa(Rain Check)', 'vet-nut-vi-mo-do-mua', 'disease', 'Vô số vết nứt nhỏ nằm ngang làm bề mặt vỏ quả thô ráp, mất độ bóng mượt.', 'Mưa lớn đọng giọt trên bề mặt quả nóng + ẩm độ không khí cao', 'Che chắn màng phủ/nhà kính; giữ độ ẩm đất ổn định.', 'Thu hoạch quả kịp thời đúng độ chín thương phẩm.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Sâu xám(Cutworms)', 'sau-xam', 'pest', 'Ấu trùng nấp dưới đất ban ngày, ban đêm chui lên cắn đứt gục ngang thân cây con sát mặt đất.', 'Ấu trùng sâu xám Agrotis spp. phát sinh từ đất nhiều cỏ', 'Cày xới đất phơi ải; dọn sạch cỏ dại trước khi đặt cây giống.', 'Phun thuốc trừ sâu gốc thân chiều tối (khi 5% cây bị cắn).', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Ấu trùng bọ rê / Bọ dừa(White Grubs)', 'au-trung-bo-re-bo-dua', 'pest', 'Ấu trùng màu trắng cong hình chữ C cắn phá phần thân ngầm và rễ cây con.', 'Ấu trùng bọ rê thuộc họ Scarabaeidae trong đất', 'Làm đất kỹ, hạn chế bón phân rác chưa hoai mục.', 'Rải/tưới thuốc trừ sâu dạng hạt vào gốc cây.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bọ vòi voi, Dế, Châu chấu', 'bo-voi-voi-de-chau-chau', 'pest', 'Bọ gặm ăn lớp vỏ mềm xung quanh gốc thân cây con làm đứt mạch dẫn khiến cây bị cọp đổ.', 'Vegetable Weevils, Crickets, Grasshoppers từ bờ cỏ tràn vào', 'Phát quang cỏ dại quanh bờ ruộng; rào lưới chắn.', 'Phun thuốc trừ sâu xung quanh biên giới ruộng và gốc cây con.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bọ nhảy(Flea Beetles)', 'bo-nhay', 'pest', 'Bọ nhỏ màu đen nhảy rất nhanh, gặm tạo thành các lỗ thủng lốm đốm khắp bề mặt lá.', 'Bọ nhảy thuộc họ Chrysomelidae', 'Dùng lưới che phủ cây con; vệ sinh cỏ dại xung quanh.', 'Phun thuốc trừ sâu khi mật độ bọ làm mất >10% diện tích lá.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Sâu đo cắp(Cabbage Looper)', 'sau-do-cap', 'pest', 'Ấu trùng di chuyển uốn cong lưng như thước đo, ăn khuyết mảng lá.', 'Ấu trùng Trichoplusia ni', 'Bảo vệ thiên địch; vệ sinh tàn dư thực vật.', 'Phun thuốc sinh học Bt hoặc thuốc trừ sâu ăn lá.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Ruồi đục lá / Sâu vẽ bùa(Leafminers)', 'ruoi-duc-la-sau-ve-bua', 'pest', 'Ấu trùng màu vàng đục đường hầm ngoằn ngoèo, nhiễm nặng làm rụng lá hàng loạt.', 'Ấu trùng ruồi Liriomyza spp.', 'Bảo vệ ong ký sinh thiên địch; tránh phun hóa chất phổ rộng sớm.', 'Phun thuốc thấm sâu khi >5 đường hầm/lá & >25% có sâu sống.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Sâu đục quả cà chua(Tomato Fruitworm)', 'sau-duc-qua-ca-chua', 'pest', 'Ấu trùng đục sâu vào quả xanh/chín làm quả thối hoại, thường chuyển qua đục nhiều quả.', 'Ấu trùng Helicoverpa armigera / H. zea', 'Đặt bẫy bướm theo dõi; diệt ngô/bắp cải ký chủ gần kề.', 'Phun thuốc khi thấy trứng trên ngọn hoặc 1% quả bị đục.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Sâu keo / Sâu khoang(Armyworms)', 'sau-keo-sau-khoang', 'pest', 'Ấu trùng nhỏ ăn mỏng màng kính; ấu trùng lớn đục vào quả dưới đài hoa hoặc vách quả.', 'Ấu trùng Spodoptera spp.', 'Ngắt bỏ ổ trứng và mảng lá bị ăn tập trung (''hits'').', 'Phun thuốc sinh học/hóa học sớm khi ấu trùng còn nhỏ.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bọ trĩ(Thrips)', 'bo-tri', 'pest', 'Chích hút lá tạo đốm bạc; chích hoa gây rụng; chích quả tạo đốm hoại tử hoặc sẹo rám; truyền TSWV.', 'Bọ trĩ Frankliniella spp. / Thrips spp.', 'Trồng giống kháng TSWV; dùng màng phủ phản quang metalized.', 'Phun thuốc khi có ≥5 bọ trĩ/hoa hoặc 20% cây bị hại.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Rệp mồi(Aphids)', 'rep-moi', 'pest', 'Rệp bám dày đặc mặt dưới lá non chích hút nhựa làm búp xoăn biến dạng; truyền CMV.', 'Rệp Myzus persicae / Aphis gossypii', 'Dùng màng phủ phản quang; bảo vệ bọ rùa thiên địch.', 'Phun thuốc trừ rệp khi >10% cây bị nhiễm tập trung.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bọ phấn trắng(Whiteflies)', 'bo-phan-trang', 'pest', 'Côn trùng nhỏ màu trắng bay như phấn; chích hút suy yếu cây, tiết mật ngọt, truyền TYLCV.', 'Bọ phấn Bemisia tabaci', 'Bón thuốc trừ sâu hệ thống vào đất lúc trồng; che nhà lưới.', 'Phun phối hợp thuốc diệt bọ phấn trưởng thành và ấu trùng.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Bọ xít hút nụ & Bọ xít hôi', 'bo-xit-hut-nu-bo-xit-hoi', 'pest', 'Chích hút nụ hoa làm hoa rụng; chích quả non gây dị dạng; chích quả lớn tạo đốm đen thâm thối.', 'Lygus lineolaris, Nezara viridula, Leptoglossus spp.', 'Phát quang cỏ dại ven ruộng; diệt ổ bọ xít trên cây bụi.', 'Phun thuốc khi phát hiện bọ xít trên ruộng (1 bọ xít/6 cây).', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Nhện đỏ(Spider Mites)', 'nhen-do', 'pest', 'Chích hút mặt dưới lá làm lá khô sạm nâu đỏ, giăng màng nhện; làm quả chín không đều.', 'Nhện đỏ Tetranychus urticae', 'Tránh phun thuốc phổ rộng diệt thiên địch; tưới đủ nước.', 'Phun thuốc đặc trị nhện (acaricides) mặt dưới lá khi mật độ cao.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx'),
('Tuyến trùng sưng rễ(Root-Knot Nematodes)', 'tuyen-trung-sung-re', 'pest', 'Tấn công rễ tạo bướu sưng nốt sần dày đặc, phá hủy rễ khiến cây không hút được nước.', 'Tuyến trùng Meloidogyne spp. Trong đất', 'Trồng giống kháng tuyến trùng (gen Mi); luân canh cây khác họ.', 'Xử lý đất bằng thuốc trừ tuyến trùng hoặc chất xông hơi đất.', 'Tài liệu: bảng-tra-cuu-tong-hop-sau-benh-ca-chua-v2.docx')
ON DUPLICATE KEY UPDATE name=VALUES(name), type=VALUES(type), description=VALUES(description), cause=VALUES(cause), prevention=VALUES(prevention), treatment=VALUES(treatment), source=VALUES(source);

INSERT INTO symptoms (name, body_part) VALUES
('Đốm nhỏ úng nước, hoại tử nâu, rụng lá sớm; đốm quả tròn đen', 'whole_plant'),
('Đốm ti li màu đen trên lá/thân; đốm quả có viền xanh', 'whole_plant'),
('Cây héo rũ rất nhanh khi lá còn xanh; dịch vi khuẩn trắng sữa', 'whole_plant'),
('Đốm vòng (ringspots), lá sần màu đồng; quả sọc đen/vàng; lùn', 'whole_plant'),
('Lá co quắp, dẹt dải hình quạt; cây lùn còi cọc', 'whole_plant'),
('Lá thu nhỏ hình ''tai chuột'', viền vàng; cây lùn xòe', 'whole_plant'),
('Thâm đen hoại tử mô vách bên trong quả (internal browning)', 'whole_plant'),
('Đốm lá nâu sẫm tròn có vòng đồng tâm; thối đen cuống quả', 'whole_plant'),
('Vết tối màu úng nước bỏng mỡ; mốc trắng mặt dưới lá', 'whole_plant'),
('Các đốm tổn thương hoại tử nâu/xám rải rác mặt lá', 'leaf'),
('Vàng héo 1 bên cây trước; mạch gỗ bên trong thân hóa nâu', 'whole_plant'),
('Vỏ gốc thối mốc trắng, xuất hiện hạt hạch nâu; cây héo chết', 'whole_plant'),
('Đít quả trũng lõm hoại tử sạm đen thô ráp', 'fruit'),
('Hoa rụng cuống, cây giảm hoặc mất khả năng đậu quả', 'flower'),
('Vết nứt kéo dài từ cuống quả ra phía đít quả', 'fruit'),
('Vết nứt tạo thành các vòng tròn quanh cuống quả', 'fruit'),
('Đít quả gồ ghề kèm các gờ sẹo chai sần thô ráp', 'fruit'),
('Vết sẹo hình đường thẳng chai sần từ đít đến cuống', 'fruit'),
('Quả nhẹ, khoang hạt bên trong rỗng thiếu gel', 'fruit'),
('Mảng vỏ mỏng màu trắng hoặc mảng vàng cứng', 'fruit'),
('Vách quả xám sụp; bên trong hoại tử; chín vằn vện', 'fruit'),
('Mảng mô màu trắng xuất hiện ở vách thịt quả', 'fruit'),
('Vết nứt ngang ti li thô ráp trên bề mặt vỏ quả', 'fruit'),
('Cắt đứt ngang thân cây con sát hoặc tại mặt đất', 'stem'),
('Cắn đứt thân cây con ở vị trí nằm dưới mặt đất', 'whole_plant'),
('Gặm vỏ thân cây con khoanh gốc (girdle) gây gãy đổ', 'whole_plant'),
('Đục thủng nhiều lỗ nhỏ hình tròn ti li trên lá', 'leaf'),
('Gặm ăn tạo thành các lỗ kích thước không đều trên lá', 'leaf'),
('Đục đường hầm ngoằn ngoèo màu trắng giữa 2 bề mặt lá', 'leaf'),
('Đục lỗ tròn trực tiếp vào quả, đùn phân ra ngoài', 'whole_plant'),
('Lá non bị gặm xơ mảng (hits); đục vào quả dưới đài', 'whole_plant'),
('Đốm lá màu bạc/rám; rụng hoa; quả lõm rám vỏ', 'whole_plant'),
('Lá non xoăn búp co quắp; phủ mật ngọt nấm bồ hóng', 'whole_plant'),
('Lá rụng, phủ nấm bồ hóng; quả chín không đều màu', 'whole_plant'),
('Nụ hoa bị chích đen rụng; quả non biến dạng; quả lớn đốm thối', 'whole_plant'),
('Mặt dưới lá có chấm nhạt, lá khô sạm nâu đỏ có màng', 'whole_plant'),
('Rễ bị bướu sưng nốt sần; toàn cây còi cọc vàng lá', 'whole_plant')
ON DUPLICATE KEY UPDATE body_part=VALUES(body_part);

INSERT IGNORE INTO pest_symptoms (pest_id, symptom_id) VALUES
((SELECT id FROM pests WHERE slug='benh-dom-vi-khuan'), (SELECT id FROM symptoms WHERE name='Đốm nhỏ úng nước, hoại tử nâu, rụng lá sớm; đốm quả tròn đen')),
((SELECT id FROM pests WHERE slug='benh-dom-vi-khuan-nho'), (SELECT id FROM symptoms WHERE name='Đốm ti li màu đen trên lá/thân; đốm quả có viền xanh')),
((SELECT id FROM pests WHERE slug='benh-heo-vi-khuan'), (SELECT id FROM symptoms WHERE name='Cây héo rũ rất nhanh khi lá còn xanh; dịch vi khuẩn trắng sữa')),
((SELECT id FROM pests WHERE slug='virus-heo-dom-ca-chua'), (SELECT id FROM symptoms WHERE name='Đốm vòng (ringspots), lá sần màu đồng; quả sọc đen/vàng; lùn')),
((SELECT id FROM pests WHERE slug='virus-kham-dua-chuot'), (SELECT id FROM symptoms WHERE name='Lá co quắp, dẹt dải hình quạt; cây lùn còi cọc')),
((SELECT id FROM pests WHERE slug='virus-xoan-vang-la'), (SELECT id FROM symptoms WHERE name='Lá thu nhỏ hình ''tai chuột'', viền vàng; cây lùn xòe')),
((SELECT id FROM pests WHERE slug='virus-kham-thuoc-la'), (SELECT id FROM symptoms WHERE name='Thâm đen hoại tử mô vách bên trong quả (internal browning)')),
((SELECT id FROM pests WHERE slug='benh-suong-mai-som'), (SELECT id FROM symptoms WHERE name='Đốm lá nâu sẫm tròn có vòng đồng tâm; thối đen cuống quả')),
((SELECT id FROM pests WHERE slug='benh-suong-mai-muon'), (SELECT id FROM symptoms WHERE name='Vết tối màu úng nước bỏng mỡ; mốc trắng mặt dưới lá')),
((SELECT id FROM pests WHERE slug='benh-dom-la-septoria-dom-muc-tieu'), (SELECT id FROM symptoms WHERE name='Các đốm tổn thương hoại tử nâu/xám rải rác mặt lá')),
((SELECT id FROM pests WHERE slug='benh-heo-fusarium'), (SELECT id FROM symptoms WHERE name='Vàng héo 1 bên cây trước; mạch gỗ bên trong thân hóa nâu')),
((SELECT id FROM pests WHERE slug='benh-thoi-goc-moc-trang'), (SELECT id FROM symptoms WHERE name='Vỏ gốc thối mốc trắng, xuất hiện hạt hạch nâu; cây héo chết')),
((SELECT id FROM pests WHERE slug='thoi-dit-qua'), (SELECT id FROM symptoms WHERE name='Đít quả trũng lõm hoại tử sạm đen thô ráp')),
((SELECT id FROM pests WHERE slug='rung-hoa-sinh-ly'), (SELECT id FROM symptoms WHERE name='Hoa rụng cuống, cây giảm hoặc mất khả năng đậu quả')),
((SELECT id FROM pests WHERE slug='nut-qua-xuyen-tam'), (SELECT id FROM symptoms WHERE name='Vết nứt kéo dài từ cuống quả ra phía đít quả')),
((SELECT id FROM pests WHERE slug='nut-qua-dong-tam'), (SELECT id FROM symptoms WHERE name='Vết nứt tạo thành các vòng tròn quanh cuống quả')),
((SELECT id FROM pests WHERE slug='bien-dang-dit-qua'), (SELECT id FROM symptoms WHERE name='Đít quả gồ ghề kèm các gờ sẹo chai sần thô ráp')),
((SELECT id FROM pests WHERE slug='seo-khoa-keo'), (SELECT id FROM symptoms WHERE name='Vết sẹo hình đường thẳng chai sần từ đít đến cuống')),
((SELECT id FROM pests WHERE slug='qua-rong'), (SELECT id FROM symptoms WHERE name='Quả nhẹ, khoang hạt bên trong rỗng thiếu gel')),
((SELECT id FROM pests WHERE slug='chay-nang'), (SELECT id FROM symptoms WHERE name='Mảng vỏ mỏng màu trắng hoặc mảng vàng cứng')),
((SELECT id FROM pests WHERE slug='xam-vach-chin-khong-deu'), (SELECT id FROM symptoms WHERE name='Vách quả xám sụp; bên trong hoại tử; chín vằn vện')),
((SELECT id FROM pests WHERE slug='mo-trang-ben-trong'), (SELECT id FROM symptoms WHERE name='Mảng mô màu trắng xuất hiện ở vách thịt quả')),
((SELECT id FROM pests WHERE slug='vet-nut-vi-mo-do-mua'), (SELECT id FROM symptoms WHERE name='Vết nứt ngang ti li thô ráp trên bề mặt vỏ quả')),
((SELECT id FROM pests WHERE slug='sau-xam'), (SELECT id FROM symptoms WHERE name='Cắt đứt ngang thân cây con sát hoặc tại mặt đất')),
((SELECT id FROM pests WHERE slug='au-trung-bo-re-bo-dua'), (SELECT id FROM symptoms WHERE name='Cắn đứt thân cây con ở vị trí nằm dưới mặt đất')),
((SELECT id FROM pests WHERE slug='bo-voi-voi-de-chau-chau'), (SELECT id FROM symptoms WHERE name='Gặm vỏ thân cây con khoanh gốc (girdle) gây gãy đổ')),
((SELECT id FROM pests WHERE slug='bo-nhay'), (SELECT id FROM symptoms WHERE name='Đục thủng nhiều lỗ nhỏ hình tròn ti li trên lá')),
((SELECT id FROM pests WHERE slug='sau-do-cap'), (SELECT id FROM symptoms WHERE name='Gặm ăn tạo thành các lỗ kích thước không đều trên lá')),
((SELECT id FROM pests WHERE slug='ruoi-duc-la-sau-ve-bua'), (SELECT id FROM symptoms WHERE name='Đục đường hầm ngoằn ngoèo màu trắng giữa 2 bề mặt lá')),
((SELECT id FROM pests WHERE slug='sau-duc-qua-ca-chua'), (SELECT id FROM symptoms WHERE name='Đục lỗ tròn trực tiếp vào quả, đùn phân ra ngoài')),
((SELECT id FROM pests WHERE slug='sau-keo-sau-khoang'), (SELECT id FROM symptoms WHERE name='Lá non bị gặm xơ mảng (hits); đục vào quả dưới đài')),
((SELECT id FROM pests WHERE slug='bo-tri'), (SELECT id FROM symptoms WHERE name='Đốm lá màu bạc/rám; rụng hoa; quả lõm rám vỏ')),
((SELECT id FROM pests WHERE slug='rep-moi'), (SELECT id FROM symptoms WHERE name='Lá non xoăn búp co quắp; phủ mật ngọt nấm bồ hóng')),
((SELECT id FROM pests WHERE slug='bo-phan-trang'), (SELECT id FROM symptoms WHERE name='Lá rụng, phủ nấm bồ hóng; quả chín không đều màu')),
((SELECT id FROM pests WHERE slug='bo-xit-hut-nu-bo-xit-hoi'), (SELECT id FROM symptoms WHERE name='Nụ hoa bị chích đen rụng; quả non biến dạng; quả lớn đốm thối')),
((SELECT id FROM pests WHERE slug='nhen-do'), (SELECT id FROM symptoms WHERE name='Mặt dưới lá có chấm nhạt, lá khô sạm nâu đỏ có màng')),
((SELECT id FROM pests WHERE slug='tuyen-trung-sung-re'), (SELECT id FROM symptoms WHERE name='Rễ bị bướu sưng nốt sần; toàn cây còi cọc vàng lá'));

-- Gộp liên kết từ các tên triệu chứng cũ có hậu tố [bộ phận], rồi xóa tên cũ.
INSERT IGNORE INTO pest_symptoms (pest_id, symptom_id)
SELECT old_link.pest_id, clean_symptom.id
FROM pest_symptoms AS old_link
JOIN symptoms AS old_symptom ON old_symptom.id = old_link.symptom_id
JOIN symptoms AS clean_symptom
  ON clean_symptom.name = TRIM(SUBSTRING_INDEX(old_symptom.name, ' [', 1))
WHERE old_symptom.name LIKE '% [%';

DELETE FROM pest_symptoms
WHERE symptom_id IN (SELECT id FROM symptoms WHERE name LIKE '% [%');

DELETE FROM symptoms WHERE name LIKE '% [%';
-- Kết thúc phần nhập dữ liệu mẫu.

-- 16. Chủ đề mẫu thử nghiệm: đặt @load_forum_sample_data = 0 để bỏ qua.

SET @load_forum_sample_data := 1;

-- Dữ liệu diễn đàn thử nghiệm: 50 chủ đề cho mỗi chuyên mục.
-- Dùng thành viên người trồng đang hoạt động đầu tiên làm tác giả mẫu.
SET @forum_sample_author_id := (
  SELECT u.id
  FROM users u JOIN roles r ON r.id=u.role_id
  WHERE r.name='farmer' AND u.is_active=1
  ORDER BY u.id
  LIMIT 1
);

INSERT INTO forum_threads (category_id,user_id,title,body,created_at)
SELECT c.id,
       @forum_sample_author_id,
       CONCAT('[MẪU THỬ] ',LPAD(n.num,2,'0'),' · ',
         CASE c.slug
           WHEN 'thong-bao-huong-dan' THEN ELT(MOD(n.num-1,10)+1,
             'Cách đặt câu hỏi để nhận được câu trả lời hữu ích','Chia sẻ ảnh cây cà chua đúng cách','Gợi ý ghi nhật ký chăm sóc theo tuần','Cách mô tả điều kiện trồng trong bài đăng','Trao đổi kinh nghiệm có dẫn chứng','Bắt đầu trồng cà chua tại nhà','Cách theo dõi thay đổi của cây','Kinh nghiệm ghi lại lịch tưới','Chia sẻ thông tin giống đang trồng','Hướng dẫn sử dụng các chuyên mục')
           WHEN 'hoi-dap-trong-ca-chua' THEN ELT(MOD(n.num-1,10)+1,
             'Lá dưới vàng sau khi cây ra hoa','Cây cao nhưng thân yếu, nên chăm sóc thế nào','Hoa rụng nhiều khi thời tiết nóng','Tưới nước buổi sáng hay chiều tốt hơn','Cây chậm lớn sau khi chuyển chậu','Khi nào nên tỉa chồi nách','Quả đầu tiên xuất hiện sau bao lâu','Cây con bị vươn dài và yếu','Lịch chăm cây trong tuần đầu sau trồng','Chăm cà chua trong mùa mưa')
           WHEN 'sau-benh-chan-doan' THEN ELT(MOD(n.num-1,10)+1,
             'Đốm nâu xuất hiện ở lá già','Lá non xoăn sau vài ngày nắng nóng','Quả có vết thâm ở phần đáy','Phân biệt thiếu nước và bệnh héo','Cách theo dõi dấu hiệu sâu đục quả','Mặt dưới lá có chấm nhỏ li ti','Lá xuất hiện lớp phấn trắng','Thân cây có vết nứt dọc','Chia sẻ ảnh để nhận diện dấu hiệu','Ghi nhật ký khi phát hiện sâu bệnh')
           WHEN 'giong-va-hat-giong' THEN ELT(MOD(n.num-1,10)+1,
             'Ươm hạt giống mới mua trong bao lâu','So sánh cà chua bi và cà chua quả lớn','Kinh nghiệm chọn giống trồng trong chậu','Tỷ lệ nảy mầm của hạt sau khi ngâm','Cách bảo quản hạt giống còn dư','Giống nào phù hợp với mùa mưa','Chọn giống cho khu vườn ít nắng','Cây con khác nhau về tốc độ phát triển','Khi nào nên chuyển cây con ra vườn','Chia sẻ kết quả trồng thử một giống mới')
           WHEN 'dat-nuoc-phan-bon' THEN ELT(MOD(n.num-1,10)+1,
             'Phối trộn giá thể cho chậu cà chua','Đất trồng bị giữ nước sau cơn mưa','Tần suất tưới khi cây bắt đầu ra hoa','Ủ phân hữu cơ tại nhà cần lưu ý gì','Lá nhạt màu sau khi bón phân','Chọn chậu có kích thước phù hợp','Cách cải thiện đất trồng vụ tiếp theo','Tưới nhỏ giọt cho vài chậu trên sân thượng','Theo dõi độ ẩm đất bằng cách đơn giản','Bón phân khi cây đang mang quả')
           WHEN 'nhat-ky-vuon-thu-hoach' THEN ELT(MOD(n.num-1,10)+1,
             'Nhật ký tuần đầu sau khi gieo hạt','Cây bắt đầu ra hoa sau hơn một tháng','Vụ trồng đầu tiên trên sân thượng','Thu hoạch lứa quả chín đầu tiên','Theo dõi sản lượng qua từng tuần','Một ngày chăm vườn sau cơn mưa','Những điều sẽ làm khác ở vụ sau','Chia sẻ ảnh tiến độ cây theo tháng','Kinh nghiệm giữ quả sau khi thu hoạch','Tổng kết vụ trồng và bài học rút ra')
           WHEN 'trong-chau-ban-cong' THEN ELT(MOD(n.num-1,10)+1,
             'Trồng cà chua ở ban công hướng đông','Chọn chậu cho một cây cà chua','Làm giàn gọn cho khu vực nhỏ','Cây thiếu nắng khi trồng trong căn hộ','Giữ ban công thông thoáng mùa mưa','Kinh nghiệm chuyển chậu không đứt rễ','Trồng cà chua bi trong thùng xốp','Tưới nước khi đi vắng cuối tuần','Tận dụng kệ nhiều tầng để trồng cây','Thu hoạch cà chua chín trong chậu')
           ELSE CONCAT('Thảo luận kinh nghiệm ',c.name)
         END),
       CONCAT(
         'Nội dung mẫu thử nghiệm #',LPAD(n.num,2,'0'),'. ',c.description,' ',
         CASE MOD(n.num-1,5)
           WHEN 0 THEN 'Mình ghi lại tình trạng cây, thời điểm quan sát và cách chăm sóc gần đây để mọi người tiện trao đổi.'
           WHEN 1 THEN 'Điều kiện trồng và cách tưới có thể khác nhau giữa các vườn, mình muốn tham khảo thêm kinh nghiệm thực tế.'
           WHEN 2 THEN 'Mình sẽ tiếp tục cập nhật tiến độ sau vài ngày để so sánh sự thay đổi của cây.'
           WHEN 3 THEN 'Nếu từng gặp trường hợp tương tự, bạn có thể chia sẻ dấu hiệu nhận biết và cách xử lý phù hợp.'
           ELSE 'Bài đăng này dùng để thử danh sách, phân trang, chuyên mục và phần trả lời của diễn đàn.'
         END),
       DATE_SUB(NOW(),INTERVAL (n.num*37) MINUTE)
FROM forum_categories c
CROSS JOIN (
  SELECT 1 AS num UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) n
WHERE @load_forum_sample_data = 1 AND @forum_sample_author_id IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM forum_threads existing
    WHERE existing.category_id=c.id
      AND existing.title=CONCAT('[MẪU THỬ] ',LPAD(n.num,2,'0'),' · ',
        CASE c.slug
          WHEN 'thong-bao-huong-dan' THEN ELT(MOD(n.num-1,10)+1,'Cách đặt câu hỏi để nhận được câu trả lời hữu ích','Chia sẻ ảnh cây cà chua đúng cách','Gợi ý ghi nhật ký chăm sóc theo tuần','Cách mô tả điều kiện trồng trong bài đăng','Trao đổi kinh nghiệm có dẫn chứng','Bắt đầu trồng cà chua tại nhà','Cách theo dõi thay đổi của cây','Kinh nghiệm ghi lại lịch tưới','Chia sẻ thông tin giống đang trồng','Hướng dẫn sử dụng các chuyên mục')
          WHEN 'hoi-dap-trong-ca-chua' THEN ELT(MOD(n.num-1,10)+1,'Lá dưới vàng sau khi cây ra hoa','Cây cao nhưng thân yếu, nên chăm sóc thế nào','Hoa rụng nhiều khi thời tiết nóng','Tưới nước buổi sáng hay chiều tốt hơn','Cây chậm lớn sau khi chuyển chậu','Khi nào nên tỉa chồi nách','Quả đầu tiên xuất hiện sau bao lâu','Cây con bị vươn dài và yếu','Lịch chăm cây trong tuần đầu sau trồng','Chăm cà chua trong mùa mưa')
          WHEN 'sau-benh-chan-doan' THEN ELT(MOD(n.num-1,10)+1,'Đốm nâu xuất hiện ở lá già','Lá non xoăn sau vài ngày nắng nóng','Quả có vết thâm ở phần đáy','Phân biệt thiếu nước và bệnh héo','Cách theo dõi dấu hiệu sâu đục quả','Mặt dưới lá có chấm nhỏ li ti','Lá xuất hiện lớp phấn trắng','Thân cây có vết nứt dọc','Chia sẻ ảnh để nhận diện dấu hiệu','Ghi nhật ký khi phát hiện sâu bệnh')
          WHEN 'giong-va-hat-giong' THEN ELT(MOD(n.num-1,10)+1,'Ươm hạt giống mới mua trong bao lâu','So sánh cà chua bi và cà chua quả lớn','Kinh nghiệm chọn giống trồng trong chậu','Tỷ lệ nảy mầm của hạt sau khi ngâm','Cách bảo quản hạt giống còn dư','Giống nào phù hợp với mùa mưa','Chọn giống cho khu vườn ít nắng','Cây con khác nhau về tốc độ phát triển','Khi nào nên chuyển cây con ra vườn','Chia sẻ kết quả trồng thử một giống mới')
          WHEN 'dat-nuoc-phan-bon' THEN ELT(MOD(n.num-1,10)+1,'Phối trộn giá thể cho chậu cà chua','Đất trồng bị giữ nước sau cơn mưa','Tần suất tưới khi cây bắt đầu ra hoa','Ủ phân hữu cơ tại nhà cần lưu ý gì','Lá nhạt màu sau khi bón phân','Chọn chậu có kích thước phù hợp','Cách cải thiện đất trồng vụ tiếp theo','Tưới nhỏ giọt cho vài chậu trên sân thượng','Theo dõi độ ẩm đất bằng cách đơn giản','Bón phân khi cây đang mang quả')
          WHEN 'nhat-ky-vuon-thu-hoach' THEN ELT(MOD(n.num-1,10)+1,'Nhật ký tuần đầu sau khi gieo hạt','Cây bắt đầu ra hoa sau hơn một tháng','Vụ trồng đầu tiên trên sân thượng','Thu hoạch lứa quả chín đầu tiên','Theo dõi sản lượng qua từng tuần','Một ngày chăm vườn sau cơn mưa','Những điều sẽ làm khác ở vụ sau','Chia sẻ ảnh tiến độ cây theo tháng','Kinh nghiệm giữ quả sau khi thu hoạch','Tổng kết vụ trồng và bài học rút ra')
          WHEN 'trong-chau-ban-cong' THEN ELT(MOD(n.num-1,10)+1,'Trồng cà chua ở ban công hướng đông','Chọn chậu cho một cây cà chua','Làm giàn gọn cho khu vực nhỏ','Cây thiếu nắng khi trồng trong căn hộ','Giữ ban công thông thoáng mùa mưa','Kinh nghiệm chuyển chậu không đứt rễ','Trồng cà chua bi trong thùng xốp','Tưới nước khi đi vắng cuối tuần','Tận dụng kệ nhiều tầng để trồng cây','Thu hoạch cà chua chín trong chậu')
          ELSE CONCAT('Thảo luận kinh nghiệm ',c.name)
        END)
  );

-- Thêm một trả lời mẫu cho mỗi chủ đề thử nghiệm để kiểm tra số trả lời và hoạt động mới.
INSERT INTO forum_replies (thread_id,user_id,body,created_at)
SELECT t.id,@forum_sample_author_id,
       CONCAT('Trả lời mẫu cho chủ đề thử nghiệm. Có thể dùng thông tin về giống, cách chăm và điều kiện trồng để tiếp tục trao đổi.'),
       DATE_ADD(t.created_at,INTERVAL 5 MINUTE)
FROM forum_threads t
WHERE @load_forum_sample_data = 1 AND @forum_sample_author_id IS NOT NULL
  AND t.title LIKE '[MẪU THỬ] %'
  AND NOT EXISTS (SELECT 1 FROM forum_replies r WHERE r.thread_id=t.id);

UPDATE forum_threads t
SET last_reply_at=(SELECT MAX(r.created_at) FROM forum_replies r WHERE r.thread_id=t.id)
WHERE t.title LIKE '[MẪU THỬ] %';

-- Nâng cấp trợ lý canh tác cá nhân
-- Chạy trên CSDL đang dùng, sau khi sao lưu. Không xóa dữ liệu cũ.
CREATE TABLE IF NOT EXISTS garden_preferences (
 user_id INT UNSIGNED PRIMARY KEY, experience ENUM('new','intermediate','advanced') NOT NULL DEFAULT 'new',
 purpose ENUM('home','business','learning') NOT NULL DEFAULT 'home', minutes_per_day SMALLINT UNSIGNED NOT NULL DEFAULT 15,
 city VARCHAR(40) NOT NULL DEFAULT '', notify_tasks TINYINT NOT NULL DEFAULT 1, notify_health TINYINT NOT NULL DEFAULT 1, notify_forum TINYINT NOT NULL DEFAULT 1,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_schedule_adjustments (
 plan_id BIGINT UNSIGNED PRIMARY KEY, stage VARCHAR(20) NOT NULL, observed_date DATE NOT NULL, shift_days SMALLINT NOT NULL,
 FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_journal (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, plan_id BIGINT UNSIGNED NOT NULL, entry_date DATE NOT NULL,
 kind ENUM('growth','water','fertilizer','health','harvest','other') NOT NULL, note VARCHAR(2000) NOT NULL,
 height_cm DECIMAL(6,1) NULL, flowers INT UNSIGNED NULL, fruits INT UNSIGNED NULL,
 photo MEDIUMBLOB NULL, photo_mime VARCHAR(30) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY (plan_id,entry_date), FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_plan_details (
 plan_id BIGINT UNSIGNED PRIMARY KEY, plant_count INT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_followups (
 observation_id BIGINT UNSIGNED PRIMARY KEY, due_date DATE NOT NULL, outcome ENUM('pending','improved','same','worse') NOT NULL DEFAULT 'pending',
 FOREIGN KEY (observation_id) REFERENCES garden_observations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_custom_tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, plan_id BIGINT UNSIGNED NOT NULL, title VARCHAR(150) NOT NULL, due_date DATE NOT NULL, completed TINYINT NOT NULL DEFAULT 0,
 KEY (plan_id,due_date), FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_saved_posts (
 user_id INT UNSIGNED NOT NULL, post_id INT UNSIGNED NOT NULL, PRIMARY KEY (user_id,post_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_read_posts (
 user_id INT UNSIGNED NOT NULL, post_id INT UNSIGNED NOT NULL, PRIMARY KEY (user_id,post_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_forum_follows (
 user_id INT UNSIGNED NOT NULL, thread_id BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (user_id,thread_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (thread_id) REFERENCES forum_threads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_reply_votes (
 user_id INT UNSIGNED NOT NULL, reply_id BIGINT UNSIGNED NOT NULL, PRIMARY KEY (user_id,reply_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (reply_id) REFERENCES forum_replies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS garden_notice_reads (
 user_id INT UNSIGNED NOT NULL, notice_key VARCHAR(100) NOT NULL, PRIMARY KEY (user_id,notice_key),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS garden_completed_schedule (
 plan_id BIGINT UNSIGNED NOT NULL, task_key VARCHAR(40) NOT NULL, scheduled_day SMALLINT UNSIGNED NOT NULL,
 PRIMARY KEY(plan_id,task_key), FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
