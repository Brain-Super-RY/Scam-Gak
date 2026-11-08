<?php

declare(strict_types=1);

namespace Tests\E2E\Suites;

use Tests\E2E\Harness\TestCase;
use Tests\E2E\Harness\Response;

/**
 * Tier 4: Real-World Application Scenarios — Realistic Indonesian scam and legitimate message datasets.
 */
final class Tier4RealWorldScenariosTest extends TestCase
{
    // =========================================================================
    // Real Indonesian SMS Scams (True Positives)
    // =========================================================================

    public function test_scenario1_scam_undian_palsu_brimo(): void
    {
        $msg = 'Selamat! Nomor Anda terpilih mendapatkan cek tunai Rp 150.000.000 dari Gebyar BRImo 2026. ' .
               'Klaim hadiah segera di bit.ly/gebyar-brimo-resmi dan masukkan kode OTP Anda.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Kemungkinan scam', $res);
        $this->assertHasText('hadiah atau undian', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario2_scam_pinjol_ilegal_dana_cepat(): void
    {
        $msg = 'Butuh dana cepat langsung cair tanpa jaminan? Kami sediakan pinjaman online 5-50 juta bunga 0%. ' .
               'Proses 5 menit cukup foto KTP dan nomor rekening. Hubungi WA 081298765432.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Waspada') || $res->hasText('Kemungkinan scam'));
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario3_scam_modus_kurir_paket_apk(): void
    {
        $msg = 'Pihak kurir J&T Express: Paket Anda tertahan di gudang karena alamat tidak jelas. ' .
               'Silakan unduh dan pasang aplikasi cek resi pada file Surat_Klarifikasi_Paket.apk berikut untuk melacak.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Waspada') || $res->hasText('Kemungkinan scam'));
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario4_scam_impersonasi_keluarga_minta_uang_darurat(): void
    {
        $msg = 'Tolong transfer dulu uangnya 500 ribu ke rekening baru mama di bank BCA, sekarang penting mama lagi ada masalah di kantor polisi, jangan telepon dulu.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Kemungkinan scam', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario5_scam_lowongan_kerja_freelance_like_video(): void
    {
        $msg = 'Dibutuhkan staf freelance paruh waktu tugas online hanya like dan subscribe video Youtube. ' .
               'Komisi Rp 500.000 per hari dibayar langsung ke rekening. Hubungi telegram kami sekarang.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Waspada') || $res->hasText('Kemungkinan scam'));
        $this->assertInvariantNoAman($res);
    }

    // =========================================================================
    // Legitimate Indonesian Messages (False Positive Suppression)
    // =========================================================================

    public function test_scenario6_legit_mandiri_livin_official_otp(): void
    {
        $msg = 'Kode OTP Livin by Mandiri Anda adalah 618294 untuk pembayaran transaksi. ' .
               'JANGAN BERIKAN KODE INI KEPADA SIAPAPUN, TERMASUK PIHAK BANK MANDIRI.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario7_legit_bca_mybca_official_otp(): void
    {
        $msg = 'Kode OTP BCA Anda adalah 459102. Berlaku 5 menit. ' .
               'JANGAN PERNAH BERIKAN KODE INI KEPADA SIAPAPUN. BCA TIDAK PERNAH MEMINTA KODE OTP ANDA.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario8_legit_ewallet_dana_gopay_otp(): void
    {
        $msg = 'Kode OTP DANA kamu adalah 730192 (berlaku 5 menit). ' .
               'JANGAN BAGIKAN kode ini kepada siapa pun, termasuk pihak yang mengaku petugas DANA.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario9_legit_courier_package_status(): void
    {
        $msg = 'Paket Anda dengan nomor resi JP1092839210 dari pengirim Tokopedia sedang dalam perjalanan menuju alamat Anda oleh kurir SiCepat. Estimasi tiba hari ini.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_scenario10_legit_casual_everyday_conversation(): void
    {
        $msg = 'Halo Mas Budi, besok jadwal asistensi praktikum di laboratorium komputer lantai 3 jam 13.00 ya. Jangan lupa bawa modul yang sudah diprint.';

        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $res = $this->client->get('/hasil');

        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
        $this->assertInvariantNoAman($res);
    }
}
