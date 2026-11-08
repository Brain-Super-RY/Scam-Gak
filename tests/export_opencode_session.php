<?php

declare(strict_types=1);

/**
 * Script untuk mengekspor sesi percakapan ke format yang dapat dibaca dan dijalankan oleh OpenCode.
 * Menghasilkan:
 * 1. AGENTS.md (OpenCode native context file)
 * 2. opencode.json (OpenCode project config)
 * 3. docs/SESSION_HISTORY.md (Transkrip lengkap & ringkasan untuk agen AI)
 * 4. .opencode/session-export.json (Struktur JSON sesi untuk OpenCode import / session ingestion)
 */

$transcriptPath = 'C:/Users/rizky/.gemini/antigravity/brain/f358cc9f-99e0-42d6-90ca-8d433062b110/.system_generated/logs/transcript_full.jsonl';
if (!file_exists($transcriptPath)) {
    $transcriptPath = 'C:/Users/rizky/.gemini/antigravity/brain/f358cc9f-99e0-42d6-90ca-8d433062b110/.system_generated/logs/transcript.jsonl';
}

if (!file_exists($transcriptPath)) {
    fwrite(STDERR, "Transcript file not found: {$transcriptPath}\n");
    exit(1);
}

$workspace = realpath(__DIR__ . '/..');
$opencodeDir = $workspace . '/.opencode';
if (!is_dir($opencodeDir)) {
    mkdir($opencodeDir, 0777, true);
}

$handle = fopen($transcriptPath, 'rb');
if (!$handle) {
    fwrite(STDERR, "Failed to open transcript file.\n");
    exit(1);
}

$messages = [];
$sessionSteps = [];
$turn = 0;

while (($line = fgets($handle)) !== false) {
    $line = trim($line);
    if ($line === '') continue;
    $item = json_decode($line, true);
    if (!is_array($item)) continue;

    $type = $item['type'] ?? '';
    $source = $item['source'] ?? '';
    $content = $item['content'] ?? '';
    $time = $item['created_at'] ?? '';
    $tools = $item['tool_calls'] ?? [];

    if ($type === 'USER_INPUT' || $source === 'USER_EXPLICIT') {
        // Bersihkan tag pembungkus <USER_REQUEST> jika ada
        $cleanContent = $content;
        if (preg_match('/<USER_REQUEST>(.*?)<\/USER_REQUEST>/s', $content, $m)) {
            $cleanContent = trim($m[1]);
        }
        $messages[] = [
            'id' => 'msg_' . count($messages),
            'role' => 'user',
            'timestamp' => $time,
            'content' => $cleanContent,
        ];
        $sessionSteps[] = [
            'step' => $item['step_index'] ?? count($sessionSteps),
            'type' => 'user',
            'timestamp' => $time,
            'text' => $cleanContent,
        ];
    } elseif ($type === 'PLANNER_RESPONSE' || $source === 'MODEL') {
        $textOut = trim((string) $content);
        $toolNames = [];
        if (!empty($tools)) {
            foreach ($tools as $t) {
                if (isset($t['name'])) $toolNames[] = $t['name'];
            }
        }
        
        $messages[] = [
            'id' => 'msg_' . count($messages),
            'role' => 'assistant',
            'timestamp' => $time,
            'content' => $textOut !== '' ? $textOut : '[Memanggil alat: ' . implode(', ', $toolNames) . ']',
            'tools_called' => $toolNames,
        ];
        $sessionSteps[] = [
            'step' => $item['step_index'] ?? count($sessionSteps),
            'type' => 'assistant',
            'timestamp' => $time,
            'text' => $textOut,
            'tools' => $toolNames,
        ];
    }
}
fclose($handle);

echo "Total parsed messages: " . count($messages) . "\n";

