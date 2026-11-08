<?php

declare(strict_types=1);

return [
    'name'          => env('APP_NAME', 'Scam Gak?'),
    'max_input'     => (int) env('MAX_INPUT_LENGTH', '2000'),
    'db_enabled'    => filter_var(env('DB_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN),

    // Konfigurasi Persembunyian & Gerbang Rahasia Panel Admin (Stealth Mode)
    'admin_path'     => env('ADMIN_PATH', 'admin'),
    'admin_gate_key' => env('ADMIN_GATE_KEY', 'scamgak_secret_gate_2026'),

    // Ambang skor (0-100). Perlu dikalibrasi memakai dataset (lihat docs/PRD.md bagian 8).
    'threshold_warn'   => 30,
    'threshold_danger' => 60,

    // Teks level hasil. Jangan pernah memakai label "Aman".
    'levels' => [
        'low' => [
            'label'   => 'Belum ditemukan tanda scam',
            'icon'    => 'check',
            'summary' => 'Pesan ini belum menunjukkan pola scam yang kami kenali. Itu bukan jaminan, jadi tetap berhati-hati.',
            'steps'   => [
                'Tetap jangan bagikan kode OTP, PIN, atau password kepada siapa pun.',
                'Kalau ada yang meminta uang atau data, verifikasi lewat nomor atau situs resmi yang kamu cari sendiri.',
                'Masih ragu? Tempel pesan lain di sini.',
            ],
        ],
        'medium' => [
            'label'   => 'Waspada',
            'icon'    => 'warning',
            'summary' => 'Ada beberapa tanda yang biasa muncul di pesan scam. Verifikasi dulu sebelum bertindak.',
            'steps'   => [
                'Jangan buru-buru membalas, transfer, atau klik tautan di pesan ini.',
                'Hubungi pihak yang dicatut lewat kanal resmi (aplikasi atau situs resmi), bukan lewat nomor di pesan.',
                'Tanyakan ke keluarga atau teman sebelum mengambil keputusan.',
            ],
        ],
        'high' => [
            'label'   => 'Kemungkinan scam',
            'icon'    => 'cross',
            'summary' => 'Pesan ini punya banyak tanda khas scam. Sebaiknya jangan ikuti permintaannya.',
            'steps'   => [
                'Jangan transfer uang, klik tautan, atau pasang aplikasi dari pesan ini.',
                'Jangan bagikan kode OTP, PIN, password, atau foto KTP dan selfie.',
                'Blokir pengirim dan simpan bukti (tangkapan layar).',
                'Sudah terlanjur? Buka halaman panduan dan segera hubungi bank kamu.',
            ],
        ],
    ],
];
