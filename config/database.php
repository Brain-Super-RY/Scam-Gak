<?php

declare(strict_types=1);

return [
    'driver'     => env('DB_DRIVER', 'mysql'),
    'host'       => env('DB_HOST', '127.0.0.1'),
    'port'       => env('DB_PORT', '3306'),
    'name'       => env('DB_NAME', 'scamgak'),
    'user'       => env('DB_USER', 'root'),
    'pass'       => env('DB_PASS', ''),
    'charset'    => 'utf8mb4',
    'sslmode'    => env('DB_SSLMODE', 'require'),

    // Database online (TiDB Cloud, Aiven, Supabase, dsb.) umumnya mewajibkan TLS.
    'ssl'        => filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN),
    'ssl_ca'     => (string) env('DB_SSL_CA', ''),     // kosong = pakai CA bawaan sistem
    'ssl_verify' => filter_var(env('DB_SSL_VERIFY', 'true'), FILTER_VALIDATE_BOOLEAN),
    'timeout'    => (int) env('DB_TIMEOUT', '10'),     // detik (koneksi jarak jauh bisa lebih lambat)
];
