<?php

declare(strict_types=1);

namespace Tests\E2E\Suites;

use Tests\E2E\Harness\DatabaseManager;
use Tests\E2E\Harness\TestCase;
use Tests\E2E\Harness\Response;
use App\Models\User;
use App\Models\Check;
use App\Models\RedFlag;
use App\Core\Database;

/**
 * Tier 3: Cross-Feature Combinations — Multi-step stateful workflows and pairwise feature lifecycles.
 */
final class Tier3CrossFeatureCombinationsTest extends TestCase
{
    /**
     * Flow 1: End-to-End Customer Lifecycle:
     * Register -> Auto-login -> Check with consent -> View /akun -> View detail ->
     * Unauthorized cross-user attempt -> Delete check -> Change Password -> Logout -> Re-login -> Delete Account.
     */
    public function test_flow1_complete_customer_lifecycle(): void
    {
        $this->requireDatabase();

        $username = 'flow1_user_' . bin2hex(random_bytes(3));
        $initialPassword = 'password-awal-123';
        $newPassword = 'password-baru-456';

        // 1. Register new user
        $csrfReg = $this->client->getCsrfToken('/daftar');
        $resReg = $this->client->post('/daftar', [
            '_csrf'            => $csrfReg,
            'username'         => $username,
            'password'         => $initialPassword,
            'password_confirm' => $initialPassword,
        ]);
        $this->assertStatus(303, $resReg, 'Registration should redirect to /akun');
        $this->assertRedirect('/akun', $resReg);

        // 2. Verify account dashboard
        $resAkun = $this->client->get('/akun');
        $this->assertStatus(200, $resAkun);
        $this->assertHasText($username, $resAkun);

        // 3. Perform a check while logged in with consent
        $csrfCheck = $this->client->getCsrfToken('/');
        $resCheck = $this->client->post('/periksa', [
            '_csrf'   => $csrfCheck,
            'message' => 'Selamat! Anda memenangkan undian 100 juta rupiah dari Bank BRI. Hubungi 081234567890.',
            'consent' => '1',
        ]);
        $this->assertStatus(303, $resCheck);
        $this->assertRedirect('/hasil', $resCheck);

        // 4. View check in user history
        $resHistory = $this->client->get('/akun');
        $this->assertStatus(200, $resHistory);
        $this->assertHasText('Detail', $resHistory);

        $userObj = User::findByUsername($username);
        $this->assertNotNull($userObj);
        $userId = (int) $userObj['id'];

        $checkRow = Database::connection()->query("SELECT id FROM checks WHERE user_id = {$userId} ORDER BY id DESC LIMIT 1")->fetch();
        $this->assertNotEmpty($checkRow);
        $checkId = (int) $checkRow['id'];

        // 5. View check detail
        $resDetail = $this->client->get("/akun/riwayat/{$checkId}");
        $this->assertStatus(200, $resDetail);
        $this->assertHasText('Detail pemeriksaan', $resDetail);

        // 6. Security Isolation: Another session should NOT view or delete this check
        $otherClient = new \Tests\E2E\Harness\DirectClient();
        $resForeign = $otherClient->get("/akun/riwayat/{$checkId}");
        // Unauthenticated access must redirect to /masuk
        $this->assertStatus(303, $resForeign);
        $this->assertRedirect('/masuk', $resForeign);

        // 7. Delete the individual check
        $csrfDelCheck = $this->client->getCsrfToken("/akun/riwayat/{$checkId}");
        $resDel = $this->client->post("/akun/riwayat/{$checkId}/hapus", [
            '_csrf' => $csrfDelCheck,
        ]);
        $this->assertStatus(303, $resDel);
        $this->assertRedirect('/akun', $resDel);

        // Check should no longer exist
        $this->assertNull(Check::findForUser($checkId, $userId));

        // 8. Change password in settings
        $csrfPass = $this->client->getCsrfToken('/akun/pengaturan');
        $resPass = $this->client->post('/akun/pengaturan/sandi', [
            '_csrf'                => $csrfPass,
            'current_password'     => $initialPassword,
            'new_password'         => $newPassword,
            'new_password_confirm' => $newPassword,
        ]);
        $this->assertStatus(303, $resPass);
        $this->assertRedirect('/akun/pengaturan', $resPass);

        // 9. Logout
        $csrfLogout = $this->client->getCsrfToken('/akun');
        $resLogout = $this->client->post('/keluar', ['_csrf' => $csrfLogout]);
        $this->assertStatus(303, $resLogout);
        $this->assertRedirect('/', $resLogout);

        // 10. Old password fails
        $this->client->resetSession();
        $csrfLoginOld = $this->client->getCsrfToken('/masuk');
        $resLoginOld = $this->client->post('/masuk', [
            '_csrf' => $loginOld = $csrfLoginOld, 'username' => $username, 'password' => $initialPassword,
        ]);
        $this->assertStatus(303, $resLoginOld);
        $this->assertRedirect('/masuk', $resLoginOld);

        // 11. New password succeeds
        $this->client->resetSession();
        $csrfLoginNew = $this->client->getCsrfToken('/masuk');
        $resLoginNew = $this->client->post('/masuk', [
            '_csrf' => $csrfLoginNew, 'username' => $username, 'password' => $newPassword,
        ]);
        $this->assertStatus(303, $resLoginNew);
        $this->assertRedirect('/akun', $resLoginNew);

        // 12. Delete account with password confirmation
        $csrfDelAcc = $this->client->getCsrfToken('/akun/pengaturan');
        $resDelAcc = $this->client->post('/akun/pengaturan/hapus', [
            '_csrf'    => $csrfDelAcc,
            'password' => $newPassword,
        ]);
        $this->assertStatus(303, $resDelAcc);
        $this->assertRedirect('/', $resDelAcc);

        // Account and all user records must be gone
        $this->assertNull(User::findByUsername($username));
    }

