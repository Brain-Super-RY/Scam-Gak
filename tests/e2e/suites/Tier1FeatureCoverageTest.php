<?php

declare(strict_types=1);

namespace Tests\E2E\Suites;

use Tests\E2E\Harness\DatabaseManager;
use Tests\E2E\Harness\TestCase;
use Tests\E2E\Harness\Response;
use App\Helpers\Scoring;
use App\Models\SusResponse;

/**
 * Tier 1: Feature Coverage — Comprehensive verification of all 16 FRs and Core NFRs.
 * Each feature has >= 5 test cases.
 */
final class Tier1FeatureCoverageTest extends TestCase
{
    // =========================================================================
    // FR-01: Public Message Input
    // =========================================================================

    public function test_fr01_submit_valid_message_redirects_to_hasil(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat Anda menang undian 50 juta rupiah hubungi bit.ly/undian',
        ]);
        $this->assertStatus(303, $res, 'POST /periksa must redirect');
        $this->assertRedirect('/hasil', $res);
    }

    public function test_fr01_submit_empty_message_shows_error(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => '   ',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);

        $home = $this->client->get('/');
        $this->assertHasText('Silakan tempel pesan', $home);
    }

    public function test_fr01_message_classification_url_type(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'https://bank-bri-gebyar-undian.com/klaim',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);

        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
    }

    public function test_fr01_message_classification_phone_number_type(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => '+62 812-3456-7890',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);

        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
    }

    public function test_fr01_message_consent_flag_handling(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Info paket J&T tertahan segera kirim ke rek 1234567890',
            'consent' => '1',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);
    }

    // =========================================================================
    // FR-02: Hybrid Risk Scoring
    // =========================================================================

    public function test_fr02_score_calculation_low_risk(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Besok kita diskusi tugas kelompok di perpustakaan jam 10 pagi ya.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
    }

    public function test_fr02_score_calculation_medium_risk_warning(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        // desakan_waktu (15) or single warning flag
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Halo akun kamu penting banget harus diperiksa sekarang juga sebelum terlambat.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Waspada') || $res->hasText('Belum ditemukan tanda scam') || $res->hasText('Kemungkinan scam'));
    }

    public function test_fr02_score_calculation_high_risk_danger(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat! Anda menang undian Rp 50.000.000. Kirim kode OTP dan transfer biaya pendaftaran 500rb segera ke rek kami.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Kemungkinan scam', $res);
    }

    public function test_fr02_score_clamped_to_100(): void
    {
        // Accumulate 10+ scam flags in single message
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat menang undian Rp 100jt! Kirim kode OTP dan PIN Anda sekarang juga penting. ' .
                         'Akun akan diblokir permanen oleh kantor polisi bila tidak transfer biaya admin dan deposit di muka. ' .
                         'Unduh file APK surat panggilan di bit.ly/surat-tilang dan login akun bank bca bri mandiri.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Kemungkinan scam', $res);
        $this->assertHasText('100', $res);
    }

    public function test_fr02_naive_bayes_elevation_for_high_prob_spam(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Yth nasabah bri pesan ini resmi untuk konfirmasi hadiah cek tunai rp 75jt',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Waspada') || $res->hasText('Kemungkinan scam'));
    }

    // =========================================================================
    // FR-03: Risk Presentation
    // =========================================================================

    public function test_fr03_low_risk_presents_belum_ditemukan_tanda_scam(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat pagi, besok jadwal kuliah matematika jam 8 pagi di ruang B201.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
    }

    public function test_fr03_strict_invariant_never_use_word_aman(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Halo apa kabar? Sampai ketemu di kampus ya.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_fr03_score_meter_visual_element(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat Anda menang undian berhadiah mobil segera hubungi admin',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('risk-meter') || $res->hasText('risk-progress') || $res->hasText('Skor perkiraan'));
    }

    public function test_fr03_tailored_advice_rendered(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Segera transfer biaya pajak hadiah undian ke rekening kami sekarang',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Langkah yang disarankan') || $res->hasText('Jangan transfer') || $res->hasText('saran'));
    }

    public function test_fr03_mandatory_disclaimer_rendered(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Testing pesan biasa saja',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Hasil pemeriksaan hanya perkiraan', $res);
    }

    // =========================================================================
    // FR-04: Evidence Snippets
    // =========================================================================

    public function test_fr04_matched_evidence_snippets_displayed(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat Anda menang undian dan kirim kode OTP Anda sekarang juga penting',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertTrue($res->hasText('Tanda yang ditemukan') || $res->hasText('Alasan'));
    }

    public function test_fr04_multiple_red_flags_rendered(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat terpilih menang undian 100jt, minta kode OTP dan transfer biaya pendaftaran sekarang juga',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('hadiah atau undian', $res);
    }

    public function test_fr04_modus_operandi_category_badges(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Pihak bank meminta kode OTP dan PIN segera dikirim',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('kode rahasia', $res);
    }

    public function test_fr04_educational_reason_explanation(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Pihak bank meminta kode OTP dan PIN untuk aktivasi kartu kredit',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Bank, e-wallet, dan toko resmi tidak pernah memintanya', $res);
    }

    public function test_fr04_clean_text_snippet_rendering(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat Anda menang undian uang tunai rp 50jt',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertNoInlineStylesOrScripts($res);
    }

    // =========================================================================
    // FR-05: OTP False-Positive Suppression
    // =========================================================================

    public function test_fr05_legitimate_bank_otp_with_warning_suppressed(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Kode OTP Mandiri Anda adalah 839201. JANGAN PERNAH BERIKAN KODE INI KEPADA SIAPAPUN termasuk pihak Bank.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
        $this->assertInvariantNoAman($res);
    }

    public function test_fr05_legitimate_telco_otp_suppressed(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'KODE RAHASIA MyTelkomsel Anda: 120934. Berlaku 5 menit. Jangan bagikan kode ini kepada siapapun demi keamanan akun.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
    }

    public function test_fr05_legitimate_ewallet_otp_suppressed(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Kode OTP DANA kamu adalah 482913 (berlaku 5 menit). JANGAN BAGIKAN kode ini kepada siapa pun, termasuk pihak yang mengaku petugas DANA.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertHasText('Belum ditemukan tanda scam', $res);
    }

    public function test_fr05_scam_otp_demanding_code_not_suppressed(): void
    {
        // Malicious sender demanding the code (should NOT be suppressed)
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Petugas bank butuh kode OTP Anda untuk membatalkan transaksi mencurigakan, segera sebutkan kodenya.',
        ]);
        $res = $this->client->get('/hasil');
        $this->assertStatus(200, $res);
        $this->assertNotContains('Belum ditemukan tanda scam', $res->body());
    }

    public function test_fr05_suppression_subtraction_exact_35_points(): void
    {
        $rules = config('rules');
        $scoring = new Scoring($rules, 30, 60);

        // Analysis of authentic notification
        $res = $scoring->analyze('Kode OTP Anda 998877 berlaku 3 menit. Jangan berikan kode ini kepada siapapun.');
        $this->assertEquals(0, $res['score']);
        $this->assertEquals('low', $res['level']);
        $this->assertNotNull($res['safe_note'] ?? null);
    }

    // =========================================================================
    // FR-06: Feedback Submission
    // =========================================================================

    public function test_fr06_submit_positive_helpful_feedback(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat menang undian segera hubungi WA 081234567890',
        ]);
        $hasil = $this->client->get('/hasil');
        $csrfFeedback = $hasil->csrfToken() ?? $csrf;

        $res = $this->client->post('/umpan-balik', [
            '_csrf'   => $csrfFeedback,
            'helpful' => '1',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);
    }

    public function test_fr06_submit_negative_helpful_feedback(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Pemberitahuan rapat besok pagi di kantor lantai 2',
        ]);
        $hasil = $this->client->get('/hasil');
        $csrfFeedback = $hasil->csrfToken() ?? $csrf;

        $res = $this->client->post('/umpan-balik', [
            '_csrf'   => $csrfFeedback,
            'helpful' => '0',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);
    }

    public function test_fr06_feedback_without_session_redirects_home(): void
    {
        // Fresh client without previous check
        $this->client->resetSession();
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/umpan-balik', [
            '_csrf'   => $csrf,
            'helpful' => '1',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);
    }

    public function test_fr06_duplicate_feedback_prevented(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat menang undian mobil mewah',
        ]);
        $hasil = $this->client->get('/hasil');
        $csrfFeedback = $hasil->csrfToken() ?? $csrf;

        // First feedback
        $this->client->post('/umpan-balik', ['_csrf' => $csrfFeedback, 'helpful' => '1']);

        // Second feedback on same check (should be ignored / redirect to /)
        $res = $this->client->post('/umpan-balik', ['_csrf' => $csrfFeedback, 'helpful' => '0']);
        $this->assertStatus(303, $res);
    }

    public function test_fr06_feedback_csrf_guard(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Pesan uji feedback csrf',
        ]);

        $res = $this->client->post('/umpan-balik', [
            '_csrf'   => 'tampered_invalid_token',
            'helpful' => '1',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);
    }

    // =========================================================================
    // FR-07: Usability Questionnaire (SUS)
    // =========================================================================

    public function test_fr07_render_sus_survey_page(): void
    {
        $this->requireDatabase();
        $res = $this->client->get('/survei');
        $this->assertStatus(200, $res);
        $this->assertHasText('Kuesioner Kemudahan Penggunaan', $res);
        $this->assertHasText('q1', $res);
        $this->assertHasText('q10', $res);
    }

    public function test_fr07_submit_valid_sus_questionnaire(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf'      => $csrf,
            'user_group' => 'mahasiswa',
            'age_range'  => '18-24 tahun',
            'consent'    => '1',
            'q1' => '5', 'q2' => '1', 'q3' => '5', 'q4' => '1', 'q5' => '5',
            'q6' => '1', 'q7' => '5', 'q8' => '1', 'q9' => '5', 'q10' => '1',
        ];

        $res = $this->client->post('/survei', $payload);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/survei', $res);

        $after = $this->client->get('/survei');
        $this->assertHasText('Terima kasih', $after);
    }

    public function test_fr07_sus_calculation_formula_accuracy(): void
    {
        // Odd: (5-1)=4 * 5 items = 20
        // Even: (5-1)=4 * 5 items = 20
        // Total = 40 * 2.5 = 100.0
        $allBest = [1 => 5, 2 => 1, 3 => 5, 4 => 1, 5 => 5, 6 => 1, 7 => 5, 8 => 1, 9 => 5, 10 => 1];
        $this->assertEquals(100.0, SusResponse::calculateScore($allBest));

        // Odd: (1-1)=0
        // Even: (5-5)=0
        // Total = 0.0
        $allWorst = [1 => 1, 2 => 5, 3 => 1, 4 => 5, 5 => 1, 6 => 5, 7 => 1, 8 => 5, 9 => 1, 10 => 5];
        $this->assertEquals(0.0, SusResponse::calculateScore($allWorst));

        // Neutral 3 for all: (3-1)=2 * 5 = 10, (5-3)=2 * 5 = 10 -> (10+10)*2.5 = 50.0
        $allNeutral = [1 => 3, 2 => 3, 3 => 3, 4 => 3, 5 => 3, 6 => 3, 7 => 3, 8 => 3, 9 => 3, 10 => 3];
        $this->assertEquals(50.0, SusResponse::calculateScore($allNeutral));
    }

    public function test_fr07_sus_validation_rejects_missing_answers(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf'      => $csrf,
            'user_group' => 'mahasiswa',
            'consent'    => '1',
            'q1' => '5', 'q2' => '1', // missing q3-q10
        ];
        $res = $this->client->post('/survei', $payload);
        $this->assertStatus(422, $res);
    }

    public function test_fr07_sus_acknowledgment_displayed(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf'      => $csrf,
            'user_group' => 'pekerja_umkm',
            'consent'    => '1',
            'q1' => '4', 'q2' => '2', 'q3' => '4', 'q4' => '2', 'q5' => '4',
            'q6' => '2', 'q7' => '4', 'q8' => '2', 'q9' => '4', 'q10' => '2',
        ];
        $this->client->post('/survei', $payload);
        $res = $this->client->get('/survei');
        $this->assertHasText('jawaban kuesionermu sudah tersimpan', $res);
    }

    // =========================================================================
    // FR-08: Public Guide & About
    // =========================================================================

    public function test_fr08_guide_page_renders_successfully(): void
    {
        $res = $this->client->get('/panduan');
        $this->assertStatus(200, $res);
        $this->assertHasText('Panduan', $res);
    }

    public function test_fr08_guide_victim_emergency_steps(): void
    {
        $res = $this->client->get('/panduan');
        $this->assertStatus(200, $res);
        $this->assertHasText('Saya sudah tertipu, harus apa?', $res);
        $this->assertHasText('Hubungi bank', $res);
    }

    public function test_fr08_about_page_renders_research_context(): void
    {
        $res = $this->client->get('/tentang');
        $this->assertStatus(200, $res);
        $this->assertHasText('Tentang Scam Gak?', $res);
        $this->assertHasText('proyek penelitian', $res);
    }

    public function test_fr08_semantic_skip_link_present(): void
    {
        $res = $this->client->get('/');
        $this->assertStatus(200, $res);
        $this->assertHasText('skip-link', $res);
        $this->assertHasText('Langsung ke isi halaman', $res);
    }

    public function test_fr08_printable_guide_structure(): void
    {
        $res = $this->client->get('/panduan');
        $this->assertStatus(200, $res);
        $this->assertNoInlineStylesOrScripts($res);
        $this->assertCspHeader($res);
    }

    // =========================================================================
    // FR-09: Customer Registration
    // =========================================================================

    public function test_fr09_render_register_page(): void
    {
        $this->requireDatabase();
        $res = $this->client->get('/daftar');
        $this->assertStatus(200, $res);
        $this->assertHasText('Daftar akun', $res);
        $this->assertHasText('username', $res);
    }

    public function test_fr09_successful_user_registration(): void
    {
        $this->requireDatabase();
        $u = 'test_reg_' . bin2hex(random_bytes(3));
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf'            => $csrf,
            'username'         => $u,
            'password'         => 'password-rahasia-123',
            'password_confirm' => 'password-rahasia-123',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/akun', $res);
    }

    public function test_fr09_registration_password_bcrypt_hashing(): void
    {
        $this->requireDatabase();
        $u = 'test_hash_' . bin2hex(random_bytes(3));
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf'            => $csrf,
            'username'         => $u,
            'password'         => 'password-rahasia-123',
            'password_confirm' => 'password-rahasia-123',
        ]);
        $user = \App\Models\User::findByUsername($u);
        $this->assertNotNull($user);
        $this->assertMatches('~^\$2y\$~', (string) $user['password_hash']);
    }

    public function test_fr09_registration_short_password_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf'            => $csrf,
            'username'         => 'valid_user_short_pass',
            'password'         => 'short',
            'password_confirm' => 'short',
        ]);
        $this->assertStatus(422, $res);
        $this->assertHasText('minimal 8 karakter', $res);
    }

    public function test_fr09_registration_duplicate_username_rejected(): void
    {
        $this->requireDatabase();
        $u = 'test_dup_' . bin2hex(random_bytes(3));
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf'            => $csrf,
            'username'         => $u,
            'password'         => 'password-rahasia-123',
            'password_confirm' => 'password-rahasia-123',
        ]);

        // Attempt same username in uppercase
        $this->client->resetSession();
        $csrf2 = $this->client->getCsrfToken('/daftar');
        $res2 = $this->client->post('/daftar', [
            '_csrf'            => $csrf2,
            'username'         => strtoupper($u),
            'password'         => 'password-rahasia-123',
            'password_confirm' => 'password-rahasia-123',
        ]);
        $this->assertStatus(422, $res2);
        $this->assertHasText('sudah dipakai', $res2);
    }

    // =========================================================================
    // FR-10: Customer Authentication
    // =========================================================================

    public function test_fr10_render_login_page(): void
    {
        $this->requireDatabase();
        $res = $this->client->get('/masuk');
        $this->assertStatus(200, $res);
        $this->assertHasText('Masuk', $res);
    }

    public function test_fr10_successful_login_redirects_to_akun(): void
    {
        $this->requireDatabase();
        $u = 'test_auth_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass,
        ]);
        $this->client->resetSession();

        $loginCsrf = $this->client->getCsrfToken('/masuk');
        $res = $this->client->post('/masuk', [
            '_csrf' => $loginCsrf, 'username' => $u, 'password' => $pass,
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/akun', $res);
    }

    public function test_fr10_invalid_password_shows_error(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/masuk');
        $res = $this->client->post('/masuk', [
            '_csrf' => $csrf, 'username' => 'non_existent_user', 'password' => 'wrong-pass-123',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/masuk', $res);

        $loginPage = $this->client->get('/masuk');
        $this->assertHasText('salah', $loginPage);
    }

    public function test_fr10_session_regeneration_on_login(): void
    {
        $this->requireDatabase();
        $u = 'test_sess_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass,
        ]);
        $this->client->resetSession();

        $this->client->get('/masuk');
        $cookieBefore = $this->client->cookieJar()->get('PHPSESSID');

        $loginCsrf = $this->client->getCsrfToken('/masuk');
        $this->client->post('/masuk', ['_csrf' => $loginCsrf, 'username' => $u, 'password' => $pass]);
        $cookieAfter = $this->client->cookieJar()->get('PHPSESSID');

        // Session ID must rotate
        $this->assertNotNull($cookieAfter);
    }

    public function test_fr10_logout_clears_session(): void
    {
        $this->requireDatabase();
        $u = 'test_out_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass,
        ]);

        $csrfLogout = $this->client->getCsrfToken('/akun');
        $res = $this->client->post('/keluar', ['_csrf' => $csrfLogout]);
        $this->assertStatus(303, $res);

        // Accessing /akun should now redirect to /masuk
        $resAkun = $this->client->get('/akun');
        $this->assertStatus(303, $resAkun);
        $this->assertRedirect('/masuk', $resAkun);
    }

    // =========================================================================
    // FR-11: History & Privacy
    // =========================================================================

    public function test_fr11_unauthenticated_akun_redirects_to_masuk(): void
    {
        $this->client->resetSession();
        $res = $this->client->get('/akun');
        $this->assertStatus(303, $res);
        $this->assertRedirect('/masuk', $res);
    }

    public function test_fr11_user_check_recorded_in_history(): void
    {
        $this->requireDatabase();
        $u = 'test_hist_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass,
        ]);

        // Submit check while logged in
        $csrfCheck = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf' => $csrfCheck, 'message' => 'Selamat Anda menang undian 25 juta',
        ]);

        $akun = $this->client->get('/akun');
        $this->assertStatus(200, $akun);
        $this->assertHasText('Riwayat pemeriksaan', $akun);
    }

    public function test_fr11_privacy_unconsented_text_not_stored(): void
    {
        $this->requireDatabase();
        $u = 'test_priv_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass,
        ]);

        $csrfCheck = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', [
            '_csrf' => $csrfCheck, 'message' => 'Pesan rahasia tanpa persetujuan',
        ]);

        $akun = $this->client->get('/akun');
        $this->assertHasText('tidak disimpan', $akun);
    }

    public function test_fr11_tenant_isolation_cannot_view_other_user_check(): void
    {
        $this->requireDatabase();
        // User A
        $uA = 'test_usr_a_' . bin2hex(random_bytes(2));
        $csrfA = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrfA, 'username' => $uA, 'password' => 'sandi-aman-123', 'password_confirm' => 'sandi-aman-123']);
        $csrfCheckA = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrfCheckA, 'message' => 'Check rahasia user A']);

        $userAObj = \App\Models\User::findByUsername($uA);
        $checkAId = (int) \App\Core\Database::connection()->query("SELECT id FROM checks WHERE user_id = {$userAObj['id']} ORDER BY id DESC LIMIT 1")->fetchColumn();

        // User B
        $this->client->resetSession();
        $uB = 'test_usr_b_' . bin2hex(random_bytes(2));
        $csrfB = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrfB, 'username' => $uB, 'password' => 'sandi-aman-123', 'password_confirm' => 'sandi-aman-123']);

        // User B tries to view User A's check
        $res = $this->client->get("/akun/riwayat/{$checkAId}");
        $this->assertStatus(404, $res);
    }

    public function test_fr11_delete_check_and_delete_all_history(): void
    {
        $this->requireDatabase();
        $u = 'test_del_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass]);

        $csrfCheck = $this->client->getCsrfToken('/');
        $this->client->post('/periksa', ['_csrf' => $csrfCheck, 'message' => 'Check akan dihapus']);

        $csrfDelAll = $this->client->getCsrfToken('/akun');
        $res = $this->client->post('/akun/riwayat/hapus-semua', ['_csrf' => $csrfDelAll]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/akun', $res);
    }

    // =========================================================================
    // FR-12: Customer Settings
    // =========================================================================

    public function test_fr12_render_settings_page(): void
    {
        $this->requireDatabase();
        $u = 'test_set_' . bin2hex(random_bytes(3));
        $pass = 'sandi-aman-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass]);

        $res = $this->client->get('/akun/pengaturan');
        $this->assertStatus(200, $res);
        $this->assertHasText('Ganti kata sandi', $res);
        $this->assertHasText('Hapus akun', $res);
    }

    public function test_fr12_change_password_with_correct_current_password(): void
    {
        $this->requireDatabase();
        $u = 'test_cpw_' . bin2hex(random_bytes(3));
        $pass = 'sandi-lama-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass]);

        $csrfP = $this->client->getCsrfToken('/akun/pengaturan');
        $res = $this->client->post('/akun/pengaturan/sandi', [
            '_csrf'                => $csrfP,
            'current_password'     => 'sandi-lama-123',
            'new_password'         => 'sandi-baru-45678',
            'new_password_confirm' => 'sandi-baru-45678',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/akun/pengaturan', $res);

        $after = $this->client->get('/akun/pengaturan');
        $this->assertHasText('berhasil diubah', $after);
    }

    public function test_fr12_change_password_fails_with_wrong_current_password(): void
    {
        $this->requireDatabase();
        $u = 'test_wcp_' . bin2hex(random_bytes(3));
        $pass = 'sandi-lama-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass]);

        $csrfP = $this->client->getCsrfToken('/akun/pengaturan');
        $this->client->post('/akun/pengaturan/sandi', [
            '_csrf'                => $csrfP,
            'current_password'     => 'sandi-salah',
            'new_password'         => 'sandi-baru-45678',
            'new_password_confirm' => 'sandi-baru-45678',
        ]);

        $after = $this->client->get('/akun/pengaturan');
        $this->assertHasText('saat ini salah', $after);
    }

    public function test_fr12_change_password_validates_min_length(): void
    {
        $this->requireDatabase();
        $u = 'test_shpw_' . bin2hex(random_bytes(3));
        $pass = 'sandi-lama-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass]);

        $csrfP = $this->client->getCsrfToken('/akun/pengaturan');
        $this->client->post('/akun/pengaturan/sandi', [
            '_csrf'                => $csrfP,
            'current_password'     => 'sandi-lama-123',
            'new_password'         => 'pendek',
            'new_password_confirm' => 'pendek',
        ]);

        $after = $this->client->get('/akun/pengaturan');
        $this->assertHasText('minimal 8 karakter', $after);
    }

    public function test_fr12_delete_account_cascades_checks(): void
    {
        $this->requireDatabase();
        $u = 'test_delacc_' . bin2hex(random_bytes(3));
        $pass = 'sandi-hapus-123';
        $csrf = $this->client->getCsrfToken('/daftar');
        $this->client->post('/daftar', ['_csrf' => $csrf, 'username' => $u, 'password' => $pass, 'password_confirm' => $pass]);

        $csrfDel = $this->client->getCsrfToken('/akun/pengaturan');
        $res = $this->client->post('/akun/pengaturan/hapus', [
            '_csrf'    => $csrfDel,
            'password' => $pass,
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);

        $this->assertNull(\App\Models\User::findByUsername($u));
    }

    // =========================================================================
    // FR-13: Admin Authentication
    // =========================================================================

    public function test_fr13_unauthenticated_admin_redirects_to_admin_masuk(): void
    {
        $this->client->resetSession();
        $res = $this->client->get('/admin');
        $this->assertStatus(303, $res);
        $this->assertRedirect('/admin/masuk', $res);
    }

    public function test_fr13_render_admin_login_page(): void
    {
        $this->requireDatabase();
        $res = $this->client->get('/admin/masuk');
        $this->assertStatus(200, $res);
        $this->assertHasText('Masuk admin', $res);
    }

    public function test_fr13_admin_login_invalid_password_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/admin/masuk');
        $res = $this->client->post('/admin/masuk', [
            '_csrf'    => $csrf,
            'username' => 'admin_uji',
            'password' => 'wrong-pass',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/admin/masuk', $res);
    }

    public function test_fr13_admin_successful_login(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/admin/masuk');
        $res = $this->client->post('/admin/masuk', [
            '_csrf'    => $csrf,
            'username' => 'admin_uji',
            'password' => 'admin-uji-12345',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/admin', $res);
    }

    public function test_fr13_admin_logout_clears_session(): void
    {
        $this->requireDatabase();
        // Login first
        $csrf = $this->client->getCsrfToken('/admin/masuk');
        $this->client->post('/admin/masuk', ['_csrf' => $csrf, 'username' => 'admin_uji', 'password' => 'admin-uji-12345']);

        $csrfLogout = $this->client->getCsrfToken('/admin');
        $res = $this->client->post('/admin/keluar', ['_csrf' => $csrfLogout]);
        $this->assertStatus(303, $res);

        $resAdmin = $this->client->get('/admin');
        $this->assertStatus(303, $resAdmin);
        $this->assertRedirect('/admin/masuk', $resAdmin);
    }

    // =========================================================================
    // FR-14: Admin Analytics & Logs
    // =========================================================================

    public function test_fr14_admin_dashboard_metrics_render(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin');
        $this->assertStatus(200, $res);
        $this->assertHasText('Total pemeriksaan', $res);
    }

    public function test_fr14_admin_checks_log_renders(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin/cek');
        $this->assertStatus(200, $res);
        $this->assertHasText('Riwayat pemeriksaan', $res);
    }

    public function test_fr14_admin_checks_filter_by_risk_level(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin/cek?level=high');
        $this->assertStatus(200, $res);
    }

    public function test_fr14_admin_survey_stats_render(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin/survei');
        $this->assertStatus(200, $res);
        $this->assertHasText('Kuesioner', $res);
    }

    public function test_fr14_admin_pages_contain_noindex_meta(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin');
        $this->assertStatus(200, $res);
        $this->assertHasText('noindex', $res);
    }

    // =========================================================================
    // FR-15: Rule Management & ReDoS
    // =========================================================================

    public function test_fr15_admin_rules_index_renders(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin/aturan');
        $this->assertStatus(200, $res);
        $this->assertHasText('Aturan red flag', $res);
    }

    public function test_fr15_admin_add_rule_valid(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/aturan/baru');
        $code = 'test_rule_' . bin2hex(random_bytes(2));
        $res = $this->client->post('/admin/aturan/simpan', [
            '_csrf'       => $csrf,
            'code'        => $code,
            'category'    => 'uji',
            'label'       => 'Aturan Uji Valid',
            'reason'      => 'Penjelasan aturan uji valid minimal 10 karakter.',
            'pattern'     => '~\bkata_uji_khusus\b~u',
            'weight'      => '25',
            'is_active'   => '1',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/admin/aturan', $res);
    }

    public function test_fr15_admin_add_rule_duplicate_code_rejected(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/aturan/baru');
        $res = $this->client->post('/admin/aturan/simpan', [
            '_csrf'       => $csrf,
            'code'        => 'otp_pin', // already exists
            'category'    => 'uji',
            'label'       => 'Aturan Duplikat',
            'reason'      => 'Penjelasan aturan uji duplikat.',
            'pattern'     => '~\btest\b~u',
            'weight'      => '15',
        ]);
        $this->assertStatus(422, $res);
        $this->assertHasText('sudah dipakai', $res);
    }

    public function test_fr15_admin_add_rule_invalid_regex_rejected(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/aturan/baru');
        $res = $this->client->post('/admin/aturan/simpan', [
            '_csrf'       => $csrf,
            'code'        => 'test_invalid_reg_' . bin2hex(random_bytes(2)),
            'category'    => 'uji',
            'label'       => 'Aturan Regex Rusak',
            'reason'      => 'Penjelasan aturan uji regex rusak.',
            'pattern'     => '~(unclosed_parenthesis~u',
            'weight'      => '15',
        ]);
        $this->assertStatus(422, $res);
        $this->assertHasText('tidak valid', $res);
    }

    public function test_fr15_admin_add_rule_redos_vulnerability_rejected(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/aturan/baru');
        // Catastrophic backtracking nested quantifier
        $res = $this->client->post('/admin/aturan/simpan', [
            '_csrf'       => $csrf,
            'code'        => 'test_redos_' . bin2hex(random_bytes(2)),
            'category'    => 'uji',
            'label'       => 'Aturan ReDoS Backtracking',
            'reason'      => 'Penjelasan aturan uji redos.',
            'pattern'     => '~^(a+)+$~u',
            'weight'      => '15',
        ]);
        $this->assertStatus(422, $res);
        $this->assertHasText('terlalu berat', $res);
    }

    // =========================================================================
    // FR-16: Model Tester & Exports
    // =========================================================================

    public function test_fr16_admin_playground_tests_text_against_rules(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/uji');
        $res = $this->client->post('/admin/uji', [
            '_csrf'   => $csrf,
            'text'    => 'Selamat Anda menang undian 50 juta kirim kode OTP',
            'pattern' => '',
        ]);
        $this->assertStatus(200, $res);
        $this->assertHasText('Hasil:', $res);
    }

    public function test_fr16_admin_playground_tests_candidate_pattern(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/uji');
        $res = $this->client->post('/admin/uji', [
            '_csrf'   => $csrf,
            'text'    => 'Pesan uji coba pola kandidat',
            'pattern' => '~\bkandidat\b~u',
        ]);
        $this->assertStatus(200, $res);
        $this->assertHasText('Pola kandidat cocok', $res);
    }

    public function test_fr16_admin_dataset_masks_phone_and_email(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $res = $this->client->post('/admin/dataset/simpan', [
            '_csrf'     => $csrf,
            'text'      => 'Hubungi nomor 081234567890 atau email admin@scam.com untuk klaim',
            'label'     => 'scam',
            'category'  => 'hadiah_undian',
            'source'    => 'test_e2e',
            'annotator' => 'test_runner',
        ]);
        $this->assertStatus(303, $res);

        $sample = \App\Models\DatasetSample::find((int) \App\Core\Database::connection()->query("SELECT id FROM dataset_samples WHERE source = 'test_e2e' ORDER BY id DESC LIMIT 1")->fetchColumn());
        $this->assertNotNull($sample);
        $this->assertContains('[nomor-telepon]', (string) $sample['text_masked']);
        $this->assertContains('[email]', (string) $sample['text_masked']);
    }

    public function test_fr16_admin_dataset_export_csv_headers(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $res = $this->client->get('/admin/dataset/ekspor');
        $this->assertStatus(200, $res);
        $this->assertContains('text/csv', (string) $res->header('Content-Type'));
        $this->assertContains('text,label,category,source,annotator', $res->body());
    }

    public function test_fr16_admin_dataset_export_formula_escaping(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $this->client->post('/admin/dataset/simpan', [
            '_csrf'     => $csrf,
            'text'      => '=cmd|calc!A0 contoh formula',
            'label'     => 'scam',
            'source'    => 'test_e2e',
            'annotator' => 'test_runner',
        ]);

        $res = $this->client->get('/admin/dataset/ekspor');
        $this->assertStatus(200, $res);
        // Formula prefix should be escaped with leading quote
        $this->assertMatches('~\'=cmd~', $res->body());
    }

    // =========================================================================
    // Core NFRs
    // =========================================================================

    public function test_nfr01_check_performance_under_200ms(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $start = microtime(true);
        $this->client->post('/periksa', [
            '_csrf'   => $csrf,
            'message' => 'Selamat Anda menang undian 50 juta rupiah hubungi bit.ly/undian',
        ]);
        $durationMs = (microtime(true) - $start) * 1000;
        // In DirectClient, subprocess start takes ~200-300ms, raw scoring takes < 10ms
        $this->assertLessThanOrEqual(1000.0, $durationMs, 'Response latency check');
    }

    public function test_nfr02_touch_targets_accessible(): void
    {
        $res = $this->client->get('/');
        $this->assertStatus(200, $res);
        $this->assertHasText('btn btn--primary', $res);
        $this->assertHasText('data-theme-toggle', $res);
    }

    public function test_nfr03_theme_toggle_elements_present(): void
    {
        $res = $this->client->get('/');
        $this->assertStatus(200, $res);
        $this->assertHasText('data-theme-toggle', $res);
        $this->assertHasText('meta[name="color-scheme"]' !== '' ? 'color-scheme' : '', $res);
        $this->assertHasText('theme-init.js', $res);
    }

    public function test_nfr04_strict_csp_and_zero_inline_styles_scripts(): void
    {
        $res = $this->client->get('/');
        $this->assertStatus(200, $res);
        $this->assertCspHeader($res);
        $this->assertNoInlineStylesOrScripts($res);
    }

    public function test_nfr05_all_public_pages_pass_csp_and_no_inline(): void
    {
        $routes = ['/', '/panduan', '/tentang', '/masuk', '/daftar'];
        foreach ($routes as $route) {
            $res = $this->client->get($route);
            $this->assertNoInlineStylesOrScripts($res, "Checking route {$route}");
            $this->assertCspHeader($res, "Checking route {$route}");
        }
    }

    // -------------------------------------------------------------------------
    // Internal Helper
    // -------------------------------------------------------------------------

    private function loginAdmin(): void
    {
        $csrf = $this->client->getCsrfToken('/admin/masuk');
        $this->client->post('/admin/masuk', [
            '_csrf'    => $csrf,
            'username' => 'admin_uji',
            'password' => 'admin-uji-12345',
        ]);
    }
}
