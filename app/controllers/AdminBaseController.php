<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Helpers\Auth;

/**
 * Dasar semua controller admin. Konstruktor memaksa DB aktif dan admin sudah masuk,
 * jadi tidak ada halaman admin yang bisa lupa dilindungi.
 */
abstract class AdminBaseController extends Controller
{
    /** @var array<string, mixed> */
    protected array $admin = [];

    public function __construct()
    {
        $this->requireDb();
        $this->admin = Auth::requireAdmin();
    }

    /** @param array<string, mixed> $data */
    protected function render(string $view, array $data = []): void
    {
        View::render($view, $data + ['admin' => $this->admin], 'admin/layout');
    }
}
