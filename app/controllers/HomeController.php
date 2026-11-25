<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\Stats;

final class HomeController
{
    public function index(): void
    {
        $oldMessage = isset($_SESSION['old_message']) && is_string($_SESSION['old_message'])
            ? $_SESSION['old_message']
            : '';
        unset($_SESSION['old_message']);

        View::render('home', [
            'title'      => 'Ini scam gak?',
            'maxInput'   => config('app')['max_input'],
            'dbEnabled'  => config('app')['db_enabled'],
            'oldMessage' => $oldMessage,
            'stats'      => Stats::publicSummary(),
        ]);
    }
}
