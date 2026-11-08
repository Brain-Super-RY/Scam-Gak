<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Models\LoginThrottle;
use App\Models\SusResponse;

/** Kuesioner System Usability Scale (SUS) untuk responden penelitian. */
final class SurveyController extends Controller
{
    public function show(): void
    {
        $this->requireDb();
        $doneScore = $_SESSION['sus_last_score'] ?? null;
        unset($_SESSION['sus_last_score']);

        View::render('survey', [
            'title'     => 'Kuesioner Kemudahan Penggunaan (SUS)',
            'values'    => $this->defaultValues(),
            'errors'    => [],
            'doneScore' => $doneScore,
        ]);
    }

    public function store(): void
    {
        $this->requireDb();
        $this->guardPost('/survei');

        if (LoginThrottle::tooMany('survey', session_id())) {
            flash_set('error', 'Terlalu banyak pengiriman kuesioner dalam waktu singkat. Silakan coba lagi nanti.');
            View::redirect('/survei');
        }

        $d = $this->input();
        $errors = SusResponse::validate($d);
        if ($errors) {
            http_response_code(422);
            View::render('survey', [
                'title'     => 'Kuesioner Kemudahan Penggunaan (SUS)',
                'values'    => $d,
                'errors'    => $errors,
                'doneScore' => null,
            ]);
            return;
        }

        $score = SusResponse::create($d);
        LoginThrottle::fail('survey', session_id());
        $_SESSION['sus_last_score'] = $score;
        flash_set('ok', 'Terima kasih! Jawaban kuesionermu sudah tersimpan.');
        View::redirect('/survei');
    }

    /** @return array<string, mixed> */
    private function defaultValues(): array
    {
        $answers = [];
        for ($i = 1; $i <= 10; $i++) {
            $answers[$i] = 0;
        }
        return [
            'user_group' => '',
            'age_range'  => '',
            'answers'    => $answers,
            'consent'    => false,
        ];
    }

    /** @return array<string, mixed> */
    private function input(): array
    {
        $answers = [];
        for ($i = 1; $i <= 10; $i++) {
            $answers[$i] = (int) ($_POST['q' . $i] ?? 0);
        }
        return [
            'user_group' => $this->text('user_group', 30),
            'age_range'  => $this->text('age_range', 20),
            'answers'    => $answers,
            'consent'    => ($_POST['consent'] ?? '') === '1',
        ];
    }
}
