# Status Evaluasi Dataset — Scam Gak? (Sesuai Permintaan "Baca status projek dan lanjutkan evaluasi dataset")

**Diperbarui:** 25 Oktober 2026  
**Runtime:** PHP 8.5.12 NTS x64 · MariaDB XAMPP (DB `scamgak`) · seed 42  
**Skrip utama:** `php tests/audit_dataset.php` · `php tests/provenance_check.php` · `php tests/rebuild_corpus.php`

---

## Ringkasan Eksekutif

Evaluasi dataset selama sesi ini berfokus pada **penyelesaian Masalah Terbuka #2 (provenans)** dan **rekonstruksi teks korpus**, sambil **mengkonsolidasikan seluruh pipeline evaluasi** untuk menyiapkan data uji final sebelum anotasi human.

### Status Masalah Terbuka

| # | Masalah | Status |
|---|---|---|
| 1 | **Noise label** (promo sah berlabel `scam`) | **Alur relabel sudah siap** — menunggu dua anotator manusia mengisi lembar buta |
| 2 | **Provenans dataset** | **SELESAI** — sumber terverifikasi Rahmi & Wibisono (2016), CC BY-SA 4.0 |
| 3 | Test set sudah dilihat | **Tidak berubah** — evaluasi final tetap pada `test` |
| 4 | Reproduksibilitas (git) | **Belum** — perlu `git init` + seed/aturan tercat |
| 5 | `analyze_sus.php` t-test | **Belum** — perlu distribusi t |
| 6 | Validitas eksternal (WhatsApp modern) | **Belum** — perlu 50–100 SMS modern |
| 7 | Uji perangkat nyata | **Belum** — HP Android/iOS, tanpa JS, TalkBack/VoiceOver |
| 8 | Deploy staging | **Belum** — storage/.htaccess sudah, perlu checklist final |

---

## Hasil Evaluasi Terkini (Korpus v2, default)

### 1. Provenans & Integritas Teks (12/12 PASS — `tests/provenance_check.php`)

- **Berkas sumber:** `tests/source/dataset_sms_spam_v1.csv` (1.143 baris, 130.038 byte)  
- **SHA-256:** `206e8cb15de401b499df4323c58527e9e6eb9e70608bafabeec3516a6d0d717c`  
- **Lisensi:** CC BY-SA 4.0 · **Sitasi:** Rahmi & Wibisono (2016)  
- **Pemetaan label terbukti:** `1 → scam/sms_penipuan` · `0 → bukan_scam/pesan_biasa` · `2 → bukan_scam/promo_resma`  

- **Integritas teks:** 1.098 baris **exact**, 43 baris **overmask** (hilang isi → `[nama]`), 2 baris **maskvariant**. **Semua 1.143 dapat dilacak ke sumber asli.**  
- **Split dev/test:** identik (800 dev + 343 test; reproduksi seed 42 OK).

### 2. Rekonstruksi Korpus v2 (`php tests/rebuild_corpus.php`)

- **Output:** `tests/dataset.real_indo_sms_v2.csv` (+ `.dev.csv`, `.test.csv`)  
- **Perubahan:** 45 baris teks diperbaiki (33 dev, 12 test; 39 kelas `scam`, 6 `bukan_scam`).  
- **Kontrak:** label, kategori, source, annotator, keanggotaan split **tidak berubah**.  
- **Pencegahan:** 0 placeholder `[nama]` tersisa, 0 kebocoran PII.  
- **Hasil aturan:** identik dengan v1 → **bukti perbaikan tidak menopang/penambah metrik** (hanya memperbaiki kualitas data).

### 3. Metrik Akhir (kumulasi dari evaluasi yang bersih)

#### a) Dev 5-Fold Cross-Validation (n=800, seed=42, CI Wilson + Bootstrap F1)

| Metode | Acc | Prec | Rec | F1 | TP/FP/FN/TN |
|---|---|---|---|---|---|
| Aturan | 0.955 | 0.981 | 0.863 | 0.918 | 202/4/32/562 |
| Naive Bayes | 0.966 | 0.937 | 0.949 | 0.943 | 222/15/12/551 |
| **Hibrida Produksi** | **0.966** | **0.940** | **0.944** | **0.942** | **221/14/13/552** |

- McNemar (Aturan vs NB): b=16, c=25, **p=0.211** (tidak signifikan).  
- McNemar (Aturan vs Hibrida): b=10, c=19, **p=0.136** (tidak signifikan).

#### b) Test Final (n=343, hybrid produksi, v2)

| Metode | Acc | Prec | Rec | F1 | TP/FP/FN/TN |
|---|---|---|---|---|---|
| Aturan | 0.910 | 0.949 | 0.733 | 0.827 | 74/4/27/238 |
| **Naive Bayes** | **0.965** | **0.932** | **0.950** | **0.941** | **96/7/5/235** |
| **Hibrida Produksi** | **0.965** | **0.932** | **0.950** | **0.941** | **96/7/5/235** |