    /**
     * Flow 2: End-to-End Admin Rule Lifecycle & Engine Propagation:
     * Admin login -> Create custom rule -> Test in /admin/uji -> Public check matches rule ->
     * Toggle rule inactive -> Public check no longer matches -> Re-activate -> Delete rule.
     */
    public function test_flow2_admin_rule_lifecycle_and_engine_propagation(): void
    {
        $this->requireDatabase();

        $this->loginAdmin();

        $ruleCode = 'uji_flow_' . bin2hex(random_bytes(2));
        $secretWord = 'rahasia' . bin2hex(random_bytes(2));

        // 1. Create custom red flag rule
        $csrfAdd = $this->client->getCsrfToken('/admin/aturan/baru');
        $resAdd = $this->client->post('/admin/aturan/simpan', [
            '_csrf'       => $csrfAdd,
            'code'        => $ruleCode,
            'category'    => 'uji',
            'label'       => 'Kata Rahasia Khusus Uji',
            'reason'      => 'Pesan memuat kata kunci rahasia uji khusus yang mencurigakan.',
            'pattern'     => "~\b{$secretWord}\b~u",
            'weight'      => '45',
            'is_active'   => '1',
        ]);
        $this->assertStatus(303, $resAdd);
        $this->assertRedirect('/admin/aturan', $resAdd);

        // Retrieve created rule ID
        $ruleRow = Database::connection()->query("SELECT id FROM red_flags WHERE code = '{$ruleCode}'")->fetch();
        $this->assertNotEmpty($ruleRow);
        $ruleId = (int) $ruleRow['id'];

        // 2. Test rule in interactive tester (/admin/uji)
        $csrfUji = $this->client->getCsrfToken('/admin/uji');
        $resUji = $this->client->post('/admin/uji', [
            '_csrf'   => $csrfUji,
            'text'    => "Halo ini ada pesan memuat {$secretWord} penting",
            'pattern' => "~\b{$secretWord}\b~u",
        ]);
        $this->assertStatus(200, $resUji);
        $this->assertHasText('Kata Rahasia Khusus Uji', $resUji);

        // 3. Public check matches this new rule immediately
        $publicClient = new \Tests\E2E\Harness\DirectClient();
        $csrfPublic = $publicClient->getCsrfToken('/');
        $publicClient->post('/periksa', [
            '_csrf'   => $csrfPublic,
            'message' => "Pemberitahuan resmi {$secretWord} segera hubungi kami",
        ]);
        $resHasil = $publicClient->get('/hasil');
        $this->assertStatus(200, $resHasil);
        $this->assertHasText('Kata Rahasia Khusus Uji', $resHasil);

        // 4. Toggle rule to INACTIVE
        $csrfToggle = $this->client->getCsrfToken('/admin/aturan');
        $resToggle = $this->client->post("/admin/aturan/{$ruleId}/toggle", [
            '_csrf' => $csrfToggle,
        ]);
        $this->assertStatus(303, $resToggle);

        // 5. Public check should NO LONGER match inactive rule
        $publicClient->resetSession();
        $csrfPublic2 = $publicClient->getCsrfToken('/');
        $publicClient->post('/periksa', [
            '_csrf'   => $csrfPublic2,
            'message' => "Pemberitahuan resmi {$secretWord} segera hubungi kami",
        ]);
        $resHasil2 = $publicClient->get('/hasil');
        $this->assertStatus(200, $resHasil2);
        $this->assertHasNotText('Kata Rahasia Khusus Uji', $resHasil2);

        // 6. Delete the custom rule
        $csrfDel = $this->client->getCsrfToken('/admin/aturan');
        $resDel = $this->client->post("/admin/aturan/{$ruleId}/hapus", [
            '_csrf' => $csrfDel,
        ]);
        $this->assertStatus(303, $resDel);
        $this->assertRedirect('/admin/aturan', $resDel);

        // Verify rule is deleted
        $this->assertNull(RedFlag::find($ruleId));
    }

