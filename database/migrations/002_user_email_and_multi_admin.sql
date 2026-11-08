-- Migrasi 002: Email validation, verifikasi email, dan multi-admin hierarchy
-- Mendukung pencegahan bot masif dan manajemen multi-admin (superadmin & admin biasa).

ALTER TABLE users
  ADD COLUMN email VARCHAR(191) NULL UNIQUE AFTER username,
  ADD COLUMN email_verified_at TIMESTAMP NULL AFTER email;

CREATE TABLE IF NOT EXISTS email_verifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  email VARCHAR(191) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_verif_user (user_id),
  INDEX idx_verif_token (token_hash),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE admins
  ADD COLUMN email VARCHAR(191) NULL UNIQUE AFTER username,
  ADD COLUMN role ENUM('superadmin', 'admin') NOT NULL DEFAULT 'admin' AFTER password_hash,
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
  ADD COLUMN last_login_at TIMESTAMP NULL DEFAULT NULL AFTER created_at;

UPDATE admins SET role = 'superadmin' WHERE username = 'admin';
