<?php

declare(strict_types=1);

/**
 * Konfigurasi Pohon Keputusan (Decision Tree) Asisten Panduan Darurat Scam Gak?
 *
 * Struktur deklaratif multi-cabang untuk menangani situasi kritis:
 * - Transfer dana ke penipu (Call center bank & IASC OJK 157)
 * - Pemasangan file .APK berbahaya (Pemutusan jaringan, uninstall, perlindungan m-banking)
 * - Kebocoran kode OTP / PIN (Pencabutan sesi, reset keamanan akun)
 * - Edukasi & navigasi modus penipuan populer
 *
 * Invarian: Dilarang menggunakan kata garansi "Aman" yang overpromising.
 */

return [
    // -------------------------------------------------------------------------
    // Node Utama / Beranda Asisten
    // -------------------------------------------------------------------------
    'root' => [
        'id'           => 'root',
        'title'        => 'Asisten Panduan Darurat',
        'badge'        => 'Navigasi Darurat',
        'bot_messages' => [
            'Halo! Saya Asisten Panduan Tanggap Darurat Scam Gak?.',
            'Jika Anda baru saja mengalami insiden mencurigakan atau menjadi korban kejahatan digital, ceritakan kondisi yang sedang Anda alami agar kami dapat memberikan instruksi penyelamatan tercepat:',
        ],
        'options'      => [
            [
                'id'    => 'trf_emergency',
                'label' => 'Saya baru saja mentransfer uang ke penipu',
                'desc'  => 'Waktu emas < 24 jam untuk pemblokiran rekening tujuan transfer.',
                'icon'  => 'credit-card',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'apk_emergency',
                'label' => 'Saya mengunduh/memasang file .APK mencurigakan',
                'desc'  => 'Undangan pernikahan, resi kurir, atau surat tilang palsu.',
                'icon'  => 'file',
                'next'  => 'apk_emergency',
            ],
            [
                'id'    => 'otp_emergency',
                'label' => 'Saya terlanjur memberikan kode OTP / PIN',
                'desc'  => 'Pencegahan pengambilalihan akun m-banking, e-wallet, atau WhatsApp.',
                'icon'  => 'lock',
                'next'  => 'otp_emergency',
            ],
            [
                'id'    => 'modus_menu',
                'label' => 'Saya ingin tanya tentang modus penipuan tertentu',
                'desc'  => 'Ciri-ciri khas, pola manipulasi, dan langkah antisipasi.',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
        ],
    ],

    // -------------------------------------------------------------------------
    // Cabang 1: Darurat Transfer Uang
    // -------------------------------------------------------------------------
    'trf_emergency' => [
        'id'           => 'trf_emergency',
        'title'        => 'Darurat: Uang Terlanjur Ditransfer',
        'badge'        => 'Tindakan Kritis 24 Jam',
        'bot_messages' => [
            'Tindakan paling menentukan saat ini adalah **segera menghubungi call center resmi bank pengirim dan bank tujuan** sebelum pelaku sempat menarik tunai saldo kejahatan.',
            'Berdasarkan protokol Satgas PASTI dan IASC OJK, pelaporan dalam 24 jam pertama memberikan peluang terbesar untuk menahan dan membekukan dana di rekening penampung.',
            'Pilih bank atau penyedia yang Anda gunakan untuk transaksi tersebut:',
        ],
        'options'      => [
            [
                'id'    => 'trf_bca',
                'label' => 'Bank BCA (Halo BCA: 1500888)',
                'desc'  => 'Telepon Halo BCA 1500888 atau via aplikasi haloBCA.',
                'icon'  => 'credit-card',
                'next'  => 'trf_bca',
            ],
            [
                'id'    => 'trf_mandiri',
                'label' => 'Bank Mandiri (Mandiri Call: 14000)',
                'desc'  => 'Hubungi Mandiri Call 14000 segera.',
                'icon'  => 'credit-card',
                'next'  => 'trf_mandiri',
            ],
            [
                'id'    => 'trf_bri',
                'label' => 'Bank BRI (Contact BRI: 1500017)',
                'desc'  => 'Telepon Contact BRI 1500017 atau Sabrina WhatsApp.',
                'icon'  => 'credit-card',
                'next'  => 'trf_bri',
            ],
            [
                'id'    => 'trf_bni',
                'label' => 'Bank BNI (BNI Call: 1500046)',
                'desc'  => 'Hubungi BNI Call 1500046 layanan 24 jam.',
                'icon'  => 'credit-card',
                'next'  => 'trf_bni',
            ],
            [
                'id'    => 'trf_bsi',
                'label' => 'Bank Syariah Indonesia (BSI Call: 14040)',
                'desc'  => 'Telepon BSI Call 14040 untuk pemblokiran darurat.',
                'icon'  => 'credit-card',
                'next'  => 'trf_bsi',
            ],
            [
                'id'    => 'trf_other',
                'label' => 'Bank Lainnya / E-Wallet (GoPay, OVO, DANA, dll)',
                'desc'  => 'Daftar nomor kontak resmi bank lain dan dompet digital.',
                'icon'  => 'credit-card',
                'next'  => 'trf_other',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'desc'  => 'Pilih kondisi darurat lain.',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Detail Bank BCA
    'trf_bca' => [
        'id'           => 'trf_bca',
        'title'        => 'Langkah Darurat Transfer — Bank BCA',
        'badge'        => 'Panduan Resmi BCA',
        'bot_messages' => [
            'Segera hubungi **Halo BCA di 1500888** (atau gunakan fitur telepon VoIP bebas pulsa di aplikasi **haloBCA**).',
            'Sampaikan bahwa Anda baru saja menjadi korban penipuan dan minta bantuan untuk pembuatan tiket laporan penipuan serta koordinasi pemblokiran rekening tujuan transfer.',
            'Lanjutkan pelaporan ke **IASC OJK Kontak 157** dan portal **CekRekening.id** agar nomor rekening penipu masuk daftar hitam perbankan nasional.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Cepat & Laporan Darurat BCA',
            'contacts' => [
                [
                    'label' => 'Halo BCA (Resmi 24 Jam)',
                    'value' => '1500888',
                    'href'  => 'tel:1500888',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'IASC OJK (Telepon 157 Bebas Pulsa)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Pastikan bukti mutasi transaksi dan riwayat percakapan tidak dihapus.',
        ],
        'steps'        => [
            '1. Telepon Halo BCA (1500888) segera. Catat nomor laporan / tiket pengaduan yang diberikan petugas.',
            '2. Amankan bukti transfer, mutasi rekening, nomor rekening pelaku, dan tangkapan layar percakapan.',
            '3. Laporkan nomor rekening pelaku ke Satgas PASTI OJK (157) dan situs CekRekening.id Komdigi.',
            '4. Buat Surat Tanda Penerimaan Laporan (STPL) di kantor kepolisian setempat sebagai syarat verifikasi bank.',
        ],
        'options'      => [
            [
                'id'    => 'back_trf',
                'label' => 'Pilih Bank Lain',
                'icon'  => 'arrow-left',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Detail Bank Mandiri
    'trf_mandiri' => [
        'id'           => 'trf_mandiri',
        'title'        => 'Langkah Darurat Transfer — Bank Mandiri',
        'badge'        => 'Panduan Resmi Mandiri',
        'bot_messages' => [
            'Segera hubungi **Mandiri Call di 14000** (atau +6221-5299-7777 jika dari luar negeri).',
            'Laporkan detail transaksi yang baru dilakukan: jam, nominal, nomor rekening sumber, dan nomor rekening penerima.',
            'Minta petugas membukukan laporan penipuan transaksi dan mengirimkan permintaan blokir rekening tujuan.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Cepat & Laporan Darurat Mandiri',
            'contacts' => [
                [
                    'label' => 'Mandiri Call (24 Jam)',
                    'value' => '14000',
                    'href'  => 'tel:14000',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'IASC OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Simpan nomor tiket laporan Mandiri Call untuk rujukan ke kepolisian.',
        ],
        'steps'        => [
            '1. Telepon Mandiri Call (14000) dan laporkan transaksi penipuan untuk penguncian data.',
            '2. Ekspor bukti mutasi dari aplikasi Livin\' by Mandiri dan tangkapan layar percakapan.',
            '3. Masukkan laporan rekening penipu ke CekRekening.id dan Kontak OJK 157.',
            '4. Datangi kantor polisi terdekat untuk membuat laporan polisi (STPL).',
        ],
        'options'      => [
            [
                'id'    => 'back_trf',
                'label' => 'Pilih Bank Lain',
                'icon'  => 'arrow-left',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Detail Bank BRI
    'trf_bri' => [
        'id'           => 'trf_bri',
        'title'        => 'Langkah Darurat Transfer — Bank BRI',
        'badge'        => 'Panduan Resmi BRI',
        'bot_messages' => [
            'Segera hubungi **Contact BRI di 1500017** atau gunakan saluran darurat di aplikasi BRImo.',
            'Laporkan kronologi penipuan secara runtut: waktu transaksi, nomor kartu/rekening BRI Anda, serta nomor rekening dan nama pemilik bank tujuan.',
            'Segera minta penguncian akun jika penipu berpotensi mengetahui kredensial akses BRImo Anda.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Cepat & Laporan Darurat BRI',
            'contacts' => [
                [
                    'label' => 'Contact BRI (24 Jam)',
                    'value' => '1500017',
                    'href'  => 'tel:1500017',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'IASC OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Petugas BRI resmi tidak pernah menanyakan PIN atau password perbankan Anda.',
        ],
        'steps'        => [
            '1. Telepon Contact BRI (1500017) secepatnya untuk registrasi laporan insiden fraud.',
            '2. Unduh resi transaksi resmi dari mutasi BRImo.',
            '3. Laporkan nomor rekening pelaku ke CekRekening.id dan Satgas PASTI OJK 157.',
            '4. Urus Surat Tanda Penerimaan Laporan (STPL) di kepolisian untuk tindak lanjut bank.',
        ],
        'options'      => [
            [
                'id'    => 'back_trf',
                'label' => 'Pilih Bank Lain',
                'icon'  => 'arrow-left',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Detail Bank BNI
    'trf_bni' => [
        'id'           => 'trf_bni',
        'title'        => 'Langkah Darurat Transfer — Bank BNI',
        'badge'        => 'Panduan Resmi BNI',
        'bot_messages' => [
            'Segera hubungi **BNI Call di 1500046** (atau +6221-1500046 dari ponsel/luar negeri).',
            'Informasikan bahwa ada transaksi mencurigakan ke rekening penipu dan ajukan pemblokiran rekening penerima.',
            'Petugas akan memverifikasi identitas Anda dan mencatatkan tiket investigasi transaksi.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Cepat & Laporan Darurat BNI',
            'contacts' => [
                [
                    'label' => 'BNI Call (24 Jam)',
                    'value' => '1500046',
                    'href'  => 'tel:1500046',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'IASC OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'BNI tidak pernah meminta kode aktivasi atau OTP melalui telepon.',
        ],
        'steps'        => [
            '1. Telepon BNI Call (1500046) untuk membekukan tindak lanjut transaksi.',
            '2. Simpan resi transaksi BNI Mobile Banking dan tangkapan layar nomor kontak penipu.',
            '3. Daftarkan nomor rekening pelaku ke CekRekening.id dan Satgas OJK 157.',
            '4. Lengkapi laporan kepolisian (STPL) sebagai dokumen wajib pelaporan lanjutan.',
        ],
        'options'      => [
            [
                'id'    => 'back_trf',
                'label' => 'Pilih Bank Lain',
                'icon'  => 'arrow-left',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Detail Bank BSI
    'trf_bsi' => [
        'id'           => 'trf_bsi',
        'title'        => 'Langkah Darurat Transfer — Bank Syariah Indonesia (BSI)',
        'badge'        => 'Panduan Resmi BSI',
        'bot_messages' => [
            'Segera hubungi **BSI Call di 14040** untuk melaporkan insiden penipuan perbankan.',
            'Siapkan data kronologi penipuan, nomor rekening sumber BSI, serta nama bank dan nomor rekening penerima.',
            'Minta petugas mencatat permohonan blokir rekening penerima dan nomor referensi aduan.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Cepat & Laporan Darurat BSI',
            'contacts' => [
                [
                    'label' => 'BSI Call (24 Jam)',
                    'value' => '14040',
                    'href'  => 'tel:14040',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'IASC OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Jaga kerahasiaan kata sandi BSI Mobile dari siapa pun.',
        ],
        'steps'        => [
            '1. Telepon BSI Call (14040) segera dan catat nomor pengaduan nasabah.',
            '2. Simpan struk digital mutasi dari BSI Mobile dan tangkapan layar obrolan.',
            '3. Laporkan nomor rekening penipu ke portal CekRekening.id dan Kontak OJK 157.',
            '4. Urus surat laporan polisi di kantor Polsek/Polres terdekat.',
        ],
        'options'      => [
            [
                'id'    => 'back_trf',
                'label' => 'Pilih Bank Lain',
                'icon'  => 'arrow-left',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Detail Bank Lainnya / E-Wallet
    'trf_other' => [
        'id'           => 'trf_other',
        'title'        => 'Langkah Darurat Transfer — Bank Lainnya & E-Wallet',
        'badge'        => 'Panduan Dompet Digital & Bank Lain',
        'bot_messages' => [
            'Jika Anda mentransfer melalui bank lain atau dompet digital (E-Wallet), segera hubungi customer service resmi masing-masing penyedia:',
            '• **CIMB Niaga**: 14041 | **Permata**: 1500111 | **Danamon**: 1500090 | **BTN**: 1500286',
            '• **GoPay**: 1500729 atau pusat bantuan aplikasi Gojek',
            '• **OVO**: 1500696 atau cs@ovo.id',
            '• **DANA**: 1500445 atau help@dana.id',
            '• **ShopeePay**: 021-39500300 atau live chat aplikasi Shopee',
            'Laporkan juga rekening tujuan ke Satgas PASTI IASC OJK 157 dan portal CekRekening.id.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Satgas OJK & Portal Lapor Nasional',
            'contacts' => [
                [
                    'label' => 'IASC OJK (Telepon 157 Bebas Pulsa)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas PASTI OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'Portal Lapor CekRekening.id',
                    'value' => 'https://cekrekening.id',
                    'href'  => 'https://cekrekening.id',
                    'type'  => 'link',
                ],
            ],
            'note'     => 'Pastikan bukti nomor transfer, ID transaksi e-wallet, dan riwayat chat tersimpan utuh.',
        ],
        'steps'        => [
            '1. Hubungi CS bank atau e-wallet terkait dan minta pembekuan transaksi penipuan.',
            '2. Simpan tangkapan layar bukti transfer, ID transaksi, serta percakapan dengan pelaku.',
            '3. Laporkan nomor rekening / nomor e-wallet pelaku ke CekRekening.id dan Kontak OJK 157.',
            '4. Urus Surat Tanda Penerimaan Laporan (STPL) di kepolisian setempat.',
        ],
        'options'      => [
            [
                'id'    => 'back_trf',
                'label' => 'Pilih Bank Lain',
                'icon'  => 'arrow-left',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // -------------------------------------------------------------------------
    // Cabang 2: Darurat File .APK Mencurigakan
    // -------------------------------------------------------------------------
    'apk_emergency' => [
        'id'           => 'apk_emergency',
        'title'        => 'Darurat: Mengunduh / Memasang File .APK',
        'badge'        => 'Darurat Malware Android',
        'bot_messages' => [
            'File .APK mencurigakan (seperti berkas undangan pernikahan, foto paket kurir, surat tilang ETLE) berisi spyware yang dirancang untuk **mencuri SMS OTP dan menguras saldo perbankan** tanpa pemberitahuan.',
            'Lakukan 3 tindakan penyelamatan berikut secara berurutan sekarang juga:',
        ],
        'steps'        => [
            '1. Nyalakan Mode Pesawat (Airplane Mode) secepatnya untuk memutus koneksi internet dan jaringan seluler seketika, sehingga malware tidak bisa mengirimkan data SMS/OTP Anda ke server penipu.',
            '2. Buka Pengaturan HP -> Aplikasi -> Cari aplikasi yang baru saja dipasang -> Hapus (Uninstall). Jika tombol hapus nonaktif, buka Pengaturan -> Keamanan -> Admin Perangkat (Device Admin) dan cabut izin aplikasi tersebut terlebih dahulu.',
            '3. Gunakan perangkat atau ponsel lain yang bersih untuk segera mengganti PIN/password m-banking, email, dan hubungi pihak bank untuk memblokir sementara akses perbankan digital.',
        ],
        'action_card'  => [
            'title'    => 'Tindakan Penghentian Akses Cepat',
            'contacts' => [
                [
                    'label' => 'Hubungi Call Center Bank Anda',
                    'value' => 'Pilih Bank di Menu Transfer',
                    'href'  => '/asisten?node=trf_emergency',
                    'type'  => 'link',
                ],
                [
                    'label' => 'Satgas PASTI OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Kontak OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
            ],
            'note'     => 'Jangan matikan Mode Pesawat sebelum aplikasi berbahaya benar-benar terhapus.',
        ],
        'options'      => [
            [
                'id'    => 'to_trf',
                'label' => 'Hubungi Call Center Bank',
                'desc'  => 'Ajukan pemblokiran sementara layanan m-banking.',
                'icon'  => 'phone',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_otp',
                'label' => 'Kode OTP / PIN Terlanjur Bocor',
                'desc'  => 'Langkah penghentian sesi akun jika SMS sempat terbaca.',
                'icon'  => 'lock',
                'next'  => 'otp_emergency',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'desc'  => 'Pilih kondisi darurat lain.',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // -------------------------------------------------------------------------
    // Cabang 3: Darurat Kode OTP / PIN Bocor
    // -------------------------------------------------------------------------
    'otp_emergency' => [
        'id'           => 'otp_emergency',
        'title'        => 'Darurat: Kode OTP / PIN Terlanjur Diberikan',
        'badge'        => 'Pencegahan Pengambilalihan Akun',
        'bot_messages' => [
            'Jika Anda terlanjur membagikan kode OTP atau PIN kepada orang lain, penipu kemungkinan sedang berusaha mengambil alih akun m-banking, dompet digital, WhatsApp, atau email Anda.',
            'Lakukan 3 tindakan penghentian akses berikut secepat mungkin:',
        ],
        'steps'        => [
            '1. Segera ubah PIN atau kata sandi utama akun yang terdampak (aplikasi m-banking, akun e-wallet, email, atau sosial media).',
            '2. Buka menu Pengaturan Keamanan pada aplikasi terkait -> Pilih "Keluar dari semua perangkat lain" (Log out other sessions) agar sesi penipu terputus seketika.',
            '3. Hubungi Customer Service resmi penyedia layanan atau bank Anda untuk meminta pembekuan akun atau kartu debit/kredit sementara waktu sebelum penipu sempat menyalahgunakannya.',
        ],
        'action_card'  => [
            'title'    => 'Kontak Darurat Pembekuan Akun',
            'contacts' => [
                [
                    'label' => 'Pilih Bank untuk Blokir Rekening',
                    'value' => 'Daftar Call Center Bank',
                    'href'  => '/asisten?node=trf_emergency',
                    'type'  => 'link',
                ],
                [
                    'label' => 'IASC OJK (Telepon 157)',
                    'value' => '157',
                    'href'  => 'tel:157',
                    'type'  => 'tel',
                ],
                [
                    'label' => 'WhatsApp Resmi Satgas OJK',
                    'value' => '081-157-157-157',
                    'href'  => 'tel:081157157157',
                    'type'  => 'tel',
                ],
            ],
            'note'     => 'Karyawan bank atau penyedia resmi tidak pernah meminta kode OTP untuk alasan apa pun.',
        ],
        'options'      => [
            [
                'id'    => 'to_trf',
                'label' => 'Daftar Kontak Call Center Bank',
                'desc'  => 'Hubungi bank penerbit kartu/rekening Anda.',
                'icon'  => 'phone',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus',
                'label' => 'Tanya Modus Penipuan Lain',
                'desc'  => 'Kenali modus lain yang sering beredar.',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'desc'  => 'Pilih kondisi darurat lain.',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // -------------------------------------------------------------------------
    // Cabang 4: Menu Modus Penipuan Populer
    // -------------------------------------------------------------------------
    'modus_menu' => [
        'id'           => 'modus_menu',
        'title'        => 'Pusat Informasi & Ciri Modus Penipuan',
        'badge'        => 'Katalog Modus',
        'bot_messages' => [
            'Penipu kerap memanfaatkan kepanikan, rasa tergiur hadiah, atau rasa takut terhadap aparat.',
            'Pilih jenis modus penipuan yang ingin Anda kenali ciri-ciri khas dan langkah antisipasinya:',
        ],
        'options'      => [
            [
                'id'    => 'modus_undian',
                'label' => 'Undian / Hadiah Palsu',
                'desc'  => 'Pengumuman menang undian dengan syarat bayar pajak/ongkir di awal.',
                'icon'  => 'gift',
                'next'  => 'modus_undian',
            ],
            [
                'id'    => 'modus_kurir',
                'label' => 'Kurir Paket / Resi Palsu (.APK)',
                'desc'  => 'Kirim file berkedok foto paket/resi berformat .apk lewat WhatsApp.',
                'icon'  => 'package',
                'next'  => 'modus_kurir',
            ],
            [
                'id'    => 'modus_like',
                'label' => 'Kerja Freelance Like Video / Tugas Berbayar',
                'desc'  => 'Tugas like video/rating produk, komisi kecil lalu diminta deposit besar.',
                'icon'  => 'briefcase',
                'next'  => 'modus_like',
            ],
            [
                'id'    => 'modus_aparat',
                'label' => 'Telepon Aparat / Surat Tilang Elektronik',
                'desc'  => 'Ancaman pidana, kurir narkoba, atau surat tilang palsu via APK.',
                'icon'  => 'shield',
                'next'  => 'modus_aparat',
            ],
            [
                'id'    => 'modus_salah_transfer',
                'label' => 'Salah Transfer Saldo / Pinjol Ilegal',
                'desc'  => 'Dana masuk tiba-tiba lalu diteror pinjaman berbunga tinggi.',
                'icon'  => 'credit-card',
                'next'  => 'modus_salah_transfer',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'desc'  => 'Pilih kondisi darurat lain.',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Modus 1: Hadiah Palsu
    'modus_undian' => [
        'id'           => 'modus_undian',
        'title'        => 'Modus Undian & Hadiah Palsu',
        'badge'        => 'Edukasi Modus',
        'bot_messages' => [
            '**Ciri Khas:** Pelaku menghubungi via WhatsApp atau SMS mengatasnamakan bank, operator seluler, e-commerce, atau perusahaan besar, menyatakan nomor Anda terpilih sebagai pemenang hadiah ratusan juta rupiah atau kendaraan bermotor.',
            '**Pola Manipulasi:** Korban diminta mentransfer biaya administrasi, ongkos kirim hadiah, atau pajak pemenang sebelum hadiah dicairkan.',
            '**Langkah Perlindungan:** Perusahaan dan instansi resmi **tidak pernah memungut biaya transfer hadiah** dari rekening pribadi pemenang. Pajak undian resmi dipotong langsung dari nilai hadiah atau ditanggung penyelenggara. Abaikan pesan tersebut.',
        ],
        'options'      => [
            [
                'id'    => 'to_modus_menu',
                'label' => 'Lihat Modus Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Modus 2: Kurir Paket / Resi Palsu
    'modus_kurir' => [
        'id'           => 'modus_kurir',
        'title'        => 'Modus Kurir Paket Palsu (.APK)',
        'badge'        => 'Edukasi Modus',
        'bot_messages' => [
            '**Ciri Khas:** Pelaku menyamar sebagai kurir ekspedisi (J&T, SiCepat, POS, JNE) dan mengirimkan file dengan ekstensi `.apk` berkedok "Lihat Foto Paket" atau "Cek Resi Pengiriman" lewat WhatsApp.',
            '**Pola Manipulasi:** Jika file diunduh dan dipasang di ponsel Android, aplikasi spyware akan membaca dan meneruskan semua SMS kode OTP perbankan kepada pelaku tanpa disadari pemilik ponsel.',
            '**Langkah Perlindungan:** Kurir resmi tidak pernah mengirimkan file aplikasi untuk mengecek paket. Cek nomor resi Anda secara mandiri hanya melalui aplikasi atau situs resmi ekspedisi.',
        ],
        'options'      => [
            [
                'id'    => 'to_apk',
                'label' => 'Saya Terlanjur Pasang File APK Ini',
                'icon'  => 'file',
                'next'  => 'apk_emergency',
            ],
            [
                'id'    => 'to_modus_menu',
                'label' => 'Lihat Modus Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Modus 3: Like & Subscribe / Tugas Berbayar
    'modus_like' => [
        'id'           => 'modus_like',
        'title'        => 'Modus Tugas Freelance / Like Video Berbayar',
        'badge'        => 'Edukasi Modus',
        'bot_messages' => [
            '**Ciri Khas:** Tawaran pekerjaan sampingan paruh waktu yang sangat mudah (like video YouTube/TikTok, memberi ulasan bintang 5 produk toko online) dengan imbalan puluhan ribu rupiah.',
            '**Pola Manipulasi:** Di awal, komisi kecil benar-benar ditransfer untuk membangun kepercayaan. Setelah itu korban dimasukkan ke grup Telegram dan diminta deposit modal dalam jumlah jutaan hingga puluhan juta dengan janji keuntungan 30%-100% yang berujung saldo tidak bisa ditarik.',
            '**Langkah Perlindungan:** Hindari tawaran kerja yang mewajibkan Anda menyetorkan deposit modal terlebih dahulu. Pekerjaan resmi memberikan kompensasi kepada pekerja, bukan meminta uang dari pekerja.',
        ],
        'options'      => [
            [
                'id'    => 'to_trf',
                'label' => 'Saya Terlanjur Transfer Uang Deposit',
                'icon'  => 'credit-card',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus_menu',
                'label' => 'Lihat Modus Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Modus 4: Telepon Aparat / Tilang ETLE
    'modus_aparat' => [
        'id'           => 'modus_aparat',
        'title'        => 'Modus Telepon Aparat & Surat Tilang Palsu',
        'badge'        => 'Edukasi Modus',
        'bot_messages' => [
            '**Ciri Khas:** Pelaku menyamar sebagai aparat kepolisian, kejaksaan, bea cukai, atau petugas pajak. Korban dituduh terlibat tindak pidana pencucian uang, penyelundupan paket narkoba, atau menerima file `.apk` berkedok "Surat Tilang ETLE".',
            '**Pola Manipulasi:** Pelaku mengancam akan menjemput paksa korban atau menyita rekening kecuali korban mentransfer "dana jaminan" ke rekening tertentu atau memasang aplikasi tilang.',
            '**Langkah Perlindungan:** Instansi penegak hukum dan kepolisian tidak pernah memanggil tersangka/saksi lewat WhatsApp atau meminta uang jaminan melalui rekening perorangan. Tutup telepon dan laporkan nomor tersebut.',
        ],
        'options'      => [
            [
                'id'    => 'to_apk',
                'label' => 'Saya Terlanjur Pasang File Tilang APK',
                'icon'  => 'file',
                'next'  => 'apk_emergency',
            ],
            [
                'id'    => 'to_modus_menu',
                'label' => 'Lihat Modus Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],

    // Modus 5: Salah Transfer / Pinjol Ilegal
    'modus_salah_transfer' => [
        'id'           => 'modus_salah_transfer',
        'title'        => 'Modus Salah Transfer & Pinjol Ilegal',
        'badge'        => 'Edukasi Modus',
        'bot_messages' => [
            '**Ciri Khas:** Tiba-tiba ada dana masuk ke rekening Anda tanpa kejelasan asal-usulnya. Beberapa saat kemudian, Anda dihubungi pihak pinjaman online ilegal yang menagih pokok pinjaman dan bunga mencekik.',
            '**Pola Manipulasi:** Pelaku sengaja mentransfer dana untuk menjebak korban agar mengakui pinjaman berbunga tinggi yang tidak pernah diajukan sebelumnya.',
            '**Langkah Perlindungan:** Jangan pernah menggunakan atau menarik uang yang masuk tiba-tiba tersebut. Segera hubungi bank Anda untuk melaporkan ada dana mencurigakan masuk dan minta bank menahan dana, lalu laporkan ke Satgas PASTI OJK 157 dan kepolisian.',
        ],
        'options'      => [
            [
                'id'    => 'to_trf',
                'label' => 'Hubungi Call Center Bank Saya',
                'icon'  => 'phone',
                'next'  => 'trf_emergency',
            ],
            [
                'id'    => 'to_modus_menu',
                'label' => 'Lihat Modus Lain',
                'icon'  => 'help',
                'next'  => 'modus_menu',
            ],
            [
                'id'    => 'back_root',
                'label' => 'Kembali ke Menu Utama',
                'icon'  => 'arrow-left',
                'next'  => 'root',
            ],
        ],
    ],
];
