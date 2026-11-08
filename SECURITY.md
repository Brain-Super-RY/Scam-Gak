# Security Policy

## Supported Versions

Kami berkomitmen untuk menjaga keamanan data pengguna dan integritas sistem.

| Version | Supported          |
| ------- | ------------------ |
| 1.0.x   | :white_check_mark: |

## Pelaporan Celah Keamanan (Vulnerability Disclosure)

Jika Anda menemukan potensi celah keamanan (vulnerability) pada aplikasi **Scam Gak?**:

1. **JANGAN** membuat laporan masalah (issue) secara publik di GitHub.
2. Silakan laporkan detail temuan keamanan, langkah reproduksi (PoC), dan dampak potensial melalui kanal pribadi.
3. Tim pengembang akan merespons dalam waktu 1x24 jam untuk memverifikasi dan merilis perbaikan darurat.

## Kebijakan Privasi & Sanitasi Data
- Aplikasi menerapkan **Strict Content-Security-Policy (CSP)** tanpa script inline dan tanpa CDN pihak ketiga.
- Data pribadi sensitif (PII) seperti nomor HP, NIK, dan nomor rekening selalu disamarkan (*masked*) sebelum dicatat ke riwayat pemeriksaan.
- Kata sandi akun pengguna dan admin disimpan menggunakan algoritma hashing aman `BCRYPT` dengan penyesuaian *cost factor*.
