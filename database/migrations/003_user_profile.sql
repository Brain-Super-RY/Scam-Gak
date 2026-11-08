-- Migrasi 003: Profil pengguna (nama lengkap, bio singkat)
ALTER TABLE users
  ADD COLUMN full_name VARCHAR(100) NULL AFTER username,
  ADD COLUMN bio VARCHAR(250) NULL AFTER full_name;
