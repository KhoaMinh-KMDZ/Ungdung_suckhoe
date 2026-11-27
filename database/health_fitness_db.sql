-- =====================================================================
-- HEALTH & FITNESS TRACKER  -  NHÓM 6 - ĐỀ TÀI 5
-- MySQL 8.0.16+ (Laragon, có thực thi CHECK) | Laravel 11/12
-- Quy ước theo Laravel: id, created_at, updated_at
-- Mật khẩu mọi tài khoản demo: password   (đã hash bcrypt, Laravel đăng nhập được)
--
-- Cách import: HeidiSQL/phpMyAdmin (Laragon) -> chạy cả file
--   hoặc: mysql --default-character-set=utf8mb4 -u root < health_fitness_db.sql
-- File xóa và tạo lại các bảng mẫu trong health_fitness_db. Chỉ import để khởi tạo
-- hoặc reset database mẫu. Dùng SESSION_DRIVER=database và CACHE_STORE=database
-- với các bảng sessions, cache và cache_locks bên dưới.
--
-- php artisan test với RefreshDatabase: dùng SQLite in-memory và viết Migrations/Seeders
-- khớp tên bảng, tên cột của file SQL này. Không chạy php artisan migrate đè lên
-- database đã import SQL; hãy dùng database riêng cho các migration và test.
--
-- Tài khoản demo:
--   admin@healthapp.test   (Admin)
--   coach1@healthapp.test  (Coach)   coach2@healthapp.test (Coach)
--   an@healthapp.test      (User - mục tiêu giảm cân, có dữ liệu 7 ngày)
--   binh@healthapp.test    (User - có Premium)
--   chi@healthapp.test     (User - đang bị khóa, is_active = 0, để test chặn đăng nhập)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `health_fitness_db`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `health_fitness_db`;
SET NAMES utf8mb4;

DROP VIEW IF EXISTS user_workout_plan_progress;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS user_plan_day_completions, user_workout_plans, workout_plan_items, workout_plans,
    workout_plan_days,
    workout_logs, exercises, muscle_groups, meal_logs, foods, water_logs, weight_logs, health_profiles,
    user_subscriptions, membership_plans, articles, sessions, cache, cache_locks, users, seed_days;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- PHẦN 1: KHOA  (users, health_profiles, weight_logs)
