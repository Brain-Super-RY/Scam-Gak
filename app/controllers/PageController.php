<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class PageController
{
    public function guide(): void
    {
        View::render('guide', ['title' => 'Saya sudah tertipu, harus apa?']);
    }

    public function about(): void
    {
        View::render('about', [
            'title'     => 'Tentang',
            'dbEnabled' => config('app')['db_enabled'],
        ]);
    }
}