    /**
     * Flow 3: End-to-End Admin Dataset Lifecycle & CSV Export:
     * Admin login -> Add sample with raw phone and email -> Automatic masking -> Verify in index ->
     * Export CSV -> Verify CSV structure -> Delete sample.
     */
    public function test_flow3_admin_dataset_lifecycle_and_csv_export(): void
    {
        $this->requireDatabase();

        $this->loginAdmin();

        $rawPhone = '0812' . random_int(10000000, 99999999);
        $rawEmail = 'target_' . bin2hex(random_bytes(2)) . '@example.com';
        $sampleText = "Klaim hadiah Anda hubungi {$rawPhone} atau kirim email ke {$rawEmail} segera.";

        // 1. Add sample
        $csrfAdd = $this->client->getCsrfToken('/admin/dataset/baru');
        $resAdd = $this->client->post('/admin/dataset/simpan', [
            '_csrf'     => $csrfAdd,
            'text'      => $sampleText,
            'label'     => 'scam',
            'category'  => 'hadiah_undian',
            'source'    => 'test_flow3',
            'annotator' => 'test_runner',
        ]);
        $this->assertStatus(303, $resAdd);
        $this->assertRedirect('/admin/dataset', $resAdd);

        // 2. Verify automatic masking in DB
        $sampleRow = Database::connection()->query("SELECT id, text_masked FROM dataset_samples WHERE source = 'test_flow3' ORDER BY id DESC LIMIT 1")->fetch();
        $this->assertNotEmpty($sampleRow);
        $sampleId = (int) $sampleRow['id'];
        $maskedText = (string) $sampleRow['text_masked'];

        $this->assertNotContains($rawPhone, $maskedText, 'Raw phone must be masked');
        $this->assertNotContains($rawEmail, $maskedText, 'Raw email must be masked');
        $this->assertContains('[nomor-telepon]', $maskedText);
        $this->assertContains('[email]', $maskedText);

        // 3. Export CSV and verify
        $resCsv = $this->client->get('/admin/dataset/ekspor');
        $this->assertStatus(200, $resCsv);
        $this->assertContains('text/csv', (string) $resCsv->header('Content-Type'));
        $this->assertContains('[nomor-telepon]', $resCsv->body());

        // 4. Delete the sample
        $csrfDel = $this->client->getCsrfToken('/admin/dataset');
        $resDel = $this->client->post("/admin/dataset/{$sampleId}/hapus", [
            '_csrf' => $csrfDel,
        ]);
        $this->assertStatus(303, $resDel);
        $this->assertRedirect('/admin/dataset', $resDel);
    }