-- =====================================================================
CREATE TABLE users (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    email_verified_at TIMESTAMP NULL DEFAULT NULL,
    password          VARCHAR(255) NOT NULL,
    role              ENUM('user','coach','admin') NOT NULL DEFAULT 'user',
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    avatar            VARCHAR(255) NULL,
    remember_token    VARCHAR(100) NULL,
    created_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bảng hệ thống theo migration Laravel 11/12 cho session và cache database.
CREATE TABLE sessions (
    id            VARCHAR(255) NOT NULL PRIMARY KEY,
    user_id       BIGINT UNSIGNED NULL,
    ip_address    VARCHAR(45) NULL,
    user_agent    TEXT NULL,
    payload       LONGTEXT NOT NULL,
    last_activity INT NOT NULL,
    INDEX sessions_user_id_index (user_id),
    INDEX sessions_last_activity_index (last_activity)
) ENGINE=InnoDB;

CREATE TABLE cache (
    `key`      VARCHAR(255) NOT NULL PRIMARY KEY,
    value      MEDIUMTEXT NOT NULL,
    expiration INT NOT NULL,
    INDEX cache_expiration_index (expiration)
) ENGINE=InnoDB;

CREATE TABLE cache_locks (
    `key`      VARCHAR(255) NOT NULL PRIMARY KEY,
    owner      VARCHAR(255) NOT NULL,
    expiration INT NOT NULL,
    INDEX cache_locks_expiration_index (expiration)
) ENGINE=InnoDB;

CREATE TABLE health_profiles (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           BIGINT UNSIGNED NOT NULL UNIQUE,
    height_cm         DECIMAL(5,1) NOT NULL,
    current_weight_kg DECIMAL(5,1) NOT NULL,
    target_weight_kg  DECIMAL(5,1) NOT NULL,
    birth_date        DATE NOT NULL,
    gender            ENUM('male','female') NOT NULL,
    activity_level    ENUM('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'light',
    goal              ENUM('lose','maintain','gain') NOT NULL DEFAULT 'maintain',
    water_goal_ml     INT UNSIGNED NOT NULL DEFAULT 2000,
    bmi               DECIMAL(4,1) NULL,
    bmr               DECIMAL(7,1) NULL,
    tdee              DECIMAL(7,1) NULL,
    target_calories   DECIMAL(7,1) NULL,
    created_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_hp_positive CHECK (
        height_cm > 0 AND current_weight_kg > 0 AND target_weight_kg > 0 AND water_goal_ml > 0
    ),
    CONSTRAINT fk_hp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Mỗi user có một bản ghi mỗi ngày. Dùng updateOrCreate theo (user_id, log_date).
-- Khoa: Form Request kiểm tra weight_kg bằng numeric|min:20|max:300.
CREATE TABLE weight_logs (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    BIGINT UNSIGNED NOT NULL,
    log_date   DATE NOT NULL,
    weight_kg  DECIMAL(5,1) NOT NULL,
    note       VARCHAR(255) NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_weight_user_date (user_id, log_date),
    CONSTRAINT chk_wl_weight_positive CHECK (weight_kg > 0),
    CONSTRAINT fk_wl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- PHẦN 2: TOÀN  (bài tập, nhật ký tập, giáo án, Premium)
-- =====================================================================
CREATE TABLE muscle_groups (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    image       VARCHAR(255) NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE exercises (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    muscle_group_id   BIGINT UNSIGNED NOT NULL,
    name              VARCHAR(150) NOT NULL,
    difficulty        ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    equipment         VARCHAR(100) NULL,
    calories_per_min  DECIMAL(5,2) NOT NULL,
    video_url         VARCHAR(255) NULL,
    instructions      TEXT NULL,
    image             VARCHAR(255) NULL,
    is_active         TINYINT(1) NOT NULL DEFAULT 1,
    created_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ex_name (name),
    INDEX idx_ex_group_difficulty_active (muscle_group_id, difficulty, is_active),
    CONSTRAINT chk_ex_calories_positive CHECK (calories_per_min > 0),
    CONSTRAINT fk_ex_mg FOREIGN KEY (muscle_group_id) REFERENCES muscle_groups(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE workout_logs (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          BIGINT UNSIGNED NOT NULL,
    exercise_id      BIGINT UNSIGNED NOT NULL,
    log_date         DATE NOT NULL,
    duration_minutes INT UNSIGNED NOT NULL,
    sets             INT UNSIGNED NULL,
    reps             INT UNSIGNED NULL,
    calories_burned  DECIMAL(8,2) NOT NULL DEFAULT 0,   -- = phút x calo/phút (lưu snapshot)
    note             VARCHAR(255) NULL,
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_wlog_user_date (user_id, log_date),
    CONSTRAINT chk_wlog_values CHECK (duration_minutes > 0 AND calories_burned >= 0),
    CONSTRAINT fk_wlog_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_wlog_ex   FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Giữ giáo án và tiến độ học viên khi khóa tài khoản Coach bằng is_active = 0.
CREATE TABLE workout_plans (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coach_id       BIGINT UNSIGNED NOT NULL,
    name           VARCHAR(150) NOT NULL,
    description    TEXT NULL,
    level          ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
    duration_weeks TINYINT UNSIGNED NOT NULL DEFAULT 4,
    cover_image    VARCHAR(255) NULL,
    is_premium     TINYINT(1) NOT NULL DEFAULT 0,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    created_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_wp_duration_positive CHECK (duration_weeks > 0),
    CONSTRAINT fk_wp_coach FOREIGN KEY (coach_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Mỗi day_number là một buổi cụ thể của toàn giáo án, kể cả khi giáo án có nhiều tuần.
CREATE TABLE workout_plan_days (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workout_plan_id BIGINT UNSIGNED NOT NULL,
    day_number      TINYINT UNSIGNED NOT NULL,
    created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wpd_plan_day (workout_plan_id, day_number),
    CONSTRAINT chk_wpd_day_positive CHECK (day_number > 0),
    CONSTRAINT fk_wpd_plan FOREIGN KEY (workout_plan_id) REFERENCES workout_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Toàn: dùng required|integer|min:1|max:255 và kiểm tra ngày thuộc đúng giáo án.
CREATE TABLE workout_plan_items (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workout_plan_id  BIGINT UNSIGNED NOT NULL,
    day_number       TINYINT UNSIGNED NOT NULL,          -- buổi tập thứ mấy trong giáo án
    exercise_id      BIGINT UNSIGNED NOT NULL,
    sets             INT UNSIGNED NULL,
    reps             INT UNSIGNED NULL,
    duration_minutes INT UNSIGNED NULL,
    sort_order       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_wpi_plan_day_order (workout_plan_id, day_number, sort_order),
    CONSTRAINT fk_wpi_day FOREIGN KEY (workout_plan_id, day_number)
        REFERENCES workout_plan_days(workout_plan_id, day_number) ON DELETE CASCADE,
    CONSTRAINT fk_wpi_ex   FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Giáo án đã có người theo chỉ được ẩn bằng is_active = 0 để giữ dữ liệu học viên.
-- Đọc progress_percent từ view user_workout_plan_progress. Tiến độ được tính từ các ngày thực tế.
CREATE TABLE user_workout_plans (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          BIGINT UNSIGNED NOT NULL,
    workout_plan_id  BIGINT UNSIGNED NOT NULL,
    started_at       DATE NOT NULL,
    status           ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
    created_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_uwp (user_id, workout_plan_id),
    UNIQUE KEY uq_uwp_id_plan (id, workout_plan_id),
    CONSTRAINT fk_uwp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_uwp_plan FOREIGN KEY (workout_plan_id) REFERENCES workout_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Hai khóa ngoại ghép bảo đảm buổi được tick thuộc đúng giáo án mà học viên đã đăng ký.
CREATE TABLE user_plan_day_completions (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_workout_plan_id BIGINT UNSIGNED NOT NULL,
    workout_plan_id      BIGINT UNSIGNED NOT NULL,
    day_number           TINYINT UNSIGNED NOT NULL,
    completed_at         TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    created_at           TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_upd (user_workout_plan_id, day_number),
    CONSTRAINT fk_upd_uwp FOREIGN KEY (user_workout_plan_id, workout_plan_id)
        REFERENCES user_workout_plans(id, workout_plan_id) ON DELETE CASCADE,
    CONSTRAINT fk_upd_day FOREIGN KEY (workout_plan_id, day_number)
        REFERENCES workout_plan_days(workout_plan_id, day_number) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- progress_percent = ROUND(số buổi đã tick / tổng số buổi đã khai báo * 100).
-- Khóa ngoại và khóa duy nhất của bảng tick giữ kết quả trong khoảng 0–100.
CREATE SQL SECURITY INVOKER VIEW user_workout_plan_progress AS
SELECT u.id AS user_workout_plan_id, u.user_id, u.workout_plan_id,
       COALESCE(d.total_days, 0) AS total_days,
       COALESCE(c.completed_days, 0) AS completed_days,
       COALESCE(ROUND(100 * c.completed_days / NULLIF(d.total_days, 0)), 0) AS progress_percent
FROM user_workout_plans AS u
LEFT JOIN (
    SELECT workout_plan_id, COUNT(*) AS total_days
    FROM workout_plan_days GROUP BY workout_plan_id
) AS d ON d.workout_plan_id = u.workout_plan_id
LEFT JOIN (
    SELECT user_workout_plan_id, COUNT(*) AS completed_days
    FROM user_plan_day_completions GROUP BY user_workout_plan_id
) AS c ON c.user_workout_plan_id = u.id;

-- Toàn: Form Request dùng unique:membership_plans,name khi tạo gói.
-- Khi sửa, dùng Rule::unique('membership_plans', 'name')->ignore($membershipPlan).
CREATE TABLE membership_plans (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    price         DECIMAL(12,0) NOT NULL DEFAULT 0,
    duration_days INT UNSIGNED NOT NULL DEFAULT 0,
    description   VARCHAR(255) NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mp_name (name),
    CONSTRAINT chk_mp_price_nonneg CHECK (price >= 0)
) ENGINE=InnoDB;

CREATE TABLE user_subscriptions (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             BIGINT UNSIGNED NOT NULL,
    membership_plan_id  BIGINT UNSIGNED NOT NULL,
    start_date          DATE NOT NULL,
    end_date            DATE NOT NULL,
    amount              DECIMAL(12,0) NOT NULL DEFAULT 0,
    transaction_code    VARCHAR(50) NOT NULL UNIQUE,
    status              ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
    created_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_us_user_status_end (user_id, status, end_date),
    UNIQUE KEY uq_us_one_active_per_user ((CASE WHEN status = 'active' THEN user_id ELSE NULL END)),
    CONSTRAINT chk_us_dates_and_amount CHECK (end_date >= start_date AND amount >= 0),
    CONSTRAINT fk_us_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_us_plan FOREIGN KEY (membership_plan_id) REFERENCES membership_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- PHẦN 3: THÀNH  (foods, meal_logs, water_logs, articles)
-- =====================================================================
CREATE TABLE foods (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    category   VARCHAR(50)  NOT NULL,                 -- nhóm thực phẩm
    unit       ENUM('100g', '100ml') NOT NULL DEFAULT '100g',
    calories   DECIMAL(7,2) NOT NULL,                 -- calo và macro tính theo unit
    protein    DECIMAL(6,2) NOT NULL DEFAULT 0,
    carb       DECIMAL(6,2) NOT NULL DEFAULT 0,
    fat        DECIMAL(6,2) NOT NULL DEFAULT 0,
    image      VARCHAR(255) NULL,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_food_name (name),
    INDEX idx_food_category_active (category, is_active),
    CONSTRAINT chk_food_nonneg CHECK (calories >= 0 AND protein >= 0 AND carb >= 0 AND fat >= 0)
) ENGINE=InnoDB;

CREATE TABLE meal_logs (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    BIGINT UNSIGNED NOT NULL,
    food_id    BIGINT UNSIGNED NOT NULL,
    log_date   DATE NOT NULL,
    meal_type  ENUM('breakfast','lunch','dinner','snack') NOT NULL,
    quantity_g DECIMAL(7,1) NOT NULL,                -- g hoặc ml theo unit_at_log
    unit_at_log ENUM('100g', '100ml') NOT NULL,       -- giữ đơn vị tại thời điểm ghi món
    calories   DECIMAL(8,2) NOT NULL DEFAULT 0,       -- snapshot đã tính sẵn
    protein    DECIMAL(7,2) NOT NULL DEFAULT 0,
    carb       DECIMAL(7,2) NOT NULL DEFAULT 0,
    fat        DECIMAL(7,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_meal_user_date (user_id, log_date),
    CONSTRAINT chk_meal_values CHECK (quantity_g > 0 AND calories >= 0 AND protein >= 0 AND carb >= 0 AND fat >= 0),
    CONSTRAINT fk_meal_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_meal_food FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE water_logs (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    BIGINT UNSIGNED NOT NULL,
    log_date   DATE NOT NULL,
    amount_ml  INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_water_user_date (user_id, log_date),
    CONSTRAINT chk_water_amount_positive CHECK (amount_ml > 0),
    CONSTRAINT fk_water_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Giữ bài viết khi khóa tài khoản tác giả bằng is_active = 0.
CREATE TABLE articles (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    author_id    BIGINT UNSIGNED NOT NULL,
    category     VARCHAR(50)  NOT NULL,
    title        VARCHAR(200) NOT NULL,
    slug         VARCHAR(220) NOT NULL UNIQUE,
    summary      VARCHAR(300) NULL,
    content      TEXT NOT NULL,
    thumbnail    VARCHAR(255) NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_art_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
-- DỮ LIỆU MẪU
-- =====================================================================

-- ---------- users (id 1 admin | 2-3 coach | 4-6 user) ----------
INSERT INTO users (id, name, email, password, role, is_active) VALUES
(1,'Quản Trị Viên','admin@healthapp.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',1),
(2,'HLV Nguyễn Hoàng','coach1@healthapp.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','coach',1),
(3,'HLV Trần Lan','coach2@healthapp.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','coach',1),
(4,'Lê Văn An','an@healthapp.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',1),
(5,'Phạm Thị Bình','binh@healthapp.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',1),
(6,'Võ Minh Chi','chi@healthapp.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',0);

-- ---------- health_profiles (ảnh chụp chỉ số mẫu dùng Mifflin-St Jeor) ----------
-- BMR = 10 * cân nặng (kg) + 6.25 * chiều cao (cm) - 5 * tuổi + (nam: 5, nữ: -161).
-- Mục tiêu mẫu: TDEE - 500 khi giảm, TDEE + 300 khi tăng, TDEE khi duy trì.
INSERT INTO health_profiles
(user_id,height_cm,current_weight_kg,target_weight_kg,birth_date,gender,activity_level,goal,water_goal_ml,bmi,bmr,tdee,target_calories) VALUES
(4,172.0,75.0,70.0,'1999-05-10','male','moderate','lose',2500,25.4,1695.0,2627.3,2127.3),
(5,160.0,52.0,55.0,'2002-03-20','female','light','gain',2000,20.3,1239.0,1703.6,2003.6),
(6,165.0,58.0,58.0,'1995-08-01','female','moderate','maintain',2000,21.3,1295.3,2007.7,2007.7);

-- ---------- helper: 7 ngày gần nhất (xoá ở cuối file) ----------
CREATE TABLE seed_days (d_off INT PRIMARY KEY);
INSERT INTO seed_days VALUES (0),(1),(2),(3),(4),(5),(6);

-- ---------- weight_logs ----------
INSERT INTO weight_logs (user_id, log_date, weight_kg)
SELECT 4, CURDATE() - INTERVAL d_off DAY, ROUND(75.0 + d_off * 0.2, 1) FROM seed_days;
INSERT INTO weight_logs (user_id, log_date, weight_kg) VALUES
(5, CURDATE(), 52.0), (5, CURDATE() - INTERVAL 7 DAY, 51.6);

-- ---------- muscle_groups (8) ----------
INSERT INTO muscle_groups (id, name, description) VALUES
(1,'Ngực','Nhóm cơ ngực lớn, ngực nhỏ'),
(2,'Lưng','Cơ xô, cơ thang, cơ lưng dưới'),
(3,'Vai','Cơ delta trước, giữa, sau'),
(4,'Tay','Tay trước (biceps) và tay sau (triceps)'),
(5,'Chân','Đùi trước, đùi sau, mông, bắp chân'),
(6,'Bụng','Cơ bụng và cơ lõi (core)'),
(7,'Cardio','Bài tập tim mạch đốt mỡ'),
(8,'Yoga & Giãn cơ','Bài tập linh hoạt, thăng bằng và kiểm soát nhịp thở');

-- ---------- exercises (36, calo/phút là giá trị ước tính minh họa) ----------
INSERT INTO exercises (id, muscle_group_id, name, difficulty, equipment, calories_per_min, video_url, instructions) VALUES
(1,1,'Hít đất (Push-up)','beginner','Không dụng cụ',7.00,NULL,'Chống tay rộng bằng vai, hạ ngực sát sàn rồi đẩy lên, giữ thân thẳng.'),
(2,1,'Đẩy ngực tạ đòn (Bench Press)','intermediate','Tạ đòn, ghế phẳng',6.00,NULL,'Nằm ghế, hạ tạ chạm ngực rồi đẩy lên, siết bả vai.'),
(3,1,'Đẩy ngực tạ đơn ghế dốc','intermediate','Tạ đơn, ghế dốc',5.50,NULL,'Ghế dốc 30 độ, đẩy tạ đơn lên trên ngực.'),
(4,1,'Ép ngực máy (Pec Deck)','beginner','Máy Pec Deck',4.50,NULL,'Ngồi thẳng lưng, ép hai tay về trước ngực.'),
(5,2,'Kéo xà (Pull-up)','advanced','Xà đơn',8.00,NULL,'Nắm xà rộng hơn vai, kéo cằm qua xà.'),
(6,2,'Kéo cáp ngồi (Seated Row)','beginner','Máy cáp',5.00,NULL,'Ngồi thẳng, kéo tay cầm về bụng, siết bả vai.'),
(7,2,'Deadlift','advanced','Tạ đòn',8.50,NULL,'Giữ lưng thẳng, kéo tạ từ sàn lên bằng hông và chân.'),
(8,2,'Chèo tạ đơn một tay','intermediate','Tạ đơn, ghế',5.50,NULL,'Một tay chống ghế, kéo tạ đơn về hông.'),
(9,3,'Đẩy vai tạ đơn','intermediate','Tạ đơn',5.50,NULL,'Ngồi thẳng, đẩy tạ đơn lên qua đầu.'),
(10,3,'Nâng tạ đơn sang ngang (Lateral Raise)','beginner','Tạ đơn',4.00,NULL,'Nâng hai tay sang ngang đến ngang vai.'),
(11,3,'Đẩy vai tạ đòn (Overhead Press)','advanced','Tạ đòn',6.00,NULL,'Đứng thẳng, đẩy tạ đòn từ vai lên cao.'),
(12,3,'Face Pull','beginner','Dây cáp',4.00,NULL,'Kéo dây cáp về phía mặt, khuỷu tay mở rộng.'),
(13,4,'Cuốn tạ đơn tay trước (Bicep Curl)','beginner','Tạ đơn',4.00,NULL,'Giữ khuỷu tay sát thân, cuốn tạ lên vai.'),
(14,4,'Cuốn tạ đòn EZ','intermediate','Tạ đòn EZ',4.50,NULL,'Cuốn thanh EZ lên ngực, hạ chậm.'),
(15,4,'Hít xà kép tay sau (Dips ghế)','beginner','Ghế',5.50,NULL,'Chống tay lên ghế, hạ người xuống rồi đẩy lên.'),
(16,4,'Đẩy tay sau dây cáp (Triceps Pushdown)','beginner','Dây cáp',4.00,NULL,'Khuỷu tay sát thân, đẩy dây cáp xuống.'),
(17,5,'Squat không tạ','beginner','Không dụng cụ',6.00,NULL,'Chân rộng bằng vai, hạ hông xuống như ngồi ghế.'),
(18,5,'Squat tạ đòn','advanced','Tạ đòn, giá squat',8.00,NULL,'Đặt tạ trên vai sau, squat sâu giữ lưng thẳng.'),
(19,5,'Lunge','intermediate','Không dụng cụ',6.50,NULL,'Bước một chân ra trước, hạ gối sau gần sàn.'),
(20,5,'Đạp đùi máy (Leg Press)','beginner','Máy Leg Press',6.00,NULL,'Đạp bàn đạp lên, không khóa gối.'),
(21,5,'Nâng bắp chân (Calf Raise)','beginner','Không dụng cụ',3.50,NULL,'Kiễng gót lên cao rồi hạ chậm.'),
(22,6,'Plank','beginner','Thảm',4.00,NULL,'Chống khuỷu tay, giữ thân thẳng, siết bụng.'),
(23,6,'Gập bụng (Crunch)','beginner','Thảm',4.50,NULL,'Nằm ngửa, gập thân trên hướng về gối.'),
(24,6,'Nâng chân treo xà','advanced','Xà đơn',5.50,NULL,'Treo người, nâng hai chân thẳng lên ngang hông.'),
(25,6,'Russian Twist','intermediate','Thảm',5.00,NULL,'Ngồi nghiêng người, xoay thân sang hai bên.'),
(26,7,'Chạy bộ','intermediate','Giày chạy',10.00,NULL,'Chạy tốc độ vừa phải, giữ nhịp thở đều.'),
(27,7,'Đạp xe','beginner','Xe đạp',8.00,NULL,'Đạp xe nhịp đều, giữ nhịp tim ổn định.'),
(28,7,'Nhảy dây','intermediate','Dây nhảy',12.00,NULL,'Nhảy nhẹ bằng mũi chân, xoay dây bằng cổ tay.'),
(29,7,'Burpee','advanced','Không dụng cụ',11.00,NULL,'Squat - chống tay - hít đất - bật nhảy.'),
(30,7,'Đi bộ nhanh','beginner','Giày thể thao',5.00,NULL,'Đi nhanh, vung tay, giữ lưng thẳng.'),
(31,7,'Bơi lội','intermediate','Hồ bơi',9.00,NULL,'Bơi sải liên tục, giữ nhịp thở.'),
(32,6,'Mountain Climber','intermediate','Không dụng cụ',9.00,NULL,'Tư thế plank, luân phiên đưa gối lên ngực nhanh.'),
(33,8,'Yoga chào mặt trời','beginner','Thảm',4.00,NULL,'Đứng thẳng, hít vào nâng tay, rồi thở ra gập người và hơi chùng gối. Bước ra tư thế plank, thu chân về và từ từ đứng lên.'),
(34,8,'Giãn cơ toàn thân','beginner','Thảm',2.50,NULL,'Xoay vai nhẹ, duỗi tay và giãn lần lượt bắp chân, đùi và lưng. Giữ từng tư thế trong tầm thoải mái và thở đều.'),
(35,8,'Tư thế đứa trẻ (Child''s Pose)','beginner','Thảm',2.00,NULL,'Quỳ trên thảm, đưa hông về phía gót chân và cúi thân về trước. Duỗi tay trước mặt hoặc đặt dọc thân, rồi thở chậm.'),
(36,8,'Pilates cơ bản','beginner','Thảm',3.50,NULL,'Nằm ngửa, co gối và đặt hai bàn chân trên thảm. Thở ra khi nâng hông từ từ, hít vào khi hạ xuống và giữ vai thả lỏng.');

-- ---------- workout_logs (User An + Bình) ----------
INSERT INTO workout_logs (user_id, exercise_id, log_date, duration_minutes, sets, reps)
SELECT 4, 26, CURDATE() - INTERVAL d_off DAY, 25, NULL, NULL FROM seed_days WHERE d_off IN (1,3,5)
UNION ALL
SELECT 4, 17, CURDATE() - INTERVAL d_off DAY, 15, 3, 15 FROM seed_days WHERE d_off IN (0,2,4,6)
UNION ALL
SELECT 4, 22, CURDATE() - INTERVAL d_off DAY, 10, 3, NULL FROM seed_days WHERE d_off IN (0,2,4)
UNION ALL
SELECT 5, 20, CURDATE(), 20, 4, 12 FROM seed_days WHERE d_off = 0
UNION ALL
SELECT 5, 13, CURDATE() - INTERVAL 1 DAY, 15, 3, 12 FROM seed_days WHERE d_off = 0;

-- Dùng khóa chính để chạy được khi SQL_SAFE_UPDATES = 1.
UPDATE workout_logs AS w FORCE INDEX (PRIMARY) JOIN exercises AS e ON e.id = w.exercise_id
SET w.calories_burned = ROUND(w.duration_minutes * e.calories_per_min, 2)
WHERE w.id > 0;

-- ---------- workout_plans + days + items ----------
INSERT INTO workout_plans (id, coach_id, name, description, level, duration_weeks, is_premium) VALUES
(1,2,'Giảm mỡ cho người mới - 5 buổi','Lịch 1 tuần cho người mới, kết hợp cardio nhẹ và bài tập dùng trọng lượng cơ thể.','beginner',1,0),
(2,3,'Tăng cơ toàn thân - 4 buổi','Lịch 1 tuần theo nhóm cơ với tạ, dành cho người đã quen tập.','intermediate',1,1),
(3,3,'Cardio - 3 buổi','Lịch 1 tuần gồm ba buổi cardio.','intermediate',1,0);

INSERT INTO workout_plan_days (workout_plan_id, day_number) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),
(2,1),(2,2),(2,3),(2,4),
(3,1),(3,2),(3,3);

INSERT INTO workout_plan_items (workout_plan_id, day_number, exercise_id, sets, reps, duration_minutes, sort_order) VALUES
(1,1,30,NULL,NULL,20,1),(1,1,1,3,10,NULL,2),(1,1,22,3,NULL,1,3),
(1,2,17,3,15,NULL,1),(1,2,19,3,10,NULL,2),(1,2,23,3,15,NULL,3),
(1,3,27,NULL,NULL,30,1),
(1,4,1,3,12,NULL,1),(1,4,13,3,12,NULL,2),(1,4,32,3,NULL,1,3),
(1,5,26,NULL,NULL,25,1),(1,5,25,3,20,NULL,2),
(2,1,2,4,10,NULL,1),(2,1,3,3,12,NULL,2),(2,1,15,3,12,NULL,3),
(2,2,7,4,6,NULL,1),(2,2,8,3,10,NULL,2),(2,2,14,3,10,NULL,3),
(2,3,18,4,8,NULL,1),(2,3,20,3,12,NULL,2),(2,3,21,4,15,NULL,3),
(2,4,11,4,8,NULL,1),(2,4,10,3,15,NULL,2),(2,4,24,3,10,NULL,3),
(3,1,26,NULL,NULL,25,1),
(3,2,28,NULL,NULL,15,1),(3,2,29,3,10,NULL,2),
(3,3,31,NULL,NULL,30,1);

-- An đã bắt đầu giáo án 1 và hoàn thành 2/5 buổi (40%)
INSERT INTO user_workout_plans (id, user_id, workout_plan_id, started_at, status) VALUES
(1,4,1,CURDATE() - INTERVAL 3 DAY,'active');
INSERT INTO user_plan_day_completions (user_workout_plan_id, workout_plan_id, day_number)
VALUES (1,1,1),(1,1,2);

-- ---------- membership_plans + subscription ----------
INSERT INTO membership_plans (id, name, price, duration_days, description) VALUES
(1,'Free',0,0,'Giáo án miễn phí, nhật ký, dashboard cơ bản'),
(2,'Premium Tháng',99000,30,'Mở khóa toàn bộ giáo án Premium trong 30 ngày'),
(3,'Premium Năm',990000,365,'Mở khóa toàn bộ giáo án Premium trong 365 ngày (tiết kiệm 2 tháng)');
INSERT INTO user_subscriptions (user_id, membership_plan_id, start_date, end_date, amount, transaction_code, status) VALUES
(5,2,CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 20 DAY, 99000,'TXN-DEMO-0001','active');

-- ---------- foods (47 món mẫu, calo và macro trên 100g hoặc 100ml) ----------
-- Dầu ô liu quy đổi theo khoảng 91 g/100 ml (mật độ mẫu 0,91 g/ml, Codex CXS 33-1981).
INSERT INTO foods (id, name, category, unit, calories, protein, carb, fat) VALUES
(1,'Cơm trắng','Tinh bột','100g',130,2.7,28,0.3),
(2,'Cơm gạo lứt','Tinh bột','100g',111,2.6,23,0.9),
(3,'Bún tươi','Tinh bột','100g',110,1.7,25,0.1),
(4,'Bánh phở tươi','Tinh bột','100g',109,1.8,24.5,0.2),
(5,'Khoai lang luộc','Tinh bột','100g',86,1.6,20,0.1),
(6,'Yến mạch','Tinh bột','100g',389,16.9,66.3,6.9),
(7,'Bánh mì trắng','Tinh bột','100g',265,9,49,3.2),
(8,'Khoai tây luộc','Tinh bột','100g',87,1.9,20,0.1),
(9,'Ức gà luộc','Thịt & hải sản','100g',165,31,0,3.6),
(10,'Đùi gà bỏ da','Thịt & hải sản','100g',177,24,0,8),
(11,'Thịt heo nạc','Thịt & hải sản','100g',143,21,0,6),
(12,'Thịt bò nạc','Thịt & hải sản','100g',217,26,0,12),
(13,'Cá hồi','Thịt & hải sản','100g',208,20,0,13),
(14,'Cá tra','Thịt & hải sản','100g',90,16,0,2.5),
(15,'Tôm','Thịt & hải sản','100g',99,24,0.2,0.3),
(16,'Trứng gà luộc','Trứng & sữa','100g',155,13,1.1,11),
(17,'Đậu hũ','Đậu & hạt','100g',76,8,1.9,4.8),
(18,'Mực','Thịt & hải sản','100g',92,15.6,3.1,1.4),
(19,'Sữa tươi không đường','Trứng & sữa','100ml',61,3.2,4.8,3.3),
(20,'Sữa chua không đường','Trứng & sữa','100g',59,3.5,4.7,3.3),
(21,'Phô mai','Trứng & sữa','100g',403,25,1.3,33),
(22,'Sữa đậu nành','Trứng & sữa','100ml',54,3.3,6,1.8),
(23,'Chuối','Trái cây','100g',89,1.1,23,0.3),
(24,'Táo','Trái cây','100g',52,0.3,14,0.2),
(25,'Cam','Trái cây','100g',47,0.9,12,0.1),
(26,'Xoài','Trái cây','100g',60,0.8,15,0.4),
(27,'Dưa hấu','Trái cây','100g',30,0.6,7.6,0.2),
(28,'Bơ','Trái cây','100g',160,2,8.5,14.7),
(29,'Thanh long','Trái cây','100g',60,1.2,13,0),
(30,'Bông cải xanh','Rau củ','100g',34,2.8,7,0.4),
(31,'Cà rốt','Rau củ','100g',41,0.9,10,0.2),
(32,'Rau muống luộc','Rau củ','100g',19,2.6,3.1,0.2),
(33,'Cà chua','Rau củ','100g',18,0.9,3.9,0.2),
(34,'Dưa leo','Rau củ','100g',15,0.7,3.6,0.1),
(35,'Cải xanh','Rau củ','100g',13,1.5,2.2,0.2),
(36,'Hạnh nhân','Đậu & hạt','100g',579,21,22,50),
(37,'Đậu phộng','Đậu & hạt','100g',567,26,16,49),
(38,'Dầu ô liu','Dầu & chất béo','100ml',804.44,0,0,91),
(39,'Bơ đậu phộng','Đậu & hạt','100g',588,25,20,50),
(40,'Phở bò','Món ăn Việt','100g',90,5.5,11,2.5),
(41,'Bánh mì thịt','Món ăn Việt','100g',250,10,30,10),
(42,'Cơm tấm sườn','Món ăn Việt','100g',170,8,22,5),
(43,'Gỏi cuốn','Món ăn Việt','100g',100,5,15,2),
(44,'Bún bò Huế','Món ăn Việt','100g',95,5.5,11,3),
(45,'Cà phê đen không đường','Đồ uống','100ml',2,0.3,0,0),
(46,'Nước cam ép','Đồ uống','100ml',45,0.7,10.4,0.2),
(47,'Trà sữa trân châu','Đồ uống','100ml',80,0.8,16,1.5);

-- ---------- meal_logs (An: 7 ngày; Bình: 2 ngày) ----------
INSERT INTO meal_logs (user_id, food_id, log_date, meal_type, quantity_g, unit_at_log)
SELECT s.user_id, s.food_id, s.log_date, s.meal_type, s.quantity_g, f.unit
FROM (
SELECT 4 AS user_id, 6 AS food_id, CURDATE() - INTERVAL d_off DAY AS log_date,
       'breakfast' AS meal_type, 50 AS quantity_g FROM seed_days
UNION ALL SELECT 4, 23, CURDATE() - INTERVAL d_off DAY, 'breakfast', 100 FROM seed_days
UNION ALL SELECT 4, 19, CURDATE() - INTERVAL d_off DAY, 'breakfast', 200 FROM seed_days
UNION ALL SELECT 4, 1,  CURDATE() - INTERVAL d_off DAY, 'lunch', 200 + (d_off % 3) * 20 FROM seed_days
UNION ALL SELECT 4, 9,  CURDATE() - INTERVAL d_off DAY, 'lunch', 150 FROM seed_days
UNION ALL SELECT 4, 30, CURDATE() - INTERVAL d_off DAY, 'lunch', 100 FROM seed_days
UNION ALL SELECT 4, 2,  CURDATE() - INTERVAL d_off DAY, 'dinner', 150 FROM seed_days
UNION ALL SELECT 4, 13, CURDATE() - INTERVAL d_off DAY, 'dinner', 120 FROM seed_days
UNION ALL SELECT 4, 32, CURDATE() - INTERVAL d_off DAY, 'dinner', 100 FROM seed_days
UNION ALL SELECT 4, 24, CURDATE() - INTERVAL d_off DAY, 'snack', 150 FROM seed_days WHERE d_off < 5
UNION ALL SELECT 5, 16, CURDATE() - INTERVAL d_off DAY, 'breakfast', 100 FROM seed_days WHERE d_off < 2
UNION ALL SELECT 5, 7,  CURDATE() - INTERVAL d_off DAY, 'breakfast', 80  FROM seed_days WHERE d_off < 2
UNION ALL SELECT 5, 42, CURDATE() - INTERVAL d_off DAY, 'lunch', 300 FROM seed_days WHERE d_off < 2
UNION ALL SELECT 5, 1,  CURDATE() - INTERVAL d_off DAY, 'dinner', 250 FROM seed_days WHERE d_off < 2
UNION ALL SELECT 5, 12, CURDATE() - INTERVAL d_off DAY, 'dinner', 150 FROM seed_days WHERE d_off < 2
UNION ALL SELECT 5, 39, CURDATE() - INTERVAL d_off DAY, 'snack', 30 FROM seed_days WHERE d_off < 2
) AS s JOIN foods AS f ON f.id = s.food_id;

-- Chỉ tính snapshot khi seed. Giao diện nhật ký dùng unit_at_log để hiển thị g hoặc ml.
UPDATE meal_logs AS m FORCE INDEX (PRIMARY) JOIN foods AS f ON f.id = m.food_id
SET m.calories = ROUND(f.calories * m.quantity_g / 100, 2),
    m.protein  = ROUND(f.protein  * m.quantity_g / 100, 2),
    m.carb     = ROUND(f.carb     * m.quantity_g / 100, 2),
    m.fat      = ROUND(f.fat      * m.quantity_g / 100, 2)
WHERE m.id > 0;

-- ---------- water_logs ----------
INSERT INTO water_logs (user_id, log_date, amount_ml)
SELECT 4, CURDATE() - INTERVAL d_off DAY, 250 FROM seed_days
UNION ALL SELECT 4, CURDATE() - INTERVAL d_off DAY, 500 FROM seed_days
UNION ALL SELECT 4, CURDATE() - INTERVAL d_off DAY, 500 FROM seed_days
UNION ALL SELECT 4, CURDATE() - INTERVAL d_off DAY, 250 + (d_off % 3) * 250 FROM seed_days
UNION ALL SELECT 4, CURDATE() - INTERVAL d_off DAY, 500 FROM seed_days WHERE d_off % 2 = 0
UNION ALL SELECT 5, CURDATE(), 200 FROM seed_days WHERE d_off = 0
UNION ALL SELECT 5, CURDATE(), 500 FROM seed_days WHERE d_off = 0;

-- ---------- articles ----------
INSERT INTO articles (author_id, category, title, slug, summary, content) VALUES
(2,'Dinh dưỡng','5 nguyên tắc ăn uống để giảm mỡ bền vững','5-nguyen-tac-an-uong-giam-mo','Ăn thâm hụt calo vừa phải, đủ đạm và rau xanh.','Giảm mỡ hiệu quả bắt đầu từ việc ăn thâm hụt khoảng 300-500 kcal so với TDEE, ăn đủ đạm (1.6-2 g/kg), nhiều rau xanh, hạn chế đồ uống có đường và ngủ đủ giấc.'),
(2,'Tập luyện','Người mới bắt đầu nên tập bao nhiêu buổi mỗi tuần?','nguoi-moi-bat-dau-tap-bao-nhieu-buoi','3-4 buổi/tuần là đủ để tiến bộ mà không quá tải.','Người mới nên bắt đầu 3 buổi/tuần, mỗi buổi 45-60 phút, ưu tiên các bài compound như squat, hít đất, kéo. Tăng dần khối lượng mỗi tuần.'),
(3,'Lối sống','Uống bao nhiêu nước mỗi ngày là đủ?','uong-bao-nhieu-nuoc-moi-ngay','Khoảng 30-35 ml/kg cân nặng, tăng khi tập luyện nhiều.','Nhu cầu nước phụ thuộc cân nặng, thời tiết và cường độ vận động. Cách đơn giản: chia nhỏ lượng nước, uống đều trong ngày và theo dõi màu nước tiểu.'),
(1,'Dinh dưỡng','Cách tính BMI, BMR và TDEE','cach-tinh-bmi-bmr-tdee','Hiểu các chỉ số cơ bản để đặt mục tiêu calo.','BMI = cân nặng / chiều cao^2. BMR (Mifflin-St Jeor): nam = 10W + 6.25H - 5A + 5; nữ = 10W + 6.25H - 5A - 161. TDEE = BMR x hệ số vận động (1.2 - 1.9).');

DROP TABLE seed_days;

-- =====================================================================
-- KIỂM TRA NHANH (bỏ comment để chạy)
-- =====================================================================
-- SELECT user_id, log_date, SUM(calories) kcal_in FROM meal_logs GROUP BY user_id, log_date ORDER BY log_date DESC;
-- SELECT user_id, log_date, SUM(calories_burned) kcal_out FROM workout_logs GROUP BY user_id, log_date;
-- SELECT user_id, log_date, SUM(amount_ml) ml FROM water_logs GROUP BY user_id, log_date;
