SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `campus_lost_found`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `campus_lost_found`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS user_activities, login_attempts, admin_logs, report_matches, notifications, found_reports, lost_reports, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100)  NOT NULL,
  email          VARCHAR(150)  NOT NULL UNIQUE,
  password_hash  VARCHAR(255)  NOT NULL,
  role           ENUM('viewer','admin') NOT NULL DEFAULT 'viewer',
  phone          VARCHAR(25)   NULL,
  campus_id      VARCHAR(30)   NULL COMMENT 'NIM / NIP',
  avatar         VARCHAR(255)  NULL COMMENT 'nama file di uploads/avatars',
  theme          ENUM('light','dark') NOT NULL DEFAULT 'light',
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  last_login_at  DATETIME      NULL,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(80) NOT NULL UNIQUE,
  slug        VARCHAR(90) NOT NULL UNIQUE,
  icon        VARCHAR(10) NULL,
  created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE lost_reports (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_code    CHAR(10)     NOT NULL UNIQUE,
  user_id          INT UNSIGNED NULL,
  reporter_name    VARCHAR(100) NOT NULL,
  reporter_contact VARCHAR(150) NOT NULL,
  category_id      INT UNSIGNED NOT NULL,
  title            VARCHAR(150) NOT NULL,
  description      TEXT         NOT NULL,
  color            VARCHAR(40)  NULL,
  brand            VARCHAR(80)  NULL,
  location_lost    VARCHAR(150) NOT NULL,
  date_lost        DATE         NOT NULL,
  time_lost        TIME         NULL COMMENT 'perkiraan jam kehilangan',
  image            VARCHAR(255) NULL,
  status           ENUM('open','matched','reunited','closed') NOT NULL DEFAULT 'open',
  is_verified      TINYINT(1)   NOT NULL DEFAULT 0,
  verified_at      DATETIME     NULL,
  verified_by      INT UNSIGNED NULL,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_lost_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_lost_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_lost_verifier FOREIGN KEY (verified_by) REFERENCES users(id)      ON DELETE SET NULL,
  INDEX idx_lost_status (status),
  INDEX idx_lost_verified (is_verified),
  INDEX idx_lost_date (date_lost),
  INDEX idx_lost_created (created_at),
  INDEX idx_lost_status_created (status, created_at),
  FULLTEXT KEY ft_lost (title, description)
) ENGINE=InnoDB;

CREATE TABLE found_reports (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_code    CHAR(10)     NOT NULL UNIQUE,
  user_id          INT UNSIGNED NULL,
  reporter_name    VARCHAR(100) NOT NULL,
  reporter_contact VARCHAR(150) NOT NULL,
  category_id      INT UNSIGNED NOT NULL,
  title            VARCHAR(150) NOT NULL,
  description      TEXT         NOT NULL,
  color            VARCHAR(40)  NULL,
  brand            VARCHAR(80)  NULL,
  location_found   VARCHAR(150) NOT NULL,
  date_found       DATE         NOT NULL,
  storage_location VARCHAR(150) NULL COMMENT 'Tempat barang disimpan (pos satpam, dll)',
  image            VARCHAR(255) NULL,
  status           ENUM('open','matched','reunited','closed') NOT NULL DEFAULT 'open',
  is_verified      TINYINT(1)   NOT NULL DEFAULT 0,
  verified_at      DATETIME     NULL,
  verified_by      INT UNSIGNED NULL,
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_found_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_found_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_found_verifier FOREIGN KEY (verified_by) REFERENCES users(id)      ON DELETE SET NULL,
  INDEX idx_found_status (status),
  INDEX idx_found_verified (is_verified),
  INDEX idx_found_date (date_found),
  INDEX idx_found_created (created_at),
  INDEX idx_found_status_created (status, created_at),
  FULLTEXT KEY ft_found (title, description)
) ENGINE=InnoDB;

CREATE TABLE report_matches (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lost_report_id   INT UNSIGNED NOT NULL,
  found_report_id  INT UNSIGNED NOT NULL,
  similarity_score DECIMAL(5,2) NOT NULL COMMENT 'Persentase 0-100',
  status           ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
  confirmed_by     INT UNSIGNED NULL,
  confirmed_at     DATETIME     NULL,
  score_detail     TEXT         NULL COMMENT 'JSON rincian poin: title, category, description, location, date',
  notified_at      DATETIME     NULL COMMENT 'kapan pemilik dinotifikasi (sekali per pasangan)',
  created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_match_lost  FOREIGN KEY (lost_report_id)  REFERENCES lost_reports(id)  ON DELETE CASCADE,
  CONSTRAINT fk_match_found FOREIGN KEY (found_report_id) REFERENCES found_reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_match_admin FOREIGN KEY (confirmed_by)    REFERENCES users(id)         ON DELETE SET NULL,
  UNIQUE KEY uq_match_pair (lost_report_id, found_report_id),
  INDEX idx_match_score (similarity_score),
  INDEX idx_match_status (status)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  type        ENUM('match','status','report','system') NOT NULL DEFAULT 'system',
  title       VARCHAR(150) NOT NULL,
  message     VARCHAR(500) NOT NULL,
  link        VARCHAR(255) NULL,
  is_read     TINYINT(1)   NOT NULL DEFAULT 0,
  read_at     DATETIME     NULL,
  dedupe_key  VARCHAR(120) NULL COMMENT 'kunci anti-duplikat per pengguna',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_notif_dedupe (user_id, dedupe_key),
  INDEX idx_notif_user_read (user_id, is_read),
  INDEX idx_notif_user_created (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE admin_logs (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id      INT UNSIGNED NULL,
  action        VARCHAR(80)  NOT NULL,
  target_table  VARCHAR(50)  NULL,
  target_id     INT UNSIGNED NULL,
  details       TEXT         NULL,
  ip_address    VARCHAR(45)  NULL,
  user_agent    VARCHAR(255) NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_log_action (action),
  INDEX idx_log_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(150) NOT NULL,
  ip_address    VARCHAR(45)  NOT NULL,
  attempted_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempt_email (email, attempted_at),
  INDEX idx_attempt_ip (ip_address, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE user_activities (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  action       VARCHAR(40)  NOT NULL,
  description  VARCHAR(255) NULL,
  ip_address   VARCHAR(45)  NULL,
  user_agent   VARCHAR(255) NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_activity_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_activity_user (user_id, created_at),
  INDEX idx_activity_ip (ip_address, action, created_at)
) ENGINE=InnoDB;

INSERT INTO categories (name, slug, icon) VALUES
 ('Elektronik',        'elektronik',  '📱'),
 ('Dompet & Tas',      'dompet-tas',  '👜'),
 ('Dokumen & Kartu',   'dokumen',     '🪪'),
 ('Kunci',             'kunci',       '🔑'),
 ('Pakaian & Aksesori','pakaian',     '🧥'),
 ('Alat Tulis & Buku', 'buku',        '📚'),
 ('Kendaraan & Helm',  'kendaraan',   '🏍️'),
 ('Lainnya',           'lainnya',     '📦');