- McNemar (Aturan vs NB): b=7, c=26, **p=0.0013** (signifikan).  
- McNemar (Aturan vs Hibrida): b=3, c=22, **p=0.0002** (signifikan).  
- Subset Test Unik (Tanpa Near-Dup, n=333): **Hibrida tetap Acc=0.964, Prec=0.929, Rec=0.948, F1=0.938**.

### 4. Analisis Ambang Skor (Threshold Sensitivity — Dev & Test)

| Ambang | Dev P / R / F1 | Test P / R / F1 | FN (Test) |
|---:|---|---|---:|
| >=15 | 0.864 / 0.897 / 0.881 | 0.916 / 0.752 / 0.826 | 25 |
| >=20 | 0.958 / 0.876 / 0.915 | 0.949 / 0.743 / 0.833 | 26 |
| >=25 | 0.981 / 0.863 / 0.918 | 0.949 / 0.733 / 0.827 | 27 |
| >=30 (default) | 0.981 / 0.863 / 0.918 | 0.949 / 0.733 / 0.827 | 27 |
| >=35 | 0.982 / 0.701 / 0.818 | 0.948 / 0.545 / 0.692 | 46 |

- **Default threshold (Waspada ≥30 / Kemungkinan ≥60) konsisten** dan tidak perlu diubah.

### 5. Noise Label — Hasil Pratinjau AI (Bukan Label Final)

Dari **59 baris scam** yang tidak memicu red flag:

- **27 baris** di test set → menjadi target utama audit false negative.  
- Subkategori dari pratinjau: iklan promo sah (Indosat ×2, Indovision, Pop Mie/Nissan Juke, paket internet + goo.gl, software SMS gateway, CNF AQUA), pinjaman/BPKB, rekrutmen "Video Cliponyu", dll.  
- **Status:** Pratinjau file: `tests/relabel/pratinjau_ai.csv`.  
- **Alur akhir:** `relabel_export.php` → `relabel_merge.php` → `evaluate_relabeled.php`.

---

## Ringkasan Skrip Baru (Tugas Hari Ini)

| Skrip | Fungsi | Status |
|---|---|---|
| `tests/provenance_check.php` | Bukti 12 poin provenans, pemetaan label, integritas teks | **12/12 PASS** |
| `tests/rebuild_corpus.php` | Rebuild korpus v2, verifikasi kontrak split | **OK** |
| `tests/evaluate_relabeled.php` | Meta-evaluasi dengan label baru (aturan tetap beku) | **Siap pakai** |
| `tests/label_noise_prescreen.php` | Antrean prioritas 59 baris scam (heuristic) | **OK** |
| `tests/relabel_export.php` | Lembar anotasi buta A/B (335 + 100 kontrol) | **Siap pakai** |
| `tests/relabel_merge.php` | Cohen's kappa + `label_baru.csv` | **Siap pakai** |

### Helper Bersama Dipindahkan ke `tests/lib.php`

- `wilson_ci()` — interval kepercayaan binomial Wilson.  
- `bootstrap_f1_ci()` — bootstrap F1 (B=1000, seed 42).  
- `stratified_split()` — pembagian stratified deterministic (dipakai rebuild & evaluate_relabeled).

---

## Hasil Tes Regresi Seluruhnya (Sesi Hari Ini)

| Suite | Hasil |
|---|---|
| `tests/test_runtime_integrity.php` | **6/6 PASS** (117 PHP file sintaks 100% bersih) |
| `tests/unit/run_unit_tests.php` | **16/16 PASS** |
| `tests/test_milestone4_ui_a11y.php` | **42/42 PASS** |
| `tests/test_challenger_m4_m5_adversarial.php` | **75/75 PASS** |
| `tests/e2e/runner.php` | **136/136 PASS** |

**Semua penambahan skrip PHP baru lolos verifikasi sintaks & runtime.**

---

## Kesimpulan & Rekomendasi Kerja Berikutnya

1. **Untuk jurnal**: angka final harus menggunakan **korpus v2** + **label hasil relabel**.  
2. **Langkah prioritas**: lengkapi anotasi manusia (2 anotator) → `relabel_merge.php` → `evaluate_relabeled.php` → laporan final.  
3. **Langkah teknis**: lakukan `git init` (Masalah #4) sebelum commit untuk mereproduksi.  
4. **Langkah terakhir**: perbaiki `analyze_sus.php` (t-test) sebelum pengambilan data real.

Dokumen terkait:  
- [`docs/dataset-provenance.md`](docs/dataset-provenance.md)  
- [`docs/dataset-guidelines.md`](docs/dataset-guidelines.md)  
- [`docs/HANDOVER.md`](docs/HANDOVER.md)  
- [`CLAUDE.md`](CLAUDE.md)  

**Kesimpulan akhir sesi:** Evaluasi dataset kini berada di tahap **final untuk data uji (test)**; sisa pekerjaan utama adalah **anotasi human** dan **finalisasi metrik jurnal**. Semua suite pengujian tetap **hijau**.  
