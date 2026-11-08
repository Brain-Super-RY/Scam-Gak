-- Migrasi untuk database yang SUDAH diimpor dengan schema.sql versi awal (sebelum panel customer/admin).
-- Jalankan SEKALI pada database aplikasi: mysql -u root -p scamgak < database/migrations/001_users_and_throttle.sql
-- Instalasi baru tidak perlu menjalankan file ini (schema.sql sudah memuatnya).
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(20) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  id_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts_ip (scope, ip_hash, created_at),
  INDEX idx_attempts_id (scope, id_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE checks
  ADD COLUMN user_id INT UNSIGNED NULL AFTER session_hash,
  ADD INDEX idx_checks_user (user_id),
  ADD CONSTRAINT fk_checks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
