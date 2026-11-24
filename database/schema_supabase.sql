-- Scam Gak? : Skema Database PostgreSQL / Supabase
-- Proyek: Scam Gak? (Deteksi Pesan Penipuan Siber Indonesia)

-- 1. Aturan Red Flag
CREATE TABLE IF NOT EXISTS red_flags (
  id SERIAL PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  category VARCHAR(50) NOT NULL,
  label VARCHAR(120) NOT NULL,
  reason TEXT NOT NULL,
  pattern TEXT NOT NULL,
  weight SMALLINT NOT NULL,
  is_active SMALLINT NOT NULL DEFAULT 1,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Akun Pelanggan (Panel Customer)
CREATE TABLE IF NOT EXISTS users (
  id SERIAL PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(100) NULL,
  bio VARCHAR(250) NULL,
  email VARCHAR(191) NULL UNIQUE,
  email_verified_at TIMESTAMPTZ NULL DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  is_active SMALLINT NOT NULL DEFAULT 1,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMPTZ NULL DEFAULT NULL
);

-- 3. Token Verifikasi Email Pengguna
CREATE TABLE IF NOT EXISTS email_verifications (
  id SERIAL PRIMARY KEY,
  user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  email VARCHAR(191) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at TIMESTAMPTZ NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_verif_user ON email_verifications(user_id);
CREATE INDEX IF NOT EXISTS idx_verif_token ON email_verifications(token_hash);

-- 4. Riwayat Pemeriksaan Pesan
CREATE TABLE IF NOT EXISTS checks (
  id SERIAL PRIMARY KEY,
  input_type VARCHAR(20) NOT NULL DEFAULT 'message' CHECK (input_type IN ('message','url','number')),
  input_masked TEXT NULL,
  score SMALLINT NOT NULL,
  level VARCHAR(10) NOT NULL CHECK (level IN ('low','medium','high')),
  session_hash CHAR(64) NOT NULL,
  user_id INT NULL REFERENCES users(id) ON DELETE CASCADE,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_checks_created ON checks(created_at);
CREATE INDEX IF NOT EXISTS idx_checks_user ON checks(user_id, id);
CREATE INDEX IF NOT EXISTS idx_checks_level ON checks(level, id);

-- 5. Pemetaan Tanda Bahaya pada Pemeriksaan
CREATE TABLE IF NOT EXISTS check_flags (
  check_id INT NOT NULL REFERENCES checks(id) ON DELETE CASCADE,
  red_flag_id INT NOT NULL REFERENCES red_flags(id) ON DELETE CASCADE,
  PRIMARY KEY (check_id, red_flag_id)
);

-- 6. Umpan Balik Pengguna
CREATE TABLE IF NOT EXISTS feedback (
  id SERIAL PRIMARY KEY,
  check_id INT NOT NULL REFERENCES checks(id) ON DELETE CASCADE,
  helpful SMALLINT NOT NULL,
  note VARCHAR(300) NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 7. Korpus / Dataset Penelitian
CREATE TABLE IF NOT EXISTS dataset_samples (
  id SERIAL PRIMARY KEY,
  text_masked TEXT NOT NULL,
  label VARCHAR(20) NOT NULL CHECK (label IN ('scam','bukan_scam')),
  category VARCHAR(50) NULL,
  source VARCHAR(120) NULL,
  annotator VARCHAR(60) NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_dataset_label ON dataset_samples(label, id);

-- 8. Kuesioner Evaluasi SUS (System Usability Scale)
CREATE TABLE IF NOT EXISTS sus_responses (
  id SERIAL PRIMARY KEY,
  user_group VARCHAR(30) NOT NULL CHECK (user_group IN ('mahasiswa','ibu_rumah_tangga','pekerja_umkm','lansia_awam','lainnya')),
  age_range VARCHAR(20) NULL,
  q1 SMALLINT NOT NULL, q2 SMALLINT NOT NULL, q3 SMALLINT NOT NULL,
  q4 SMALLINT NOT NULL, q5 SMALLINT NOT NULL, q6 SMALLINT NOT NULL,
  q7 SMALLINT NOT NULL, q8 SMALLINT NOT NULL, q9 SMALLINT NOT NULL,
  q10 SMALLINT NOT NULL,
  sus_score NUMERIC(5,2) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_sus_group ON sus_responses(user_group, id);

-- 9. Akun Admin (Superadmin & Admin)
CREATE TABLE IF NOT EXISTS admins (
  id SERIAL PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(191) NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'admin' CHECK (role IN ('superadmin', 'admin')),
  is_active SMALLINT NOT NULL DEFAULT 1,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at TIMESTAMPTZ NULL DEFAULT NULL
);

-- 10. Pembatasan Percobaan Masuk / Rate Limiting Brute Force
CREATE TABLE IF NOT EXISTS login_attempts (
  id SERIAL PRIMARY KEY,
  scope VARCHAR(20) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  id_hash CHAR(64) NOT NULL,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_attempts_ip ON login_attempts(scope, ip_hash, created_at);
CREATE INDEX IF NOT EXISTS idx_attempts_id ON login_attempts(scope, id_hash, created_at);

-- Row Level Security (RLS)
ALTER TABLE red_flags ENABLE ROW LEVEL SECURITY;
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE email_verifications ENABLE ROW LEVEL SECURITY;
ALTER TABLE checks ENABLE ROW LEVEL SECURITY;
ALTER TABLE check_flags ENABLE ROW LEVEL SECURITY;
ALTER TABLE feedback ENABLE ROW LEVEL SECURITY;
ALTER TABLE dataset_samples ENABLE ROW LEVEL SECURITY;
ALTER TABLE sus_responses ENABLE ROW LEVEL SECURITY;
ALTER TABLE admins ENABLE ROW LEVEL SECURITY;
ALTER TABLE login_attempts ENABLE ROW LEVEL SECURITY;


-- 11. Penyimpanan Sesi PHP Persisten (untuk lingkungan serverless seperti Vercel)
CREATE TABLE IF NOT EXISTS php_sessions (
  id VARCHAR(128) PRIMARY KEY,
  payload TEXT NOT NULL DEFAULT '',
  expires_at BIGINT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_php_sessions_expires_at ON php_sessions(expires_at);
ALTER TABLE php_sessions ENABLE ROW LEVEL SECURITY;
