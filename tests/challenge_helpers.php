<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/bootstrap.php';

use App\Core\Database;
use App\Helpers\Auth;
use App\Models\Admin;

$pdo = Database::connection();
$action = $argv[1] ?? 'list_admins';

switch ($action) {
    case 'list_admins':
        $rows = $pdo->query('SELECT id, username, password_hash FROM admins')->fetchAll();
        foreach ($rows as $r) {
            echo "ID: {$r['id']}, User: {$r['username']}, Hash: " . substr($r['password_hash'], 0, 15) . "...\n";
            echo "Verify Admin@ScamGak2026!: " . (password_verify('Admin@ScamGak2026!', $r['password_hash']) ? 'YES' : 'NO') . "\n";
        }
        break;

    case 'export_dataset':
        Auth::login('admin', 1);
        (new \App\Controllers\AdminDatasetController())->export();
        break;

    case 'export_survey':
        Auth::login('admin', 1);
        (new \App\Controllers\AdminSurveyController())->export();
        break;

    case 'export_check':
        Auth::login('admin', 1);
        (new \App\Controllers\AdminCheckController())->export();
        break;
}