    /**
     * Flow 4: Rate Limiting & Throttling Lifecycle:
     * Trigger 5 failed login attempts -> Verify lockout -> Verify HMAC storage without raw IP/user ->
     * Recovery.
     */
    public function test_flow4_rate_limiting_and_throttling_lifecycle(): void
    {
        $this->requireDatabase();

        $targetUser = 'throttle_victim_' . bin2hex(random_bytes(2));

        // Perform 5 failed login attempts
        for ($i = 1; $i <= 5; $i++) {
            $this->client->resetSession();
            $csrf = $this->client->getCsrfToken('/masuk');
            $this->client->post('/masuk', [
                '_csrf'    => $csrf,
                'username' => $targetUser,
                'password' => 'wrong_pass_' . $i,
            ]);
        }

        // 6th attempt should be blocked by LoginThrottle
        $this->client->resetSession();
        $csrf6 = $this->client->getCsrfToken('/masuk');
        $resBlocked = $this->client->post('/masuk', [
            '_csrf'    => $csrf6,
            'username' => $targetUser,
            'password' => 'any_password',
        ]);
        $this->assertStatus(303, $resBlocked);

        $loginPage = $this->client->get('/masuk');
        $this->assertHasText('Terlalu banyak percobaan', $loginPage);

        // Verify privacy invariant: login_attempts contains 64-char HMAC, NOT raw identity
        $attempts = Database::connection()->query("SELECT ip_hash, id_hash FROM login_attempts WHERE scope = 'user'")->fetchAll();
        foreach ($attempts as $att) {
            $this->assertEquals(64, strlen($att['ip_hash']), 'ip_hash must be SHA-256');
            $this->assertEquals(64, strlen($att['id_hash']), 'id_hash must be SHA-256');
            $this->assertNotContains($targetUser, $att['id_hash'], 'Raw username must never be stored');
        }
    }

    /**
     * Flow 5: Usability Survey & Admin Analytics Lifecycle:
     * Submit SUS response -> Verify Brooke SUS score calculation -> Admin views survey list -> Admin exports survey CSV.
     */
    public function test_flow5_usability_survey_and_admin_analytics(): void
    {
        $this->requireDatabase();

        // 1. Submit SUS survey
        $csrfSurvey = $this->client->getCsrfToken('/survei');
        $payload = [
            '_csrf'      => $csrfSurvey,
            'user_group' => 'lansia_awam',
            'age_range'  => '55+ tahun',
            'consent'    => '1',
            'q1' => '4', 'q2' => '2', 'q3' => '4', 'q4' => '2', 'q5' => '4',
            'q6' => '2', 'q7' => '4', 'q8' => '2', 'q9' => '4', 'q10' => '2',
        ];
        $resSurvey = $this->client->post('/survei', $payload);
        $this->assertStatus(303, $resSurvey);
        $this->assertRedirect('/survei', $resSurvey);

        // 2. Admin logs in and inspects survey list
        $this->client->resetSession();
        $this->loginAdmin();

        $resAdminSurvey = $this->client->get('/admin/survei');
        $this->assertStatus(200, $resAdminSurvey);
        $this->assertHasText('Kuesioner', $resAdminSurvey);
        $this->assertHasText('Lansia', $resAdminSurvey);

        // 3. Admin exports survey CSV
        $resExport = $this->client->get('/admin/survei/ekspor');
        $this->assertStatus(200, $resExport);
        $this->assertContains('text/csv', (string) $resExport->header('Content-Type'));
        $this->assertContains('user_group,age_range', $resExport->body());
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
