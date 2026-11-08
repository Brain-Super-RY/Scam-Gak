<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $data['appName'] = config('app')['name'];
        extract($data, EXTR_SKIP);

        ob_start();
        require BASE_PATH . '/app/views/' . $view . '.php';
        $content = (string) ob_get_clean();

        require BASE_PATH . '/app/views/' . $layout . '.php';
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
