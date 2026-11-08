<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<string, array{0:class-string,1:string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    /** @param array{0:class-string,1:string} $handler */
    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    /** @param array{0:class-string,1:string} $handler */
    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    /** Path boleh memuat placeholder numerik, mis. /admin/aturan/{id}/ubah (dikirim sebagai int ke handler). */
    public function dispatch(string $method, string $uriPath): void
    {
        $path = '/' . trim($uriPath, '/');
        $handler = $this->routes[$method][$path] ?? null;
        $params = [];

        if ($handler === null) {
            foreach ($this->routes[$method] ?? [] as $pattern => $candidate) {
                if (!str_contains($pattern, '{')) {
                    continue;
                }
                $regex = '~^' . preg_replace('~\{\w+\}~', '(\d+)', $pattern) . '$~';
                if (preg_match($regex, $path, $m) === 1) {
                    array_shift($m);
                    $handler = $candidate;
                    $params = array_map('intval', $m);
                    break;
                }
            }
        }

        if ($handler === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Halaman tidak ditemukan']);
            return;
        }

        [$class, $action] = $handler;
        (new $class())->$action(...$params);
    }
}
