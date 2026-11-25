<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Helpers\Auth;
use App\Helpers\EntityExtractor;
use App\Helpers\LinkScanner;
use App\Helpers\NaiveBayes;
use App\Helpers\OcrReader;
use App\Helpers\Scoring;
use App\Models\Check;
use App\Models\LoginThrottle;
use App\Models\RedFlag;

final class CheckController
{
    /** POST /periksa: hitung skor lalu redirect ke /hasil (Post/Redirect/Get). */
    public function store(): void
    {
        $cfg = config('app');
        $rawMessage = $_POST['message'] ?? '';
        $text = clean_text(is_string($rawMessage) ? $rawMessage : '', $cfg['max_input']);

        if (!csrf_valid($_POST['_csrf'] ?? null)) {
            if ($text !== '') {
                $_SESSION['old_message'] = $text;
            }
            flash_set('error', 'Sesi sudah kedaluwarsa. Pesan Anda tetap tersimpan, silakan tekan Periksa Sekarang lagi.');
            View::redirect('/');
        }

        if (LoginThrottle::checkRateLimit('check', 30)) {
            if ($text !== '') {
                $_SESSION['old_message'] = $text;
            }
            flash_set('error', 'Terlalu banyak pemeriksaan dalam satu menit. Pesan Anda tetap tersimpan, silakan tunggu sebentar.');
            View::redirect('/');
        }

        if ($text === '' && !empty($_FILES['screenshot']['tmp_name']) && (int) ($_FILES['screenshot']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmpName = (string) $_FILES['screenshot']['tmp_name'];
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpName);
            $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/bmp'];
            if (!in_array($mime, $allowedMimes, true)) {
                flash_set('error', 'Format gambar tidak didukung. Harap unggah gambar PNG, JPG, atau WebP.');
                View::redirect('/');
            }

            $extracted = OcrReader::extractText($tmpName);
            $extractedText = clean_text($extracted, $cfg['max_input']);
            if ($extractedText === '') {
                flash_set('error', OcrReader::lastError() ?? 'Teks pada gambar tidak terbaca otomatis. Pastikan tangkapan layar cukup jelas atau tempel teks pesan secara manual.');
                View::redirect('/');
            }
            $text = $extractedText;
        }

        if ($text === '') {
            flash_set('error', 'Silakan tempel pesan atau unggah foto/screenshot yang ingin diperiksa.');
            View::redirect('/');
        }

        unset($_SESSION['old_message']);

        $scoring = new Scoring(RedFlag::active(), $cfg['threshold_warn'], $cfg['threshold_danger']);
        $result = $scoring->analyze($text);
        $entities = EntityExtractor::extract($text);

        // Uji dan pindai seluruh tautan mencurigakan via LinkScanner (Unshortener + Typosquatting + Threat Intel)
        $linkScans = [];
        if (!empty($entities['urls'])) {
            $linkScans = LinkScanner::scanAll($entities['urls']);
            // Jika ada tautan berbahaya yang terdeteksi oleh LinkScanner, eskalasi skor risiko secara proporsional
            $maxLinkThreat = 0;
            $topThreatLink = null;
            foreach ($linkScans as $ls) {
                if ($ls['threat_score'] > $maxLinkThreat) {
                    $maxLinkThreat = $ls['threat_score'];
                    $topThreatLink = $ls;
                }
            }
            if ($maxLinkThreat >= 80) {
                if ($result['score'] < $cfg['threshold_danger']) {
                    $result['score'] = max((int) $result['score'], (int) $cfg['threshold_danger']);
                    $result['level'] = $scoring->levelFor($result['score']);
                }
                // Jika belum ada tanda bahaya dari aturan teks, sertakan kartu tanda bahaya dari tautan
                $hasLinkFlag = false;
                foreach ($result['flags'] as $f) {
                    if (str_starts_with($f['code'] ?? '', 'link_threat_')) {
                        $hasLinkFlag = true;
                        break;
                    }
                }
                if (!$hasLinkFlag && $topThreatLink !== null) {
                    $result['flags'][] = [
                        'id'       => null,
                        'code'     => 'link_threat_danger',
                        'category' => 'tautan',
                        'label'    => $topThreatLink['threat_verdict'],
                        'reason'   => $topThreatLink['details'],
                        'weight'   => $topThreatLink['threat_score'],
                        'snippet'  => $topThreatLink['original_url'],
                    ];
                }
            } elseif ($maxLinkThreat >= 40 && $result['score'] < $cfg['threshold_warn']) {
                $result['score'] = max((int) $result['score'], (int) $cfg['threshold_warn']);
                $result['level'] = $scoring->levelFor($result['score']);
            }
        }
        $entities['link_scans'] = $linkScans;
        $result['entities'] = $entities;

        // Sinyal pendamping statistik (Naive Bayes dari korpus SMS Indonesia nyata)
        $nb = NaiveBayes::cached();
        $nbProb = null;
        if ($nb !== null) {
            $nbPred = $nb->predict($text);
            $nbProb = round($nbPred['prob_scam'] * 100, 1);
            if ($result['level'] === 'low' && empty($result['safe_note']) && $nbPred['label'] === 'scam' && $nbPred['prob_scam'] >= 0.85) {
                $result['score'] = max((int) $result['score'], (int) $cfg['threshold_warn']);
                $result['level'] = $scoring->levelFor($result['score']);
                $result['flags'][] = [
                    'id'       => null,
                    'code'     => 'nb_linguistic',
                    'category' => 'bahasa',
                    'label'    => 'Pola kalimat mirip pesan penipuan',
                    'reason'   => 'Susunan kata pada pesan ini memiliki kemiripan tinggi (' . number_format($nbProb, 0) . '%) dengan kumpulan pesan penipuan nyata di Indonesia.',
                    'weight'   => (int) $cfg['threshold_warn'],
                    'snippet'  => '',
                ];
            }
        }
        $result['nb_prob'] = $nbProb;

        // Teks pesan disimpan HANYA bila pengguna setuju (dan sudah disamarkan).
        // Bila pengguna sedang masuk, metadata (skor, level, tanda) masuk ke riwayat pribadinya.
        $consent = isset($_POST['consent']);
        $checkId = Check::save(
            $this->detectInputType($text),
            $consent ? mask_text($text) : null,
            $result['score'],
            $result['level'],
            $result['flags'],
            $cfg['db_enabled'] ? Auth::userId() : null,
        );

        $_SESSION['result'] = $result + [
            'check_id'        => $checkId,
            'feedback_done'   => false,
            'message_preview' => $consent ? mask_text($text) : null,
        ];
        View::redirect('/hasil');
    }

