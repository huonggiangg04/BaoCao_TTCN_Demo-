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