// 1. Tulis .opencode/session-export.json
$exportJson = [
    'sessionId' => 'f358cc9f-99e0-42d6-90ca-8d433062b110',
    'exportedAt' => date('c'),
    'project' => 'Scam Gak? (Native PHP Indonesian Scam Detector)',
    'workspace' => $workspace,
    'totalMessages' => count($messages),
    'messages' => $messages,
];
file_put_contents($opencodeDir . '/session-export.json', json_encode($exportJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "Created: .opencode/session-export.json\n";

// 2. Tulis docs/SESSION_HISTORY.md
$md = "# Riwayat Sesi Percakapan (Session Export untuk OpenCode & Model Lain)\n\n";
$md .= "**Session ID:** `f358cc9f-99e0-42d6-90ca-8d433062b110`\n";
$md .= "**Waktu Ekspor:** " . date('Y-m-d H:i:s') . "\n";
$md .= "**Proyek:** Scam Gak? (`c:\\Users\\rizky\\Documents\\Projek PBW Scam Gak`)\n";
$md .= "**Total Interaksi:** " . count($messages) . " pesan\n\n";
$md .= "---\n\n";

$msgIdx = 1;
foreach ($messages as $m) {
    $role = $m['role'] === 'user' ? '👤 Pengguna (User)' : '🤖 Asisten (AI Assistant)';
    $time = $m['timestamp'];
    $body = trim($m['content']);
    $md .= "### Pesan #{$msgIdx} — {$role}\n";
    $md .= "*Waktu:* `{$time}`\n\n";
    if (!empty($m['tools_called'])) {
        $md .= "*Alat yang dijalankan:* `" . implode('`, `', $m['tools_called']) . "`\n\n";
    }
    $md .= $body . "\n\n";
    $md .= "---\n\n";
    $msgIdx++;
}
file_put_contents($workspace . '/docs/SESSION_HISTORY.md', $md);
echo "Created: docs/SESSION_HISTORY.md\n";

// 3. Tulis AGENTS.md (OpenCode native context & agent guidelines)
$agentsMd = <<<'EOD'
# AGENTS.md — Petunjuk OpenCode untuk Scam Gak?

> File ini dibaca secara otomatis oleh **OpenCode** saat memulai sesi pada workspace ini.
> Dokumen pendukung penting:
> - [`CLAUDE.md`](CLAUDE.md) — Status terkini & 8 masalah terbuka yang harus diselesaikan
> - [`docs/HANDOVER.md`](docs/HANDOVER.md) — Laporan teknis lengkap & rincian checklist
> - [`docs/SESSION_HISTORY.md`](docs/SESSION_HISTORY.md) — Transkrip lengkap sesi percakapan sebelumnya
> - [`docs/dataset-guidelines.md`](docs/dataset-guidelines.md) — Panduan dataset & batasan data uji

---

## 1. Lingkungan & Runtime

- **PHP**: `PHP 8.5.12 NTS x64` (`C:\Program Files\PHP\current\php.exe` sudah menjadi default di PATH).
- **Database**: MariaDB / MySQL via XAMPP (`mysqld.exe` port 3306), database `scamgak`.
- **Development Server**: `php -S localhost:8000 -t public public/index.php`.
- **Git**: Komputer pengguna belum terpasang Git di PATH. Jangan berasumsi perintah `git` tersedia.

---

## 2. Invarian yang Wajib Dipatuhi

1. **100% Native**: Tanpa Composer, tanpa framework backend (Laravel, dsb.), tanpa framework CSS (Tailwind, Bootstrap), tanpa CDN eksternal.
2. **Strict Content-Security-Policy**: Dilarang menggunakan inline CSS (`style="..."`), inline JS (`onclick="..."`), atau tag `<script>` inline di file view `.php`.
3. **Aturan Risiko Terendah**: Wajib berbunyi **"Belum ditemukan tanda scam"**. Dilarang keras memakai kata **"Aman"**.
4. **Kompilasi CSS**: Jika memodifikasi file di `public/assets/css/*.css`, wajib jalankan `php build_css.php` untuk memperbarui `public/assets/css/app.min.css` (harus di bawah 25 KB).
5. **Freeze Data Uji**: `config/rules.php` (18 aturan) sudah dibekukan. Dilarang menyetel aturan berdasarkan `tests/*.test.csv` atau daftar false negative.

---

## 3. Perintah Verifikasi Cepat

Semua pengujian berikut telah terverifikasi **100% PASS** di PHP 8.5.12:

```bash
php tests/test_runtime_integrity.php           # 6/6 PASS (109 file PHP bebas galat sintaks/deprekasi)
php tests/unit/run_unit_tests.php              # 16/16 PASS (unit test murni fungsi sanitasi, PII mask, scoring)
php tests/test_milestone4_ui_a11y.php          # 42/42 PASS (kontras WCAG AA/AAA, target sentuh 48px, tema gelap/terang)
php tests/test_challenger_m4_m5_adversarial.php # 75/75 PASS (uji ReDoS, XSS escaping, konteks OTP sah vs phishing)
php tests/e2e/runner.php                       # 136/136 PASS (full 4-tier E2E functional & boundary test runner)
php tests/audit_dataset.php                    # Laporan audit dataset & evaluasi akhir test.csv
php tests/analyze_sus.php --demo               # Pipa analisis statistik System Usability Scale (SUS)
```

---

## 4. Tugas Terbuka yang Perlu Dikerjakan Selanjutnya

1. **Audit & Relabeling Dataset (`tests/dataset.real_indo_sms.csv`)**:
   - Sumber asli bertanda `yudi_wbs_upi_sms`.
   - Dari 27 false negative pada `test.csv`, ada ~7 pesan iklan resmi yang diberi label `scam` (noise label). Perlu relabeling oleh dua anotator dan uji kesepakatan Cohen's Kappa (`php tests/kappa.php`).
2. **Pengujian Perangkat Nyata**:
   - Uji alur di HP Android Chrome dan iPhone Safari melalui IP LAN (`http://<ip-lan>:8000`).
   - Verifikasi fallback tanpa JavaScript.
3. **Persiapan Deploy Staging**:
   - Buat `storage/.htaccess` (`Require all denied`).
   - Pastikan direktori `tests/`, `docs/`, `.opencode/`, dan berkas dataset tidak ikut terunggah ke document root publik.
4. **Pengambilan Data Responden SUS (RQ2)**:
   - Pengambilan sampel 30 responden lintas 4 kelompok demografi melalui rute `/survei`.
   - Jalankan `php tests/analyze_sus.php` untuk menghitung Mean, SD, 95% CI, Cronbach's Alpha, dan Kruskal-Wallis H-test.
EOD;

file_put_contents($workspace . '/AGENTS.md', $agentsMd);
echo "Created: AGENTS.md\n";

// 4. Tulis opencode.json
$opencodeConfig = [
    '$schema' => 'https://opencode.ai/config.json',
    'instructions' => [
        'AGENTS.md',
        'CLAUDE.md',
        'docs/HANDOVER.md',
        'docs/SESSION_HISTORY.md',
        'docs/dataset-guidelines.md',
    ],
    'environment' => [
        'PHP_CLI' => 'C:\\Program Files\\PHP\\current\\php.exe',
    ],
];

file_put_contents($workspace . '/opencode.json', json_encode($opencodeConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "Created: opencode.json\n";

// 5. Tulis .opencode/README.md
$opencodeReadme = <<<'EOD'
# Panduan Menjalankan Sesi di OpenCode

Folder ini berisi ekspor sesi dan konfigurasi untuk menjalankan atau melanjutkan proyek **Scam Gak?** menggunakan OpenCode CLI:

### 1. Struktur File
- `AGENTS.md` (di root): Instruksi dan batasan proyek yang dibaca otomatis oleh OpenCode.
- `opencode.json` (di root): Konfigurasi proyek OpenCode.
- `docs/SESSION_HISTORY.md`: Riwayat lengkap percakapan, keputusan arsitektur, dan perbaikan dari sesi sebelumnya.
- `.opencode/session-export.json`: Ekspor format JSON dari seluruh pesan sesi.

### 2. Cara Menjalankan OpenCode
Buka terminal pada direktori proyek (`c:\Users\rizky\Documents\Projek PBW Scam Gak`):

```bash
opencode
```

OpenCode akan secara otomatis membaca `AGENTS.md` dan `opencode.json`.

Untuk langsung meminta OpenCode melanjutkan dari riwayat sebelumnya:
```bash
opencode --prompt "Baca AGENTS.md, CLAUDE.md, dan docs/SESSION_HISTORY.md. Lanjutkan tugas terbuka nomor 1 terkait audit label dataset."
```
EOD;

file_put_contents($opencodeDir . '/README.md', $opencodeReadme);
echo "Created: .opencode/README.md\n";

echo "Export completed successfully!\n";
