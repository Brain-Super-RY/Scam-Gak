-- Scam Gak? : skema database (MySQL/MariaDB/TiDB).
-- Skema TIDAK membuat database. Buat dulu (nama sesuai DB_NAME di .env), lalu impor ke database itu:
--   mysql -u root -p -e "CREATE DATABASE scamgak CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--   mysql -u root -p scamgak < database/schema.sql
-- Pada layanan online, pakai database yang disediakan/dibuat di konsol penyedia.
-- Collation tiap tabel ditulis eksplisit agar perilaku sama di semua platform
-- (mis. nama pengguna tidak membedakan huruf besar/kecil).

CREATE TABLE IF NOT EXISTS red_flags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  category VARCHAR(50) NOT NULL,
  label VARCHAR(120) NOT NULL,
  reason TEXT NOT NULL,
  pattern TEXT NOT NULL,
  weight TINYINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akun pelanggan (panel customer). Nama pengguna, nama lengkap, bio, email, kata sandi.
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(100) NULL,
  bio VARCHAR(250) NULL,
  email VARCHAR(191) NULL UNIQUE,
  email_verified_at TIMESTAMP NULL DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Token verifikasi email pengguna (pencegahan spam bot)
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

-- input_masked terisi HANYA bila pengguna memberi persetujuan, dan sudah disamarkan.
CREATE TABLE IF NOT EXISTS checks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  input_type ENUM('message','url','number') NOT NULL DEFAULT 'message',
  input_masked TEXT NULL,
  score TINYINT UNSIGNED NOT NULL,
  level ENUM('low','medium','high') NOT NULL,
  session_hash CHAR(64) NOT NULL,
  user_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_checks_created (created_at),
  INDEX idx_checks_user (user_id, id),
  INDEX idx_checks_level (level, id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS check_flags (
  check_id INT UNSIGNED NOT NULL,
  red_flag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (check_id, red_flag_id),
  FOREIGN KEY (check_id) REFERENCES checks(id) ON DELETE CASCADE,
  FOREIGN KEY (red_flag_id) REFERENCES red_flags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feedback (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  check_id INT UNSIGNED NOT NULL,
  helpful TINYINT(1) NOT NULL,
  note VARCHAR(300) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (check_id) REFERENCES checks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dataset penelitian (teks wajib sudah disamarkan)
CREATE TABLE IF NOT EXISTS dataset_samples (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  text_masked TEXT NOT NULL,
  label ENUM('scam','bukan_scam') NOT NULL,
  category VARCHAR(50) NULL,
  source VARCHAR(120) NULL,
  annotator VARCHAR(60) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_dataset_label (label, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kuesioner SUS (10 butir, skala 1-5)
CREATE TABLE IF NOT EXISTS sus_responses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_group ENUM('mahasiswa','ibu_rumah_tangga','pekerja_umkm','lansia_awam','lainnya') NOT NULL,
  age_range VARCHAR(20) NULL,
  q1 TINYINT UNSIGNED NOT NULL, q2 TINYINT UNSIGNED NOT NULL, q3 TINYINT UNSIGNED NOT NULL,
  q4 TINYINT UNSIGNED NOT NULL, q5 TINYINT UNSIGNED NOT NULL, q6 TINYINT UNSIGNED NOT NULL,
  q7 TINYINT UNSIGNED NOT NULL, q8 TINYINT UNSIGNED NOT NULL, q9 TINYINT UNSIGNED NOT NULL,
  q10 TINYINT UNSIGNED NOT NULL,
  sus_score DECIMAL(5,2) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sus_group (user_group, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin (multi-admin: superadmin & admin biasa).
CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(191) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('superadmin', 'admin') NOT NULL DEFAULT 'admin',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pembatasan percobaan masuk/daftar (hash IP dan hash identitas, bukan data mentah)
CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  scope VARCHAR(20) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  id_hash CHAR(64) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts_ip (scope, ip_hash, created_at),
  INDEX idx_attempts_id (scope, id_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