    /** GET /hasil */
    public function show(): void
    {
        $result = $_SESSION['result'] ?? null;
        if (!is_array($result)) {
            flash_set('info', 'Belum ada hasil pemeriksaan di sesi ini. Tempel pesan atau unggah tangkapan layar untuk memulai analisis.');
            View::redirect('/');
        }

        View::render('result', [
            'title'     => 'Hasil pemeriksaan',
            'result'    => $result,
            'level'     => config('app')['levels'][$result['level']],
            'dbEnabled' => config('app')['db_enabled'],
            'loggedIn'  => Auth::userId() !== null,
        ]);
    }

    /** POST /umpan-balik */
    public function feedback(): void
    {
        $result = $_SESSION['result'] ?? null;
        if (!csrf_valid($_POST['_csrf'] ?? null) || !is_array($result) || empty($result['check_id']) || !empty($result['feedback_done'])) {
            View::redirect('/');
        }

        $helpful = ($_POST['helpful'] ?? '') === '1';
        $rawNote = $_POST['komentar'] ?? $_POST['note'] ?? null;
        $note = is_string($rawNote) && trim($rawNote) !== '' ? clean_text($rawNote, 500) : null;
        if (Check::saveFeedback((int) $result['check_id'], $helpful, $note)) {
            $_SESSION['result']['feedback_done'] = true;
        }
        View::redirect('/hasil');
    }

    /** POST /api/ocr: Ekstrak teks dari berkas gambar screenshot */
    public function ocr(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (LoginThrottle::checkRateLimit('ocr', 30)) {
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'error'   => 'Terlalu banyak permintaan ekstrak gambar. Silakan tunggu sebentar.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (empty($_FILES['image']) || !isset($_FILES['image']['tmp_name'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => 'Tidak ada berkas gambar yang diunggah.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => 'Gagal mengunggah berkas gambar (kode: ' . $file['error'] . ').'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Validasi ukuran: maksimal 25 MB
        if ($file['size'] > 25 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => 'Ukuran gambar melebihi batas maksimal 25 MB.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Validasi tipe MIME: hanya format gambar web standar
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/bmp'];
        if (!in_array($mime, $allowedMimes, true)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error'   => 'Format berkas tidak didukung. Harap unggah gambar PNG, JPG, atau WebP.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $extracted = OcrReader::extractText($file['tmp_name']);
            if (trim($extracted) === '') {
                echo json_encode([
                    'success' => false,
                    'text'    => '',
                    'message' => OcrReader::lastError() ?? 'Tidak ditemukan teks yang terbaca pada gambar tersebut. Pastikan teks terlihat jelas dan tidak buram.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'success' => true,
                'text'    => $extracted,
                'length'  => mb_strlen($extracted)
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error'   => 'Terjadi kendala saat memproses OCR: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    private function detectInputType(string $text): string
    {
        if (preg_match('~^https?://\S+$~i', $text) === 1) {
            return 'url';
        }
        if (preg_match('~^[\d\s+\-]{8,}$~', $text) === 1) {
            return 'number';
        }
        return 'message';
    }
}
