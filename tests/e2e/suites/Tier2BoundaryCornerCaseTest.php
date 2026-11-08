<?php

declare(strict_types=1);

namespace Tests\E2E\Suites;

use Tests\E2E\Harness\DatabaseManager;
use Tests\E2E\Harness\TestCase;
use Tests\E2E\Harness\Response;
use App\Models\RedFlag;

/**
 * Tier 2: Boundary & Corner Cases — Hostile payloads, fuzzing, encoding, and defensive stress tests.
 */
final class Tier2BoundaryCornerCaseTest extends TestCase
{
    // =========================================================================
    // Empty & Whitespace Inputs
    // =========================================================================

    public function test_boundary_empty_string_message_submission(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => '']);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);
    }

    public function test_boundary_whitespace_only_tabs_and_newlines_message(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => "   \t\n\r\n   "]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);
    }

    public function test_boundary_empty_login_credentials(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/masuk');
        $res = $this->client->post('/masuk', ['_csrf' => $csrf, 'username' => '', 'password' => '']);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/masuk', $res);
    }

    public function test_boundary_empty_admin_rule_submission(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/aturan/baru');
        $res = $this->client->post('/admin/aturan/simpan', [
            '_csrf' => $csrf, 'code' => '', 'category' => '', 'label' => '', 'reason' => '', 'pattern' => '', 'weight' => '',
        ]);
        $this->assertStatus(422, $res);
    }

    public function test_boundary_empty_dataset_sample(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $res = $this->client->post('/admin/dataset/simpan', [
            '_csrf' => $csrf, 'text' => '', 'label' => '',
        ]);
        $this->assertStatus(422, $res);
    }

    // =========================================================================
    // Max Length Boundaries
    // =========================================================================

    public function test_boundary_message_exact_2000_characters(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        // Repeat clean text up to exact 2000 chars
        $base = 'Selamat Anda menang undian berhadiah resmi. ';
        $msg = substr(str_repeat($base, 50), 0, 2000);
        $this->assertEquals(2000, strlen($msg));

        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);
    }

    public function test_boundary_message_exceeding_2000_characters_truncated_safely(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $msg = str_repeat('A', 5000);
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);
    }

    public function test_boundary_username_min_length_2_chars_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => 'ab', 'password' => 'password-12345', 'password_confirm' => 'password-12345',
        ]);
        $this->assertStatus(422, $res);
        $this->assertHasText('3–30 karakter', $res);
    }

    public function test_boundary_username_exact_3_chars_accepted(): void
    {
        $this->requireDatabase();
        $u = 'u_3'; // 3 chars, deterministic & cleaned up before/after
        \App\Core\Database::connection()?->prepare('DELETE FROM users WHERE username = :u')->execute([':u' => $u]);
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => 'password-12345', 'password_confirm' => 'password-12345',
        ]);
        \App\Core\Database::connection()?->prepare('DELETE FROM users WHERE username = :u')->execute([':u' => $u]);
        $this->assertStatus(303, $res);
    }

    public function test_boundary_username_31_chars_rejected(): void
    {
        $this->requireDatabase();
        $u = str_repeat('a', 31);
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => 'password-12345', 'password_confirm' => 'password-12345',
        ]);
        $this->assertStatus(422, $res);
    }

    public function test_boundary_password_7_chars_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => 'user_test_pass7', 'password' => '1234567', 'password_confirm' => '1234567',
        ]);
        $this->assertStatus(422, $res);
        $this->assertHasText('minimal 8 karakter', $res);
    }

    public function test_boundary_password_exact_8_chars_accepted(): void
    {
        $this->requireDatabase();
        $u = 'usr8_' . bin2hex(random_bytes(2));
        $csrf = $this->client->getCsrfToken('/daftar');
        $res = $this->client->post('/daftar', [
            '_csrf' => $csrf, 'username' => $u, 'password' => '12345678', 'password_confirm' => '12345678',
        ]);
        $this->assertStatus(303, $res);
    }

    // =========================================================================
    // Zero-Width & Unicode Normalization
    // =========================================================================

    public function test_boundary_zero_width_characters_stripped(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        // Insert zero-width spaces (\u200B), zero-width non-joiner (\u200C), zero-width joiner (\u200D), BOM (\uFEFF), soft hyphen (\u00AD)
        $clean = 'Selamat Anda menang undian berhadiah 50jt';
        $dirty = "Sel\xE2\x80\x8Bamat An\xE2\x80\x8Cda me\xE2\x80\x8Dnang un\xEF\xBB\xBFdian ber\xC2\xADhadiah 50jt";

        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $dirty]);
        $this->assertStatus(303, $res);
        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
        // Should match red flag for undian despite zero-width evasion
        $this->assertHasText('hadiah atau undian', $hasil);
    }

    public function test_boundary_zalgo_and_extreme_unicode_handled_cleanly(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $zalgo = 'S̵e̷l̶a̴m̷a̶t̵ ̷A̶n̵d̴a̷ ̸m̶e̸n̵a̷n̶g̶ ̶u̴n̵d̶i̷a̶n̴';
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $zalgo]);
        $this->assertStatus(303, $res);
    }

    public function test_boundary_emojis_preserved_without_encoding_errors(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $msg = '🎉 Selamat! 🎁 Anda terpilih menang giveaway 📱 Hubungi WA kami 💸';
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $this->assertStatus(303, $res);
        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
    }

    // =========================================================================
    // Regex Metacharacter Safety
    // =========================================================================

    public function test_boundary_regex_metacharacters_in_user_input_no_pcre_crash(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        // String full of regex metacharacters
        $msg = '.*+?^${}()|[]\\ \d \w \s \b ~ # / ! @ % ^ & * ( ) _ +';
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $this->assertStatus(303, $res);
        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
    }

    public function test_boundary_unmatched_delimiter_tilde_in_message(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $msg = 'Pesan dengan karakter tilde ~~~ dan slash /// aman dari delimiter crash';
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $msg]);
        $this->assertStatus(303, $res);
    }

    // =========================================================================
    // SUS Likert Bounds
    // =========================================================================

    public function test_boundary_sus_likert_value_zero_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf' => $csrf, 'user_group' => 'mahasiswa', 'consent' => '1',
            'q1' => '0', // Invalid: Likert scale is 1..5
            'q2' => '3', 'q3' => '3', 'q4' => '3', 'q5' => '3',
            'q6' => '3', 'q7' => '3', 'q8' => '3', 'q9' => '3', 'q10' => '3',
        ];
        $res = $this->client->post('/survei', $payload);
        $this->assertStatus(422, $res);
    }

    public function test_boundary_sus_likert_value_six_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf' => $csrf, 'user_group' => 'mahasiswa', 'consent' => '1',
            'q1' => '6', // Invalid: Likert scale is 1..5
            'q2' => '3', 'q3' => '3', 'q4' => '3', 'q5' => '3',
            'q6' => '3', 'q7' => '3', 'q8' => '3', 'q9' => '3', 'q10' => '3',
        ];
        $res = $this->client->post('/survei', $payload);
        $this->assertStatus(422, $res);
    }

    public function test_boundary_sus_likert_non_numeric_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf' => $csrf, 'user_group' => 'mahasiswa', 'consent' => '1',
            'q1' => 'abc', 'q2' => '3', 'q3' => '3', 'q4' => '3', 'q5' => '3',
            'q6' => '3', 'q7' => '3', 'q8' => '3', 'q9' => '3', 'q10' => '3',
        ];
        $res = $this->client->post('/survei', $payload);
        $this->assertStatus(422, $res);
    }

    public function test_boundary_sus_invalid_user_group_rejected(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf' => $csrf, 'user_group' => 'hacker_group', 'consent' => '1',
            'q1' => '3', 'q2' => '3', 'q3' => '3', 'q4' => '3', 'q5' => '3',
            'q6' => '3', 'q7' => '3', 'q8' => '3', 'q9' => '3', 'q10' => '3',
        ];
        $res = $this->client->post('/survei', $payload);
        $this->assertStatus(422, $res);
    }

    // =========================================================================
    // CSRF Tampering & Security Boundaries
    // =========================================================================

    public function test_boundary_csrf_omitted_on_post_periksa(): void
    {
        $res = $this->client->post('/periksa', ['message' => 'Pesan tanpa token']);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);
    }

    public function test_boundary_csrf_tampered_value(): void
    {
        $res = $this->client->post('/periksa', ['_csrf' => 'deadbeef12345678deadbeef12345678', 'message' => 'Pesan']);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/', $res);
    }

    public function test_boundary_csrf_tampered_on_register(): void
    {
        $this->requireDatabase();
        $res = $this->client->post('/daftar', [
            '_csrf' => 'invalid_csrf_token',
            'username' => 'test_tamper', 'password' => 'password123', 'password_confirm' => 'password123',
        ]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/daftar', $res);
    }

    // =========================================================================
    // XSS & Output Encoding Integrity
    // =========================================================================

    public function test_boundary_xss_script_tags_escaped_in_check(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $xss = '<script>alert("XSS")</script>';
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $xss]);
        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
        $this->assertHasNotText('<script>alert("XSS")</script>', $hasil);
        $this->assertNoInlineStylesOrScripts($hasil);
    }

    public function test_boundary_xss_img_onerror_payload_escaped(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $xss = '"><img src=x onerror=alert(document.cookie)>';
        $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $xss]);
        $hasil = $this->client->get('/hasil');
        $this->assertStatus(200, $hasil);
        $this->assertHasNotText('<img src=x onerror', $hasil);
        $this->assertNoInlineStylesOrScripts($hasil);
    }

    public function test_boundary_xss_in_dataset_sample_escaped(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $xss = '<script>document.location="http://evil.com"</script>';
        $this->client->post('/admin/dataset/simpan', [
            '_csrf' => $csrf, 'text' => $xss, 'label' => 'scam', 'source' => 'test_xss',
        ]);
        $list = $this->client->get('/admin/dataset');
        $this->assertStatus(200, $list);
        $this->assertHasNotText('<script>document.location', $list);
        $this->assertNoInlineStylesOrScripts($list);
    }

    // =========================================================================
    // SQL Injection Payloads
    // =========================================================================

    public function test_boundary_sqli_in_username_login(): void
    {
        $this->requireDatabase();
        $csrf = $this->client->getCsrfToken('/masuk');
        $sqli = "' OR 1=1 --";
        $res = $this->client->post('/masuk', ['_csrf' => $csrf, 'username' => $sqli, 'password' => 'anything']);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/masuk', $res);
    }

    public function test_boundary_sqli_union_select_in_check(): void
    {
        $csrf = $this->client->getCsrfToken('/');
        $sqli = "' UNION SELECT username, password_hash FROM users --";
        $res = $this->client->post('/periksa', ['_csrf' => $csrf, 'message' => $sqli]);
        $this->assertStatus(303, $res);
        $this->assertRedirect('/hasil', $res);
    }

    // =========================================================================
    // CSV Formula Injection Payloads
    // =========================================================================

    public function test_boundary_csv_formula_equals_escaped(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $this->client->post('/admin/dataset/simpan', [
            '_csrf' => $csrf, 'text' => '=1+1+1 contoh formula', 'label' => 'scam', 'source' => 'test_formula',
        ]);
        $res = $this->client->get('/admin/dataset/ekspor');
        $this->assertMatches('~\'=1\+1~', $res->body());
    }

    public function test_boundary_csv_formula_at_sign_escaped(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $this->client->post('/admin/dataset/simpan', [
            '_csrf' => $csrf, 'text' => '@SUM(1,2)', 'label' => 'scam', 'source' => 'test_formula',
        ]);
        $res = $this->client->get('/admin/dataset/ekspor');
        $this->assertMatches('~\'@SUM\(1,2\)~', $res->body());
    }

    public function test_boundary_csv_formula_plus_and_minus_escaped(): void
    {
        $this->requireDatabase();
        $this->loginAdmin();
        $csrf = $this->client->getCsrfToken('/admin/dataset/baru');
        $this->client->post('/admin/dataset/simpan', [
            '_csrf' => $csrf, 'text' => '+cmd|calc', 'label' => 'scam', 'source' => 'test_formula',
        ]);
        $res = $this->client->get('/admin/dataset/ekspor');
        $this->assertMatches('~\'\+cmd\|calc~', $res->body());
    }

    // =========================================================================
    // ReDoS Catastrophic Backtracking Stress Guard
    // =========================================================================

    public function test_boundary_redos_nested_plus_quantifiers_rejected(): void
    {
        $errors = RedFlag::patternErrors('~^(a+)+$~u');
        $this->assertNotEmpty($errors);
        $this->assertContains('terlalu berat', $errors[0]);
    }

    public function test_boundary_redos_nested_star_quantifiers_rejected(): void
    {
        $errors = RedFlag::patternErrors('~^([a-zA-Z]+)*$~u');
        $this->assertNotEmpty($errors);
        $this->assertContains('terlalu berat', $errors[0]);
    }

    public function test_boundary_redos_overlapping_alternation_rejected(): void
    {
        $errors = RedFlag::patternErrors('~(a|a)+$~u');
        $this->assertNotEmpty($errors);
        $this->assertContains('terlalu berat', $errors[0]);
    }

    public function test_boundary_safe_long_regex_accepted(): void
    {
        // Deterministic regex without catastrophic backtracking
        $errors = RedFlag::patternErrors('~(\b(undian|hadiah|pemenang)\b.{0,20}\brp\b|\btransfer\b)~u');
        $this->assertEmpty($errors);
    }

    // -------------------------------------------------------------------------
    // Helper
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
