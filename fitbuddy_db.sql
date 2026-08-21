-- ============================================================
--  FitBuddy Database — fitbuddy_db
--  สร้างโดย: FitBuddy Team | ปรับปรุง: 2026-08-18
--  รองรับ: MySQL 5.7+ / MariaDB 10.3+
--  Charset: utf8mb4 | Timezone: Asia/Bangkok (UTC+7)
-- ============================================================

-- สร้างและเลือกฐานข้อมูล
CREATE DATABASE IF NOT EXISTS fitbuddy_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE fitbuddy_db;

-- ปิด Foreign Key ชั่วคราวระหว่าง DROP
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS user_photos;
DROP TABLE IF EXISTS direct_messages;
DROP TABLE IF EXISTS match_chats;
DROP TABLE IF EXISTS match_members;
DROP TABLE IF EXISTS friends;
DROP TABLE IF EXISTS matches;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. ตาราง users — ข้อมูลสมาชิกทั้งหมด
-- ============================================================
CREATE TABLE users (
  id             INT          NOT NULL AUTO_INCREMENT,
  username       VARCHAR(60)  NOT NULL UNIQUE              COMMENT 'ชื่อผู้ใช้ (unique)',
  password       VARCHAR(255) NOT NULL                     COMMENT 'รหัสผ่าน (bcrypt hash)',
  fullname       VARCHAR(120) NOT NULL                     COMMENT 'ชื่อ-นามสกุล',
  email          VARCHAR(120)          DEFAULT NULL UNIQUE COMMENT 'อีเมล (optional)',
  phone          VARCHAR(20)           DEFAULT NULL        COMMENT 'เบอร์โทรศัพท์',
  role           ENUM('user','admin')  DEFAULT 'user'      COMMENT 'บทบาท: user | admin',

  -- ข้อมูล Profile (กรอกตอน Onboarding)
  profile_img    VARCHAR(255)          DEFAULT NULL        COMMENT 'path รูปโปรไฟล์ (uploads/...)',
  favorite_sport VARCHAR(60)           DEFAULT NULL        COMMENT 'กีฬาที่ชอบ',
  skill_level    ENUM('Beginner','Intermediate','Advanced','Pro')
                                       DEFAULT 'Beginner'  COMMENT 'ระดับฝีมือ',
  location       VARCHAR(120)          DEFAULT NULL        COMMENT 'ย่าน/จังหวัดที่อยู่',
  bio            TEXT                  DEFAULT NULL        COMMENT 'คำแนะนำตัว',

  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่สมัคร',

  PRIMARY KEY (id),
  INDEX idx_username (username),
  INDEX idx_role     (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ข้อมูลสมาชิกทั้งหมดของระบบ FitBuddy';


-- ============================================================
-- 2. ตาราง matches — กิจกรรม/แมตช์กีฬา
-- ============================================================
CREATE TABLE matches (
  id             INT          NOT NULL AUTO_INCREMENT,
  user_id        INT          NOT NULL                     COMMENT 'รหัส Host ผู้สร้าง (FK → users.id)',
  sport_type     VARCHAR(60)  NOT NULL                     COMMENT 'ประเภทกีฬา เช่น ฟุตบอล, บาสเกตบอล',
  title          VARCHAR(200) NOT NULL                     COMMENT 'ชื่อกิจกรรม',
  location       VARCHAR(200) NOT NULL                     COMMENT 'ชื่อสถานที่/ที่อยู่',
  latitude       DECIMAL(10,7)         DEFAULT NULL        COMMENT 'ละติจูด (Google Maps)',
  longitude      DECIMAL(10,7)         DEFAULT NULL        COMMENT 'ลองจิจูด (Google Maps)',
  match_date     DATE         NOT NULL                     COMMENT 'วันที่จัดกิจกรรม',
  match_time     TIME         NOT NULL                     COMMENT 'เวลาจัดกิจกรรม',
  max_players    TINYINT      NOT NULL DEFAULT 10          COMMENT 'จำนวนผู้เล่นสูงสุด',
  current_players TINYINT     NOT NULL DEFAULT 1           COMMENT 'จำนวนผู้เล่นปัจจุบัน (approved)',
  details        TEXT                  DEFAULT NULL        COMMENT 'รายละเอียดเพิ่มเติม',
  status         ENUM('open','full','completed','cancelled')
                              NOT NULL DEFAULT 'open'      COMMENT 'สถานะแมตช์',
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  CONSTRAINT fk_matches_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_match_sport  (sport_type),
  INDEX idx_match_status (status),
  INDEX idx_match_date   (match_date),
  INDEX idx_match_user   (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='กิจกรรม/แมตช์กีฬาที่สร้างโดยผู้ใช้';


-- ============================================================
-- 3. ตาราง match_members — สมาชิกในแต่ละแมตช์
-- ============================================================
CREATE TABLE match_members (
  id         INT  NOT NULL AUTO_INCREMENT,
  match_id   INT  NOT NULL               COMMENT 'FK → matches.id',
  user_id    INT  NOT NULL               COMMENT 'FK → users.id',
  status     ENUM('pending','approved','rejected')
                  NOT NULL DEFAULT 'pending' COMMENT 'สถานะคำขอ',
  is_read    TINYINT(1) NOT NULL DEFAULT 0   COMMENT '0=ยังไม่อ่าน (แจ้งเตือน Host)',
  joined_at  DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันที่ส่งคำขอ',

  PRIMARY KEY (id),
  UNIQUE KEY uq_match_user (match_id, user_id),
  CONSTRAINT fk_mm_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
  CONSTRAINT fk_mm_user  FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
  INDEX idx_mm_status  (status),
  INDEX idx_mm_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='สมาชิกที่เข้าร่วม / ส่งคำขอเข้าร่วมแมตช์';


-- ============================================================
-- 4. ตาราง match_chats — แชทในห้องกิจกรรม
-- ============================================================
CREATE TABLE match_chats (
  id         INT      NOT NULL AUTO_INCREMENT,
  match_id   INT      NOT NULL             COMMENT 'FK → matches.id',
  user_id    INT      NOT NULL             COMMENT 'FK → users.id (ผู้ส่ง)',
  message    TEXT     NOT NULL             COMMENT 'เนื้อหาข้อความ',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  CONSTRAINT fk_mc_match FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_user  FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
  INDEX idx_mc_match (match_id),
  INDEX idx_mc_time  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ข้อความแชทในห้องกิจกรรม (Match Chat Room)';


-- ============================================================
-- 5. ตาราง friends — ระบบเพื่อน
-- ============================================================
CREATE TABLE friends (
  id         INT  NOT NULL AUTO_INCREMENT,
  user_id    INT  NOT NULL                 COMMENT 'ผู้ส่งคำขอ (FK → users.id)',
  friend_id  INT  NOT NULL                 COMMENT 'ผู้รับคำขอ (FK → users.id)',
  status     ENUM('pending','accepted','rejected')
                  NOT NULL DEFAULT 'pending' COMMENT 'สถานะความเป็นเพื่อน',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  UNIQUE KEY uq_friendship (user_id, friend_id),
  CONSTRAINT fk_fr_user   FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_fr_friend FOREIGN KEY (friend_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_fr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ความสัมพันธ์เพื่อนระหว่างผู้ใช้';


-- ============================================================
-- 6. ตาราง direct_messages — แชทส่วนตัวระหว่างผู้ใช้
-- ============================================================
CREATE TABLE direct_messages (
  id          INT      NOT NULL AUTO_INCREMENT,
  sender_id   INT      NOT NULL               COMMENT 'ผู้ส่ง (FK → users.id)',
  receiver_id INT      NOT NULL               COMMENT 'ผู้รับ (FK → users.id)',
  message     TEXT     NOT NULL               COMMENT 'เนื้อหาข้อความ',
  is_read     TINYINT(1) NOT NULL DEFAULT 0   COMMENT '0=ยังไม่อ่าน, 1=อ่านแล้ว',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  CONSTRAINT fk_dm_sender   FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_dm_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_dm_sender   (sender_id),
  INDEX idx_dm_receiver (receiver_id),
  INDEX idx_dm_time     (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ข้อความส่วนตัว (Direct Message) ระหว่างผู้ใช้';


-- ============================================================
-- 7. ตาราง user_photos — แกลเลอรีรูปโปรไฟล์เพิ่มเติม
-- ============================================================
CREATE TABLE user_photos (
  id         INT          NOT NULL AUTO_INCREMENT,
  user_id    INT          NOT NULL               COMMENT 'FK → users.id',
  photo_path VARCHAR(255) NOT NULL               COMMENT 'path ไฟล์รูป (uploads/gallery/...)',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_up_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='แกลเลอรีรูปภาพเพิ่มเติมของผู้ใช้';


-- ============================================================
-- ข้อมูลตัวอย่าง (Seed Data)
-- รหัสผ่านทุกคน: "password123" (bcrypt hash)
-- ============================================================

-- Admin
INSERT INTO users (username, password, fullname, email, phone, role, favorite_sport, skill_level, location, bio) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ผู้ดูแลระบบ', 'admin@fitbuddy.com', '0800000000', 'admin', 'ฟุตบอล', 'Pro', 'กรุงเทพฯ', 'Admin ระบบ FitBuddy');

-- Users ทั่วไป
INSERT INTO users (username, password, fullname, email, phone, role, favorite_sport, skill_level, location, bio) VALUES
('somchai', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'สมชาย สายลุย', 'somchai@email.com', '0812345678', 'user', 'ฟุตบอล', 'Intermediate', 'พระนครศรีอยุธยา', 'ชอบเล่นฟุตบอลยามเย็น หาทีมด้วยนะ!'),
('malee', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'มาลี รักกีฬา', 'malee@email.com', '0898765432', 'user', 'แบดมินตัน', 'Beginner', 'นนทบุรี', 'สาวรักแบดมินตัน พร้อมลุยทุกวันหยุด'),
('prasit', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ประสิทธิ์ ใจดี', 'prasit@email.com', '0856781234', 'user', 'บาสเกตบอล', 'Advanced', 'ปทุมธานี', 'บาสเกตบอลคือชีวิต! ยินดีต้อนรับทุกระดับ');

-- Matches (Host = somchai id=2, prasit id=4)
INSERT INTO matches (user_id, sport_type, title, location, latitude, longitude, match_date, match_time, max_players, current_players, details, status) VALUES
(2, 'ฟุตบอล',      'แมตช์ฟุตบอล 5 คน หาคนเพิ่ม!', 'สนามฟุตบอลอยุธยา ถ.โรจนะ', 14.3692, 100.5877, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '17:00:00', 10, 3, 'เล่นสบายๆ ไม่แข่งขัน รับทุกระดับ สนามหญ้าเทียม ค่าสนาม 50 บ./คน', 'open'),
(4, 'บาสเกตบอล',   'บาสยามเย็น สวนสาธารณะปทุม',   'สวนสาธารณะเมืองปทุมธานี',  14.0208, 100.5250, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '18:30:00', 6,  2, 'มาออกกำลังกายด้วยกัน ไม่ต้องเก่งมาก แค่มีใจรัก', 'open');

-- Match Members
-- Match 1: somchai (host=approved), malee (pending), prasit (approved)
INSERT INTO match_members (match_id, user_id, status, is_read, joined_at) VALUES
(1, 2, 'approved', 1, NOW()),
(1, 3, 'pending',  0, NOW()),
(1, 4, 'approved', 1, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- Match 2: prasit (host=approved), somchai (approved)
INSERT INTO match_members (match_id, user_id, status, is_read, joined_at) VALUES
(2, 4, 'approved', 1, NOW()),
(2, 2, 'approved', 1, DATE_SUB(NOW(), INTERVAL 30 MINUTE));

-- Friends (somchai <-> malee: accepted | somchai -> prasit: pending)
INSERT INTO friends (user_id, friend_id, status) VALUES
(2, 3, 'accepted'),
(2, 4, 'pending');

-- Direct Messages (somchai <-> malee)
INSERT INTO direct_messages (sender_id, receiver_id, message, is_read) VALUES
(2, 3, 'สวัสดีครับ มาเล่นด้วยกันมั้ย?', 1),
(3, 2, 'สวัสดีค่ะ พร้อมเลยค่ะ!', 1),
(2, 3, 'แล้วเจอกันที่สนามนะครับ', 0);

-- Match Chats (Match 1)
INSERT INTO match_chats (match_id, user_id, message) VALUES
(1, 2, 'ยินดีต้อนรับทุกคนนะครับ!'),
(1, 4, 'ขอบคุณที่รับเข้าทีมครับ'),
(1, 2, 'เจอกันตามเวลานะครับทุกคน 😄');

-- User Photos (malee มีรูปแกลเลอรี)
INSERT INTO user_photos (user_id, photo_path) VALUES
(3, 'uploads/gallery/sample_gallery_1.jpg');


-- ============================================================
-- View ที่มีประโยชน์ (Optional)
-- ============================================================

-- View: รายละเอียดแมตช์พร้อมชื่อ Host
CREATE OR REPLACE VIEW v_matches_with_host AS
SELECT
  m.*,
  u.fullname  AS host_name,
  u.username  AS host_username,
  u.profile_img AS host_img
FROM matches m
JOIN users u ON m.user_id = u.id;

-- View: รายชื่อเพื่อนที่ accepted พร้อมข้อมูล
CREATE OR REPLACE VIEW v_friends_accepted AS
SELECT
  f.id,
  f.user_id,
  u1.fullname  AS user_name,
  f.friend_id,
  u2.fullname  AS friend_name,
  u2.profile_img AS friend_img,
  u2.favorite_sport,
  u2.location   AS friend_location,
  f.created_at
FROM friends f
JOIN users u1 ON f.user_id   = u1.id
JOIN users u2 ON f.friend_id = u2.id
WHERE f.status = 'accepted';

-- ============================================================
-- ตรวจสอบผลลัพธ์
-- ============================================================
SELECT 'users'           AS `table`, COUNT(*) AS total FROM users
UNION ALL
SELECT 'matches',                     COUNT(*)          FROM matches
UNION ALL
SELECT 'match_members',               COUNT(*)          FROM match_members
UNION ALL
SELECT 'match_chats',                 COUNT(*)          FROM match_chats
UNION ALL
SELECT 'friends',                     COUNT(*)          FROM friends
UNION ALL
SELECT 'direct_messages',             COUNT(*)          FROM direct_messages
UNION ALL
SELECT 'user_photos',                 COUNT(*)          FROM user_photos;
