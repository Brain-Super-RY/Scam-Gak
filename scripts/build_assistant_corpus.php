<?php

declare(strict_types=1);

/**
 * Generator Korpus Skenario NLU Asisten Darurat Scam Gak? (2.500+ Skenario)
 *
 * Menghasilkan file `config/assistant_corpus.php` yang berisi:
 * 1. Kamus normalisasi kolokial & sinonim Bahasa Indonesia (`synonyms`).
 * 2. Bobot kata kunci per intent (`intent_keywords`).
 * 3. Daftar kosakata domain konsultasi siber/perbankan (`domain_vocabulary`).
 * 4. Lebih dari 2.500 skenario kalimat realistis korban & kendala lanjutan (`scenarios`).
 *
 * Jalankan: php scripts/build_assistant_corpus.php
 */

$synonyms = [
    // Negasi
    'gak'           => 'tidak',
    'ga'            => 'tidak',
    'nggak'         => 'tidak',
    'ngga'          => 'tidak',
    'enggak'        => 'tidak',
    'tdk'           => 'tidak',
    'tak'           => 'tidak',
    'gk'            => 'tidak',
    'kagak'         => 'tidak',
    'ndak'          => 'tidak',
    'ora'           => 'tidak',
    // Kemampuan / Modalitas
    'dapat'         => 'bisa',
    'sanggup'       => 'bisa',
    'mampu'         => 'bisa',
    'bs'            => 'bisa',
    'bisa-bisa'     => 'bisa',
    // Waktu / Aspek
    'udah'          => 'sudah',
    'sdh'           => 'sudah',
    'udh'           => 'sudah',
    'dah'           => 'sudah',
    'blm'           => 'belum',
    'blom'          => 'belum',
    'belom'         => 'belum',
    'brsn'          => 'barusan',
    // Kata Tanya
    'gimana'        => 'bagaimana',
    'gmn'           => 'bagaimana',
    'bgmn'          => 'bagaimana',
    'bagemana'      => 'bagaimana',
    'knp'           => 'mengapa',
    'kenapa'        => 'mengapa',
    'ngapain'       => 'apa',
    'dmn'           => 'dimana',
    'kmn'           => 'kemana',
    // Kontak & Komunikasi
    'nomer'         => 'nomor',
    'nmr'           => 'nomor',
    'no'            => 'nomor',
    'nomornya'      => 'nomor',
    'nomernya'      => 'nomor',
    'tlp'           => 'telepon',
    'telp'          => 'telepon',
    'telpon'        => 'telepon',
    'telfon'        => 'telepon',
    'nelpon'        => 'telepon',
    'menelpon'      => 'telepon',
    'ditelpon'      => 'telepon',
    'ditelfon'      => 'telepon',
    'ditelepon'     => 'telepon',
    'call'          => 'telepon',
    'dihubungin'    => 'dihubungi',
    'hubungi'       => 'dihubungi',
    'hubungin'      => 'dihubungi',
    'menghubungi'   => 'dihubungi',
    'tersambung'    => 'dihubungi',
    'nyambung'      => 'dihubungi',
    'terhubung'     => 'dihubungi',
    'merespon'      => 'dihubungi',
    'merespons'     => 'dihubungi',
    'dibalas'       => 'dihubungi',
    'dibales'       => 'dihubungi',
    'wa'            => 'whatsapp',
    'w.a'           => 'whatsapp',
    'ig'            => 'instagram',
    'fb'            => 'facebook',
    'tele'          => 'telegram',
    // Perbankan & Transaksi
    'tf'            => 'transfer',
    'trf'           => 'transfer',
    'mentransfer'   => 'transfer',
    'ditransfer'    => 'transfer',
    'transferin'    => 'transfer',
    'rek'           => 'rekening',
    'norek'         => 'rekening',
    'rekeningnya'   => 'rekening',
    'wd'            => 'withdraw',
    'tarik'         => 'withdraw',
    'pencairan'     => 'withdraw',
    'cairin'        => 'withdraw',
    'dicairkan'     => 'withdraw',
    'duit'          => 'uang',
    'duitnya'       => 'uang',
    'uangnya'       => 'uang',
    'saldonya'      => 'saldo',
    'dananya'       => 'dana',
    'balik'         => 'kembali',
    'balikin'       => 'kembali',
    'dikembalikan'  => 'kembali',
    'kembalikan'    => 'kembali',
    'refund'        => 'kembali',
    'direfund'      => 'kembali',
    // Kejahatan Siber
    'ketipu'        => 'tertipu',
    'ditipu'        => 'tertipu',
    'kena tipu'     => 'tertipu',
    'kuras'         => 'dikuras',
    'terkuras'      => 'dikuras',
    'bobol'         => 'dibobol',
    'kebobolan'     => 'dibobol',
    'hack'          => 'diretas',
    'dihack'        => 'diretas',
    'retas'         => 'diretas',
    'bajak'         => 'dibajak',
    'install'       => 'instal',
    'menginstal'    => 'instal',
    'pasang'        => 'instal',
    'memasang'      => 'instal',
    'unduh'         => 'download',
    'mengunduh'     => 'download',
    'phising'       => 'phishing',
    // Kata ganti & partikel
    'gue'           => 'saya',
    'gua'           => 'saya',
    'aku'           => 'saya',
    'sy'            => 'saya',
    'ortu'          => 'orang tua',
    'nyokap'        => 'ibu',
    'bokap'         => 'bapak',
    'mama'          => 'ibu',
    'mamah'         => 'ibu',
    'bunda'         => 'ibu',
    'papa'          => 'bapak',
    'papah'         => 'bapak',
    'ayah'          => 'bapak',
    'temen'         => 'teman',
    'kawan'         => 'teman',
];

$intentKeywords = [
    'intent_ojk_regulator_contact' => [
        'ojk' => 4.5,
        'satgas' => 4.5,
        'pasti' => 3.5,
        'iasc' => 5.0,
        '157' => 4.8,
        '081157157157' => 5.5,
        'komdigi' => 4.2,
        'kominfo' => 4.2,
        'aduankonten' => 4.2,
        'lapor.go.id' => 4.0,
        'konsumen@ojk' => 4.5,
        'whatsapp ojk' => 5.5,
        'nomor ojk' => 5.5,
        'satgas ojk' => 5.5,
        'satgas pasti' => 5.5,
        'telepon ojk' => 5.0,
        'dihubungi' => 2.5,
    ],
    'intent_unreachable_contact' => [
        'tidak bisa dihubungi' => 5.5,
        'belum bisa dihubungi' => 5.2,
        'susah dihubungi' => 5.0,
        'sulit dihubungi' => 5.0,
        'gagal dihubungi' => 5.0,
        'tidak aktif' => 4.5,
        'nomor mati' => 4.5,
        'diblokir' => 4.2,
        'memblokir' => 4.2,
        'centang satu' => 4.8,
        'ceklis satu' => 4.8,
        'call center sibuk' => 5.2,
        'hotline sibuk' => 5.0,
        'tidak diangkat' => 4.5,
        'habis pulsa' => 4.8,
        'tidak ada pulsa' => 4.8,
        'tanpa pulsa' => 4.5,
    ],
    'intent_ewallet_dispute' => [
        'dana' => 3.2,
        'gopay' => 4.5,
        'ovo' => 4.5,
        'shopeepay' => 4.5,
        'linkaja' => 4.5,
        'e-wallet' => 4.2,
        'ewallet' => 4.2,
        'dompet digital' => 4.2,
        'diana' => 4.5,
        'jaminan saldo kembali' => 5.0,
        'dana protection' => 5.0,
        'saldo dana' => 4.8,
        'saldo gopay' => 4.8,
        'saldo ovo' => 4.8,
        'saldo shopeepay' => 4.8,
        'akun dana' => 4.5,
        'cs dana' => 4.8,
        'cs gopay' => 4.8,
        'cs ovo' => 4.8,
    ],
    'intent_family_victim' => [
        'orang tua' => 5.0,
        'ibu saya' => 5.0,
        'bapak saya' => 5.0,
        'anak saya' => 4.5,
        'suami saya' => 4.5,
        'istri saya' => 4.5,
        'adik saya' => 4.5,
        'kakak saya' => 4.5,
        'nenek saya' => 4.8,
        'kakek saya' => 4.8,
        'teman saya' => 4.5,
        'keluarga saya' => 4.5,
        'saudara saya' => 4.5,
        'mertua saya' => 4.5,
    ],
    'intent_check_account_number' => [
        'cek rekening' => 5.5,
        'cek nomor rekening' => 5.8,
        'periksa rekening' => 5.2,
        'cek nomor telepon' => 5.2,
        'cek nomor hp' => 5.2,
        'lacak rekening' => 4.8,
        'apakah rekening ini penipu' => 5.5,
        'cara cek rekening' => 5.5,
        'cekrekening' => 4.5,
    ],
    'intent_fake_recovery_service' => [
        'jasa hacker' => 6.0,
        'hacker pemulihan' => 5.8,
        'hacker balikin' => 5.8,
        'jasa balikin uang' => 5.8,
        'jasa kembalikan uang' => 5.8,
        'jasa tarik saldo' => 5.5,
        'tim cyber' => 4.5,
        'hacker putih' => 5.0,
    ],
    'intent_recovery_chance' => [
        'uang kembali' => 5.0,
        'dana kembali' => 5.0,
        'saldo kembali' => 5.0,
        'bisa kembali' => 4.8,
        'masih bisa kembali' => 5.2,
        'peluang kembali' => 5.2,
        'berapa lama proses bank' => 5.2,
        'investigasi bank' => 4.8,
        'apakah uang bisa kembali' => 5.5,
    ],
    'intent_police_report' => [
        'lapor polisi' => 5.5,
        'laporan polisi' => 5.5,
        'stpl' => 5.8,
        'spkt' => 5.8,
        'polsek' => 5.0,
        'polres' => 5.0,
        'polda' => 5.0,
        'syarat lapor polisi' => 5.8,
        'biaya lapor polisi' => 5.8,
    ],
    'intent_next_steps' => [
        'sudah telepon bank' => 5.2,
        'sudah lapor bank' => 5.2,
        'sudah blokir rekening' => 5.2,
        'langkah selanjutnya' => 5.0,
        'terus bagaimana' => 4.8,
        'setelah itu apa' => 4.8,
        'harus apa lagi' => 4.8,
    ],
    'intent_ktp_leak' => [
        'foto ktp' => 5.8,
        'selfie ktp' => 5.8,
        'nik ktp' => 5.5,
        'data ktp' => 5.5,
        'ktp bocor' => 5.5,
        'kirim ktp' => 5.5,
        'kasih ktp' => 5.5,
        'slik ojk' => 5.2,
        'idebku' => 5.2,
    ],
    'intent_account_hijack' => [
        'whatsapp dibajak' => 5.8,
        'whatsapp diretas' => 5.8,
        'instagram dibajak' => 5.8,
        'instagram diretas' => 5.8,
        'facebook dibajak' => 5.5,
        'telegram dibajak' => 5.5,
        'akun dibajak' => 5.5,
        'akun diambil alih' => 5.5,
        'minjam uang ke teman' => 5.2,
    ],
    'intent_pinjol_terror' => [
        'pinjol' => 5.2,
        'pinjaman online' => 5.2,
        'debt collector' => 5.5,
        'diteror dc' => 5.8,
        'sebar data' => 5.2,
        'sebar kontak' => 5.2,
        'tiba tiba ditransfer' => 5.5,
        'jebakan pinjol' => 5.8,
    ],
    'intent_extortion_romance' => [
        'vcs' => 5.8,
        'video call sex' => 5.8,
        'diperas' => 5.2,
        'pemerasan' => 5.2,
        'sebar video' => 5.5,
        'sebar foto' => 5.5,
        'uang tutup mulut' => 5.5,
        'love scam' => 5.5,
        'romance scam' => 5.5,
        'pacar online' => 5.0,
    ],
    'intent_shopping_cod' => [
        'belanja online' => 5.2,
        'olshop' => 5.2,
        'paket cod' => 5.8,
        'cod fiktif' => 5.8,
        'penjual hilang' => 5.5,
        'barang tidak dikirim' => 5.5,
        'kurir cod' => 5.2,
    ],
    'intent_apk_symptoms' => [
        'layar gerak sendiri' => 6.0,
        'hp panas sendiri' => 5.8,
        'sms terkirim sendiri' => 5.8,
        'pop up sendiri' => 5.5,
        'terkontrol sendiri' => 5.5,
        'baterai cepat kuras' => 5.2,
    ],
    'intent_advance_fee' => [
        'tidak bisa withdraw' => 5.8,
        'gagal withdraw' => 5.8,
        'saldo tertahan' => 5.8,
        'deposit tertahan' => 5.5,
        'disuruh top up lagi' => 5.8,
        'skor kredit kurang' => 5.8,
        'bayar pajak pencairan' => 5.5,
        'investasi bodong' => 5.2,
    ],
    'intent_emergency_transfer' => [
        'transfer ke penipu' => 5.5,
        'baru saja transfer' => 5.2,
        'terlanjur transfer' => 5.5,
        'rekening bca' => 5.0,
        'rekening mandiri' => 5.0,
        'rekening bri' => 5.0,
        'rekening bni' => 5.0,
        'rekening bsi' => 5.0,
        'scan qris palsu' => 5.5,
    ],
    'intent_emergency_apk' => [
        'file apk' => 5.8,
        'instal apk' => 5.8,
        'download apk' => 5.8,
        'undangan pernikahan' => 5.2,
        'surat tilang' => 5.2,
        'resi kurir' => 5.2,
        'tagihan pln' => 5.0,
    ],
    'intent_emergency_otp' => [
        'kode otp' => 5.8,
        'kasih otp' => 5.8,
        'berikan otp' => 5.8,
        'kode verifikasi' => 5.2,
        'pin m-banking' => 5.5,
        'cvv' => 5.5,
        'link phishing' => 5.5,
    ],
    'intent_modus_like' => [
        'like video' => 5.5,
        'like youtube' => 5.5,
        'tugas tiktok' => 5.5,
        'freelance telegram' => 5.5,
        'komisi tugas' => 5.2,
        'misi top up' => 5.5,
    ],
    'intent_modus_undian' => [
        'menang undian' => 5.8,
        'pajak hadiah' => 5.8,
        'pajak pemenang' => 5.8,
        'klaim hadiah' => 5.5,
        'gebyar undian' => 5.5,
        'giveaway palsu' => 5.5,
    ],
    'intent_gratitude' => [
        'terima kasih' => 5.5,
        'makasih' => 5.5,
        'trims' => 5.2,
        'thank you' => 5.2,
        'sangat membantu' => 5.0,
        'matur nuwun' => 5.2,
    ],
];

$domainVocabulary = [
    'nomor', 'whatsapp', 'telepon', 'ojk', 'satgas', 'pasti', 'iasc', '157', '081157157157',
    'komdigi', 'kominfo', 'cekrekening', 'aduankonten', 'bank', 'bca', 'mandiri', 'bri', 'bni',
    'bsi', 'btn', 'cimb', 'permata', 'danamon', 'jago', 'seabank', 'blu', 'jenius', 'dana',
    'ovo', 'gopay', 'shopeepay', 'linkaja', 'ewallet', 'rekening', 'uang', 'saldo', 'transfer',
    'otp', 'pin', 'password', 'sandi', 'cvv', 'apk', 'malware', 'virus', 'sadapan', 'sadap',
    'polisi', 'polsek', 'polres', 'polda', 'bareskrim', 'stpl', 'spkt', 'blokir', 'bekukan',
    'penipu', 'penipuan', 'pelaku', 'scam', 'scammer', 'korban', 'tertipu', 'ketipu', 'akun',
    'hp', 'ponsel', 'layar', 'ktp', 'nik', 'kk', 'slik', 'idebku', 'pinjol', 'dc', 'collector',
    'withdraw', 'topup', 'deposit', 'komisi', 'pajak', 'kurir', 'paket', 'cod', 'olshop',
    'marketplace', 'vcs', 'peras', 'pemerasan', 'tebusan', 'call center', 'hotline', 'customer service',
    'pulsa', 'dihubungi', 'aktif', 'sibuk', 'antre', 'mati', 'hilang', 'dikuras', 'dibobol',
    'bocor', 'diretas', 'dibajak', 'lapor', 'laporan', 'aduan', 'pengaduan', 'bantuan', 'solusi',
    'langkah', 'cara', 'prosedur', 'syarat', 'tidak bisa', 'belum bisa', 'gagal', 'error',
    'tolong', 'bingung', 'takut', 'panik', 'cemas', 'khawatir', 'hacker', 'qris', 'phishing',
];

$scenarios = [];

$addScenario = static function (string $text, string $intent) use (&$scenarios): void {
    $clean = trim(preg_replace('/\s+/u', ' ', mb_strtolower($text, 'UTF-8')));
    if ($clean !== '') {
        $scenarios[$clean] = $intent;
    }
};

// =========================================================================
// 1. INTENT: intent_ojk_regulator_contact (~320 skenario)
// =========================================================================
$ojkSubjects = [
    'nomor wa satgas ojk',
    'nomer wa satgas ojk',
    'nomor whatsapp ojk',
    'wa satgas pasti ojk',
    'nomor ojk 157',
    'wa ojk 081157157157',
    'kontak wa ojk',
    'telepon ojk 157',
    'call center ojk 157',
    'hotline ojk',
    'nomor satgas pasti',
    'wa resmi ojk',
    'nomor pengaduan ojk',
    'layanan konsumen ojk',
    'portal iasc ojk',
    'website iasc.ojk.go.id',
    'situs cekrekening.id komdigi',
    'portal aduankonten komdigi',
    'nomor kontak satgas ojk',
    'saluran wa satgas pasti',
];

$ojkPredicates = [
    'tidak dapat dihubungi',
    'tidak bisa dihubungi',
    'ga bisa dihubungi',
    'gak bisa dihubungi',
    'nggak bisa dihubungi',
    'tidak bisa ditelpon',
    'tidak dapat ditelepon',
    'ga bisa ditelpon lewat wa',
    'kenapa tidak aktif',
    'kok sibuk terus',
    'tidak merespon chat saya',
    'belum membalas pesan wa',
    'tidak diangkat saat ditelepon',
    'gagal tersambung terus',
    'susah banget dihubungi',
    'error tidak bisa dibuka',
];

foreach ($ojkSubjects as $subj) {
    foreach ($ojkPredicates as $pred) {
        $addScenario("{$subj} {$pred}", 'intent_ojk_regulator_contact');
    }
}

$ojkDirectQuestions = [
    'bagaimana cara menghubungi satgas pasti ojk',
    'gimana cara lapor ke iasc ojk',
    'cara pengaduan penipuan ke ojk 157',
    'apakah wa ojk 081157157157 bisa ditelepon',
    'kenapa nomor wa ojk tidak bisa panggilan suara',
    'email resmi pengaduan ojk apa ya',
    'cara buat laporan di iasc.ojk.go.id',
    'jam operasional telepon ojk 157 jam berapa',
    'apakah telepon 157 ojk bebas pulsa atau bayar',
    'cara lapor nomor penipu ke komdigi aduankonten',
    'cara lapor rekening penipu ke cekrekening kominfo',
    'nomor whatsapp satgas investasi ojk tidak aktif',
    'saya coba telpon wa satgas ojk kok ditolak',
    'wa ojk hanya balas bot otomatis bagaimana cara bicara petugas',
    'link iasc ojk lemot susah diakses harus kemana',
];
foreach ($ojkDirectQuestions as $q) {
    $addScenario($q, 'intent_ojk_regulator_contact');
}

// =========================================================================
// 2. INTENT: intent_unreachable_contact (~320 skenario)
// =========================================================================
$unreachableSubjects = [
    'nomor nya',
    'nomer nya',
    'nomor penipu',
    'nomer pelaku',
    'nomor telepon penipu',
    'nomor hp pelaku',
    'whatsapp penipu',
    'wa pelaku',
    'kontak penjual penipu',
    'orang yang menipu saya',
    'nomor penerima transfer',
    'akun wa penipu',
];

$unreachableStates = [
    'tidak bisa dihubungi',
    'tidak dapat dihubungi',
    'ga bisa dihubungi lagi',
    'gak dapat dihubungi',
    'sudah tidak aktif',
    'mati total',
    'diblokir setelah saya transfer',
    'memblokir whatsapp saya',
    'udah centang satu',
    'ceklis satu terus',
    'di luar jangkauan',
    'tidak diangkat sama sekali',
    'chat nya langsung dihapus semua',
    'menghilang setelah uang dikirim',
];

foreach ($unreachableSubjects as $s) {
    foreach ($unreachableStates as $st) {
        $addScenario("{$s} {$st}", 'intent_unreachable_contact');
    }
}

$bankCallCenterObstacles = [
    'call center bank',
    'call center bca 1500888',
    'halo bca',
    'mandiri call 14000',
    'contact bri 14017',
    'bni call 1500046',
    'bsi call 14040',
    'customer service bank',
    'hotline darurat bank',
    'telepon cs bank',
];

$bankObstacleStates = [
    'sibuk terus dari tadi',
    'antre panjang tidak nyambung',
    'tidak bisa dihubungi karena saya habis pulsa',
    'tidak dapat dihubungi karena ga ada pulsa',
    'susah tersambung padahal darurat',
    'lama banget diangkatnya',
    'meminta pulsa reguler tapi pulsa saya habis',
    'putus terus saat menelepon',
    'tidak diangkat-angkat',
    'gagal tersambung terus',
    'bagaimana cara hubungi tanpa pulsa',
    'apakah ada nomor bebas pulsa',
];

foreach ($bankCallCenterObstacles as $bSub) {
    foreach ($bankObstacleStates as $bSt) {
        $addScenario("{$bSub} {$bSt}", 'intent_unreachable_contact');
    }
}

// =========================================================================
// 3. INTENT: intent_ewallet_dispute (~220 skenario)
// =========================================================================
$ewallets = [
    'dana',
    'gopay',
    'ovo',
    'shopeepay',
    'linkaja',
    'dompet digital dana',
    'aplikasi gopay',
    'akun ovo',
    'akun shopeepay',
];

$ewalletIssues = [
    'saya tiba tiba hilang dikuras orang',
    'saya berkurang sendiri tanpa transaksi',
    'dibobol penipu bagaimana cara klaim jaminan saldo kembali',
    'terkuras habis setelah klik link palsu',
    'hilang 2 juta bagaimana cara hubungi cs resmi',
    'tidak bisa login karena diambil alih penipu',
    'dipakai transaksi tidak dikenal',
    'bagaimana cara lapor ke diana dana protection',
    'apakah saldo yang hilang bisa diklaim kembali',
    'saya tertipu transfer ke akun e-wallet penipu',
    'kena potong otomatis oleh merchant tidak dikenal',
    'diminta otp oleh cs palsu di telegram lalu saldo ludes',
    'bagaimana cara membekukan akun sementara',
    'nomor call center resminya berapa ya',
    'apakah ada cs resmi di whatsapp atau telegram',
    'bagaimana prosedur pengaduan sengketa transaksi',
    'saya mau lapor penipuan saldo terkuras',
    'apakah fitur proteksi saldo bisa mengganti uang hilang',
    'tiba-tiba keluar sendiri dan saldo menjadi nol',
    'terhubung ke perangkat lain tanpa izin saya',
];

foreach ($ewallets as $ew) {
    foreach ($ewalletIssues as $iss) {
        $addScenario("saldo {$ew} {$iss}", 'intent_ewallet_dispute');
    }
}

$ewalletExtras = [
    'cara klaim dana protection saldo hilang',
    'cara klaim jaminan saldo kembali gopay',
    'nomor telepon cs ovo resmi 1500696',
    'nomor cs shopeepay resmi 1500702',
    'nomor call center dana 1500445',
    'hati hati cs dana palsu di instagram dan wa',
    'saya ditipu akun mengatasnamakan customer service dana di telegram',
];
foreach ($ewalletExtras as $ex) {
    $addScenario($ex, 'intent_ewallet_dispute');
}

// =========================================================================
// 4. INTENT: intent_family_victim (~200 skenario)
// =========================================================================
$familyMembers = [
    'orang tua saya',
    'ibu saya',
    'bapak saya',
    'ayah saya',
    'mama saya',
    'papa saya',
    'nenek saya',
    'kakek saya',
    'suami saya',
    'istri saya',
    'kakak saya',
    'adik saya',
    'anak saya',
    'teman saya',
    'sahabat saya',
    'saudara saya',
    'mertua saya',
    'paman saya',
    'bibi saya',
    'keluarga saya',
];

$familyIncidents = [
    'baru saja ketipu transfer uang ke penipu',
    'tertipu undangan pernikahan apk di whatsapp',
    'terlanjur kasih kode otp m-banking ke penipu',
    'habis transfer 10 juta ke rekening penipu harus bagaimana',
    'kena tipu telepon mengaku polisi atau petugas bank',
    'ketipu belanja online di facebook',
    'panik karena saldo tabungannya terkuras penipu',
    'instal file apk kurir paket di hp nya',
    'kena hipnotis telepon suruh transfer uang',
    'terjebak grup investasi bodong telegram',
];

foreach ($familyMembers as $fm) {
    foreach ($familyIncidents as $fi) {
        $addScenario("{$fm} {$fi}", 'intent_family_victim');
    }
}

// =========================================================================
// 5. INTENT: intent_check_account_number (~160 skenario)
// =========================================================================
$checkActions = [
    'bagaimana cara cek',
    'gimana cara mengecek',
    'dimana tempat cek',
    'cara periksa',
    'website resmi untuk cek',
    'apakah bisa mengecek',
    'saya mau cek',
    'tolong beritahu cara cek',
];

$checkTargets = [
    'nomor rekening penipu atau bukan',
    'rekening bank apakah pernah dilaporkan penipuan',
    'nomor telepon penipu di cekrekening.id',
    'nomor hp penjual online apakah aman atau penipu',
    'riwayat laporan nomor rekening sebelum transfer',
    'rekening tujuan apakah masuk daftar hitam komdigi',
    'rekening bca mandiri bri bni apakah milik scammer',
    'status nomor rekening mencurigakan secara online',
    'identitas pemilik nomor rekening penipu',
    'apakah nomor wa ini pernah dilaporkan scam',
    'daftar rekening penipu di situs pemerintah',
    'keaslian nomor rekening toko online di cekrekening',
    'apakah nomor rekening ini terindikasi kejahatan',
    'cara melaporkan sekaligus mengecek nomor rekening penipu',
    'apakah ada situs resmi pemerintah buat cek rekening scam',
    'cara lihat rekam jejak nomor rekening penipuan',
];

foreach ($checkActions as $ca) {
    foreach ($checkTargets as $ct) {
        $addScenario("{$ca} {$ct}", 'intent_check_account_number');
    }
}

// =========================================================================
// 6. INTENT: intent_fake_recovery_service (~140 skenario)
// =========================================================================
$hackerSubjects = [
    'ada akun instagram menawarkan jasa hacker',
    'di tiktok ada jasa hacker putih',
    'saya menemukan grup telegram tim cyber',
    'apakah benar ada jasa hacker',
    'ada orang mengaku pakar it dan hacker',
    'saya dihubungi akun recovery scam yang menawarkan jasa',
    'apakah aman menggunakan jasa hacker',
    'teman menyarankan sewa jasa hacker',
    'ada komentar di sosmed tentang jasa lacak dan',
    'penawaran jasa tim siber swasta untuk',
];

$hackerPromises = [
    'balikin uang ketipu dengan syarat bayar biaya software',
    'kembalikan dana yang ditransfer ke penipu',
    'tarik paksa saldo dari rekening penipu',
    'membobol balik rekening scammer untuk ambil uang saya',
    'pemulihan uang korban penipuan online dengan fee 500 ribu',
    'lacak lokasi penipu dan kembalikan saldo dalam 1 jam',
    'sedot kembali uang dari rekening pelaku penipuan',
    'membantu pencairan uang yang tertahan di web scam',
    'mengembalikan saldo e-wallet yang dikuras penipu',
    'memulihkan dana tertipu investasi bodong dengan bayar admin',
    'meretas rekening bank pelaku agar uang balik',
    'menarik dana korban scam tapi minta uang muka dulu',
    'bantu balikkan uang ketipu lewat sistem dark web',
    'klaim bisa kembalikan uang penipuan 100 persen',
];

foreach ($hackerSubjects as $hs) {
    foreach ($hackerPromises as $hp) {
        $addScenario("{$hs} {$hp}", 'intent_fake_recovery_service');
    }
}

// =========================================================================
// 7. INTENT: intent_recovery_chance (~160 skenario)
// =========================================================================
$recoveryPrefixes = [
    'apakah uang saya',
    'apakah dana yang sudah ditransfer',
    'apakah saldo yang dikuras penipu',
    'kira-kira uang saya yang ketipu',
    'berapa persen peluang uang saya',
    'apakah tabungan saya di bca mandiri bri bni',
    'kalau sudah lapor bank dan iasc ojk apakah uang',
    'apakah uang hasil transfer ke rekening penipu',
];

$recoveryQuestions = [
    'masih bisa kembali atau tidak',
    'bisa balik lagi ke rekening saya',
    'dapat dikembalikan oleh pihak bank',
    'bisa direfund kalau rekening pelaku diblokir',
    'masih ada harapan untuk kembali',
    'bisa ditarik kembali sebelum diambil pelaku',
    'bisa diselamatkan jika melapor dalam 1 jam pertama',
    'bisa cair kembali setelah ada surat polisi stpl',
    'berapa lama proses investigasi bank sampai uang kembali',
    'kapan kira-kira dana yang dibekukan bank bisa dikembalikan',
    'bagaimana syarat agar sisa saldo di rekening penipu dikembalikan',
    'apakah pernah ada korban yang uangnya berhasil kembali',
    'mengapa bank butuh waktu 14 sampai 30 hari kerja untuk investigasi',
    'apakah bank bisa langsung membalikkan transfer tanpa izin',
    'bagaimana kalau saldo di rekening penipu sudah kosong',
    'apakah laporan golden hour memperbesar peluang uang kembali',
];

foreach ($recoveryPrefixes as $rp) {
    foreach ($recoveryQuestions as $rq) {
        $addScenario("{$rp} {$rq}", 'intent_recovery_chance');
    }
}

// =========================================================================
// 8. INTENT: intent_police_report (~160 skenario)
// =========================================================================
$policePrefixes = [
    'bagaimana cara',
    'gimana prosedur',
    'apa saja syarat',
    'dokumen apa yang harus dibawa saat',
    'apakah ada biaya untuk',
    'berapa biaya administrasi',
    'harus ke bagian apa kalau mau',
    'apakah bisa ke polsek terdekat untuk',
];

$policeGoals = [
    'lapor polisi kasus penipuan online',
    'membuat surat stpl di spkt polres',
    'melaporkan rekening penipu ke kantor polisi',
    'mengurus surat tanda penerimaan laporan kepolisian',
    'buat laporan polisi agar bank mau memblokir permanen rekening penipu',
    'lapor kejahatan siber di spkt polda atau polres',
    'minta surat pengantar kepolisian untuk klaim blokir bank',
    'melapor penipuan transfer uang di kantor polisi',
    'bikin laporan resmi di spkt tanpa dipungut biaya',
    'menyiapkan bukti print out mutasi dan chat untuk lapor polisi',
    'melaporkan penipuan walaupun nominal kerugian di bawah 2 juta',
    'mengurus stpl kepolisian sebagai syarat wajib dari bank',
    'lapor polisi atas kasus pembobolan rekening m-banking',
    'membuat berita acara pengaduan penipuan siber di polres',
    'lapor ke polisi apakah benar 100 persen gratis',
    'mengurus laporan polisi setelah mendapat nomor tiket dari bank',
];

foreach ($policePrefixes as $pp) {
    foreach ($policeGoals as $pg) {
        $addScenario("{$pp} {$pg}", 'intent_police_report');
    }
}

// =========================================================================
// 9. INTENT: intent_next_steps (~140 skenario)
// =========================================================================
$completedActions = [
    'saya sudah telepon call center bank',
    'saya udah hubungi halo bca dan dapat nomor tiket',
    'saya sudah lapor ke mandiri call 14000',
    'saya sudah minta cs bri blokir rekening penipu',
    'saya sudah memblokir kartu atm dan m-banking saya',
    'rekening saya sudah dibekukan sementara oleh bank',
    'saya sudah melapor ke bank pengirim dan bank tujuan',
    'saya sudah mengganti pin dan password m-banking',
    'saya sudah mematikan internet dan menghapus aplikasi apk',
    'saya sudah menghubungi pihak bank barusan',
];

$nextStepQuestions = [
    'terus bagaimana langkah selanjutnya',
    'lalu saya harus ngapain lagi sekarang',
    'setelah itu apa lagi yang wajib saya lakukan',
    'langkah berikutnya harus lapor kemana lagi',
    'apakah saya harus langsung ke kantor polisi sekarang',
    'terus gimana lagi supaya rekening pelaku diblokir semua bank',
    'selanjutnya harus buat laporan di iasc ojk atau cekrekening',
    'apa langkah tahap kedua setelah dapat nomor referensi bank',
    'apakah saya perlu datang ke kantor cabang bank juga',
    'mohon panduan langkah lanjutan setelah blokir awal selesai',
    'terus harus bagaimana agar proses pelacakan dana berjalan',
    'lalu dokumen apa yang harus saya siapkan berikutnya',
    'setelah lapor cs bank langkah apa lagi yang penting',
    'tolong arahkan langkah selanjutnya yang harus saya tempuh',
];

foreach ($completedActions as $ca) {
    foreach ($nextStepQuestions as $nsq) {
        $addScenario("{$ca} {$nsq}", 'intent_next_steps');
    }
}

// =========================================================================
// 10. INTENT: intent_ktp_leak (~140 skenario)
// =========================================================================
$ktpSubjects = [
    'saya terlanjur kirim foto ktp',
    'saya sudah memberikan foto selfie memegang ktp',
    'data nik ktp dan kartu keluarga saya bocor',
    'penipu punya foto ktp asli saya',
    'saya tidak sengaja upload foto ktp di link phishing',
    'foto ktp dan wajah saya dikirim ke admin loker palsu',
    'orang tua saya kasih foto ktp ke penipu via whatsapp',
    'nik ktp saya diketahui oleh komplotan penipu',
    'saya terlanjur isi form nik dan foto ktp untuk klaim hadiah',
    'foto ktp saya tersebar di tangan scammer',
];

$ktpWorries = [
    'apakah rekening bank saya bisa langsung terkuras',
    'apakah bisa disalahgunakan untuk daftar pinjol ilegal',
    'bagaimana cara cek slik ojk di idebku.ojk.go.id',
    'apa yang harus saya lakukan agar data ktp tidak dipakai pinjaman',
    'bagaimana cara mengamankan identitas nik ktp yang bocor',
    'apakah foto ktp saja cukup bagi penipu untuk bobol bank',
    'bagaimana cara mengecek apakah nama saya terdaftar utang pinjol',
    'harus lapor kemana kalau foto selfie ktp jatuh ke tangan penipu',
    'apakah saya perlu ganti ktp atau lapor ke dukcapil dan ojk',
    'bagaimana cara memberi watermark pada foto ktp agar aman',
    'saya takut identitas ktp saya dipakai kejahatan oleh pelaku',
    'apakah aman jika penipu hanya tahu nik ktp tanpa kode otp',
    'tolong solusinya karena saya sudah kirim foto ktp dan kk',
    'langkah pencegahan setelah terlanjur kirim selfie ktp ke penipu',
];

foreach ($ktpSubjects as $ks) {
    foreach ($ktpWorries as $kw) {
        $addScenario("{$ks} {$kw}", 'intent_ktp_leak');
    }
}

// =========================================================================
// 11. INTENT: intent_account_hijack (~140 skenario)
// =========================================================================
$hijackAccounts = [
    'akun whatsapp saya',
    'nomor wa saya',
    'akun instagram saya',
    'ig pribadi saya',
    'akun facebook saya',
    'akun telegram saya',
    'media sosial saya',
    'whatsapp orang tua saya',
    'wa bisnis toko saya',
    'akun sosmed saya',
];

$hijackEvents = [
    'dibajak orang dan dipakai minjam uang ke semua kontak teman',
    'diretas penipu lalu buat story jualan hp murah palsu',
    'diambil alih orang tidak dikenal setelah saya kasih kode 6 digit',
    'tiba-tiba keluar sendiri dan nomornya dikuasai peretas',
    'kena hack dan pelaku menghubungi keluarga saya minta transfer uang',
    'dibajak bagaimana cara mengambil alih kembali akun saya',
    'terhubung ke perangkat tertaut web yang tidak saya kenal',
    'dipakai menipu teman-teman di grup whatsapp',
    'tidak bisa diakses karena pin verifikasi dua langkah diubah pembajak',
    'diretas setelah saya mengklik tautan pemungutan suara palsu',
    'disadap penipu untuk mengirim pesan minta pulsa dan transfer',
    'bagaimana langkah darurat memutus sesi perangkat pembajak',
    'cara melaporkan akun yang dibajak ke aduankonten komdigi',
    'harus bagaimana agar teman-teman tidak tertipu transfer ke wa saya yang dibajak',
];

foreach ($hijackAccounts as $ha) {
    foreach ($hijackEvents as $he) {
        $addScenario("{$ha} {$he}", 'intent_account_hijack');
    }
}

// =========================================================================
// 12. INTENT: intent_pinjol_terror (~140 skenario)
// =========================================================================
$pinjolSituations = [
    'saya diteror debt collector pinjol ilegal',
    'saya tiba-tiba ditransfer uang 1 juta oleh pinjol padahal tidak pernah pinjam',
    'dc pinjol mengancam akan menyebarkan foto dan seluruh kontak hp saya',
    'rekening saya mendadak menerima transfer dari aplikasi pinjaman online bodong',
    'nomor darurat kantor dan keluarga saya dihubungi penagih pinjol ilegal',
    'saya terjebak pinjol ilegal yang bunganya mencekik dalam 7 hari',
    'ada penagih utang pinjol mengedit foto saya secara tidak senonoh',
    'saya tidak pernah mengajukan pinjaman tapi ditagih debt collector kasar',
    'jebakan salah transfer dari pinjol ilegal bagaimana cara mengembalikan uangnya',
    'aplikasi pinjol ilegal menyadap daftar kontak dan galeri foto ponsel saya',
];

$pinjolQuestions = [
    'bagaimana cara melapor ke satgas pasti ojk 157',
    'apakah saya harus membayar tagihan pemerasan pinjol ilegal tersebut',
    'bagaimana prosedur mengembalikan dana jebakan transfer pinjol lewat bank',
    'cara mencabut izin akses kontak dan kamera dari aplikasi pinjol',
    'langkah menghadapi ancaman sebar data oleh debt collector ilegal',
    'kemana harus mengadukan nomor wa peneror pinjol ilegal',
    'apakah uang salah transfer dari pinjol boleh langsung dikirim balik ke nomor wa dc',
    'cara blokir dan lapor aplikasi pinjaman online tidak berizin ojk',
    'bagaimana menjelaskan kepada teman dan kantor jika diteror fitnah pinjol',
    'apakah laporan ke waspadainvestasi@ojk.go.id bisa menghentikan teror pinjol',
    'tolong bantu saya sangat takut diancam sebar data oleh dc pinjol',
    'apa tindakan hukum untuk menghadapi intimidasi penagih pinjol bodong',
    'jangan sampai terjebak gali lubang tutup lubang pinjol ilegal',
    'cara mengamankan hp setelah terlanjur instal aplikasi pinjol ilegal',
];

foreach ($pinjolSituations as $ps) {
    foreach ($pinjolQuestions as $pq) {
        $addScenario("{$ps} {$pq}", 'intent_pinjol_terror');
    }
}

// =========================================================================
// 13. INTENT: intent_extortion_romance (~140 skenario)
// =========================================================================
$extortionCases = [
    'saya diperas setelah melakukan video call vcs dengan orang tidak dikenal',
    'pelaku mengancam akan menyebarkan rekaman video pribadi saya ke kontak instagram',
    'saya diminta uang tutup mulut 5 juta agar foto pribadi tidak disebarkan',
    'kenalan pacar online di aplikasi kencan memeras saya dengan rekaman layar',
    'saya menjadi korban love scam pacar online mengaku tentara atau pelaut luar negeri',
    'pacar online mengirim hadiah mewah tapi katanya tertahan di bea cukai harus bayar tebusan',
    'saya diancam sebar video vcs ke seluruh pengikut media sosial kalau tidak transfer',
    'pelaku pemerasan terus meminta uang tambahan walaupun saya sudah transfer pertama kali',
    'saya panik diancam sebar foto sensitif oleh akun pemeras di telegram',
    'modus petugas bea cukai palsu menagih pajak barang kiriman dari kenalan online',
];

$extortionFollowUps = [
    'apakah saya harus mentransfer uang tebusan yang diminta pelaku',
    'bagaimana cara menghubungi hotline sapa 129 untuk perlindungan korban',
    'langkah mengunci akun instagram tiktok facebook menjadi privat agar aman',
    'apakah pelaku akan berhenti memeras jika kita membayar uang tutup mulut',
    'cara melaporkan pemerasan seksual siber ke kepolisian dan aduankonten',
    'tolong bantu saya sangat takut dan malu diancam sebar video vcs',
    'mengapa kita dilarang keras mengirim uang sepeser pun kepada pemeras vcs',
    'bagaimana cara memutus komunikasi dan mengamankan bukti ancaman pemerasan',
    'apakah barang kiriman dari pacar online yang minta biaya bea cukai itu penipuan',
    'solusi darurat menghadapi pemerasan rekaman video call di whatsapp',
    'cara blokir pelaku pemerasan dan mengamankan daftar pengikut sosmed',
    'kemana harus melapor jika mengalami kekerasan berbasis gender online',
    'panduan menghadapi ancaman penyebaran konten intim non-konsensual',
    'langkah hukum melaporkan rekening penampung uang pemerasan vcs',
];

foreach ($extortionCases as $ec) {
    foreach ($extortionFollowUps as $ef) {
        $addScenario("{$ec} {$ef}", 'intent_extortion_romance');
    }
}

// =========================================================================
// 14. INTENT: intent_shopping_cod (~140 skenario)
// =========================================================================
$shoppingCases = [
    'saya ketipu belanja online di instagram penjual langsung hilang setelah transfer',
    'ada kurir datang mengantar paket cod padahal saya tidak merasa memesan barang',
    'penjual di tiktok shop mengajak transaksi transfer langsung di luar aplikasi lalu blokir wa',
    'saya beli hp murah di facebook marketplace tapi barang tidak pernah dikirim',
    'keluarga di rumah terlanjur bayar paket cod fiktif yang isinya kain bekas',
    'toko online fiktif di instagram memblokir akun saya setelah uang lunas ditransfer',
    'nomor resi pengiriman yang diberikan penjual olshop ternyata palsu dan tidak terdaftar',
    'penjual online meminta transfer tambahan dengan alasan biaya asuransi pengiriman kargo',
    'bagaimana aturan menolak paket cod yang tidak pernah kita pesan kepada kurir',
    'saya tertipu pre-order barang di media sosial dan penjualnya menghilang',
];

$shoppingFollowUps = [
    'bagaimana cara melaporkan nomor rekening toko online penipu ke iasc ojk',
    'apakah saya berhak menolak membayar paket cod sebelum bungkusnya dibuka',
    'langkah memblokir rekening penjual olshop fiktif di cekrekening.id',
    'cara mengajukan komplain pengembalian dana di aplikasi e-commerce resmi',
    'harus lapor kemana kalau tertipu transfer langsung ke rekening penjual ig',
    'apakah uang belanja online yang ditransfer di luar marketplace bisa ditarik',
    'cara mengamankan bukti katalog dan chat penjual sebelum akunnya dihapus',
    'mengapa kita tidak boleh membayar biaya admin kurir atau bea cukai tambahan',
    'prosedur pelaporan penipuan jual beli online ke call center bank pengirim',
    'bagaimana cara cek apakah akun toko online di instagram itu penipu',
    'hak konsumen saat menerima kiriman paket cod misterius yang tidak dipesan',
    'langkah darurat setelah sadar tertipu penjual fiktif di facebook',
    'cara membuat laporan penipuan belanja online ke spkt kepolisian',
    'panduan menghadapi modus penipuan kurir paket cod palsu di rumah',
];

foreach ($shoppingCases as $sc) {
    foreach ($shoppingFollowUps as $sf) {
        $addScenario("{$sc} {$sf}", 'intent_shopping_cod');
    }
}

// =========================================================================
// 15. INTENT: intent_apk_symptoms (~120 skenario)
// =========================================================================
$symptomDevices = [
    'hp saya',
    'ponsel android saya',
    'layar hp saya',
    'handphone ibu saya',
    'perangkat hp saya',
    'smartphone saya',
    'hp samsung xiaomi oppo vivo saya',
    'layar sentuh ponsel saya',
];

$symptomBehaviors = [
    'tiba-tiba panas sendiri dan layar gerak sendiri tanpa disentuh',
    'muncul pop up hitam aneh dan aplikasi m-banking terbuka sendiri',
    'mengirim sms sendiri ke nomor tidak dikenal secara otomatis',
    'berkedip-kedip sendiri dan tidak bisa dimatikan setelah klik file di wa',
    'baterai cepat terkuras drastis dan koneksi data aktif terus',
    'terkontrol dari jarak jauh seperti ada orang lain yang menggerakkan layar',
    'muncul permintaan izin aksesibilitas yang tidak bisa ditutup',
    'otomatis mengizinkan penerusan panggilan dan membaca sms otp',
    'layarnya gelap tapi terdengar suara notifikasi transaksi bank',
    'tidak bisa menekan tombol hapus aplikasi karena layar berpindah sendiri',
    'panas berlebihan di bagian belakang setelah pasang aplikasi kurir',
    'membuka menu pengaturan dan menonaktifkan play protect sendiri',
    'muncul ikon aplikasi tanpa nama di daftar aplikasi terinstal',
    'tiba-tiba restart sendiri dan meminta pin kunci layar berulang kali',
    'apakah ini tanda hp saya disadap malware remote access trojan apk',
];

foreach ($symptomDevices as $sd) {
    foreach ($symptomBehaviors as $sb) {
        $addScenario("{$sd} {$sb}", 'intent_apk_symptoms');
    }
}

// =========================================================================
// 16. INTENT: intent_advance_fee (~140 skenario)
// =========================================================================
$advanceFeeContexts = [
    'saldo investasi saya di web tertahan tidak bisa withdraw',
    'admin grup telegram menyuruh saya top up lagi karena alasan salah ketik nominal misi',
    'pencairan komisi tugas saya gagal terus dan disuruh bayar pajak 20 persen dulu',
    'mentor trading meminta biaya verifikasi akun karena skor kredit saya dianggap kurang',
    'uang deposit saya membeku di aplikasi tugas dan wajib setor dana talangan untuk mencairkan',
    'saya sudah setor 5 juta di misi berbayar tapi untuk tarik saldo disuruh transfer 10 juta lagi',
    'aplikasi investasi menampilkan saldo keuntungan besar tapi saat ditarik minta biaya admin',
    'akun saya diklaim dibekukan sistem karena melewati batas waktu tugas grup vip',
    'apakah kalau saya transfer uang pajak pencairan maka saldo saya benar-benar akan cair',
    'semua anggota di grup telegram memamerkan bukti penarikan berhasil tapi punya saya tertahan',
];

$advanceFeeQuestions = [
    'apakah saya harus mentransfer uang tambahan agar modal saya kembali',
    'mengapa sistem mereka selalu meminta top up berlipat ganda setiap kali mau withdraw',
    'apakah ini yang disebut modus penipuan advance fee atau pig butchering scam',
    'bagaimana cara melaporkan rekening penampung deposit tugas palsu ini ke bank',
    'apakah anggota grup yang pamer bukti cair itu adalah komplotan penipu sendiri',
    'langkah darurat menghentikan kerugian agar tidak semakin terjerumus setoran baru',
    'cara melapor ke portal iasc ojk atas penipuan investasi dan misi top up',
    'tolong bantu saya sudah kehabisan uang karena disuruh top up terus untuk buka blokir saldo',
    'apakah angka saldo di layar website investasi bodong itu hanya rekayasa penipu',
    'jangan pernah transfer uang tebusan pencairan saldo sepeser pun lagi',
    'bagaimana cara menyelamatkan sisa uang yang baru saja ditransfer ke rekening mentor',
    'prosedur pelaporan situs investasi palsu ke satgas pasti ojk dan cekrekening',
    'mengapa alasan skor kredit menurun di web tugas itu 100 persen bohong',
    'langkah hukum menghadapi komplotan penipu tugas berbayar telegram',
];

foreach ($advanceFeeContexts as $afc) {
    foreach ($advanceFeeQuestions as $afq) {
        $addScenario("{$afc} {$afq}", 'intent_advance_fee');
    }
}

// =========================================================================
// 17. INTENT: intent_emergency_transfer (~180 skenario)
// =========================================================================
$transferBanks = [
    'ke rekening bca penipu',
    'ke rekening mandiri pelaku',
    'lewat brimo ke rekening bri penipu',
    'ke rekening bni atas nama orang penipu',
    'ke rekening bank bsi milik scammer',
    'ke rekening bank cimb permata danamon penipu',
    'ke rekening seabank bank jago blu penipu',
    'lewat scan qris palsu yang dikirim pelaku',
    'karena tertipu surat kenaikan tarif transaksi 150 ribu per bulan',
    'ke rekening penipu dan sekarang saya baru sadar tertipu',
];

$transferActions = [
    'saya baru saja transfer uang 5 juta',
    'saya terlanjur mentransfer dana tabungan saya',
    'tolong saya habis kirim uang barusan',
    'uang saya hilang ditransfer',
    'saya kena tipu dan sudah transfer uang',
    'barusan saya transfer 2 juta',
    'saya tertipu telepon petugas bank palsu lalu transfer',
    'saldo rekening saya terkuras habis ditransfer',
    'bagaimana cara blokir darurat karena saya baru transfer',
    'saya panik baru saja kirim uang',
    'langkah darurat memblokir rekening karena sudah terlanjur bayar',
    'nomor call center bank untuk blokir transfer yang baru terjadi',
    'saya baru saja tertipu pembayaran qris dan transfer bank',
    'tolong bantu blokir rekening tujuan karena saya baru saja transfer',
    'saya sudah terlanjur transfer uang ke komplotan penipu',
    'rekening saya baru saja dipakai mentransfer uang ke penipu',
    'bagaimana cara membekukan rekening penipu karena saya baru transfer',
    'saya menjadi korban penipuan transfer bank beberapa menit yang lalu',
];

foreach ($transferActions as $ta) {
    foreach ($transferBanks as $tb) {
        $addScenario("{$ta} {$tb}", 'intent_emergency_transfer');
    }
}

// =========================================================================
// 18. INTENT: intent_emergency_apk (~120 skenario)
// =========================================================================
$apkFiles = [
    'file undangan pernikahan .apk di whatsapp',
    'aplikasi surat tilang elektronik etle .apk',
    'file foto paket resi kurir j&t jne .apk',
    'file tagihan listrik pln .apk dari nomor tidak dikenal',
    'dokumen surat pajak djp .apk yang dikirim via wa',
    'file pengumuman pps pemilu atau bpjs .apk',
    'aplikasi tidak dikenal berformat .apk dari chat wa',
    'file berbahaya .apk yang meminta izin aksesibilitas dan sms',
];

$apkActions = [
    'saya terlanjur download dan instal',
    'saya baru saja memasang',
    'saya tidak sengaja mengklik dan menginstal',
    'tolong saya sudah pasang',
    'bagaimana cara menghapus dan mengamankan hp karena terlanjur instal',
    'langkah darurat setelah membuka dan memasang',
    'apakah saya harus langsung menyalakan mode pesawat setelah instal',
    'rekening m-banking saya terancam karena saya baru saja instal',
    'cara mencabut izin admin perangkat setelah tidak sengaja pasang',
    'saya panik karena baru saja mengunduh dan membuka',
    'apa tindakan pertama dalam 5 menit setelah memasang',
    'bagaimana cara uninstall paksa',
    'apakah data hp saya disadap setelah terlanjur klik dan pasang',
    'panduan isolasi ponsel darurat setelah menginstal',
    'saya terlanjur memberikan izin akses sms saat membuka',
];

foreach ($apkActions as $aa) {
    foreach ($apkFiles as $af) {
        $addScenario("{$aa} {$af}", 'intent_emergency_apk');
    }
}

// =========================================================================
// 19. INTENT: intent_emergency_otp (~120 skenario)
// =========================================================================
$otpSecrets = [
    'kode otp 6 digit sms ke penipu yang mengaku petugas bank',
    'pin m-banking dan password akun saya kepada penelepon palsu',
    '3 angka cvv di belakang kartu atm debit dan nomor kartu ke link phishing',
    'kode verifikasi rahasia whatsapp dan e-wallet ke orang tak dikenal',
    'kode otp perubahan tarif bank di formulir situs web palsu',
    'kata sandi internet banking dan kode token ke customer service gadungan',
    'kode otp pembatalan transaksi palsu yang diminta lewat telepon',
    'data kartu kredit lengkap beserta kode otp sms kepada scammer',
];

$otpVictims = [
    'saya terlanjur memberikan',
    'saya baru saja menyebutkan',
    'tolong saya tidak sengaja kasih',
    'saya tertipu dan sudah mengirimkan',
    'saya terlanjur mengisi form link phishing dan memasukkan',
    'bagaimana cara memutus sesi perangkat lain karena saya sudah kasih',
    'langkah darurat mengganti pin dan membekukan akun setelah membocorkan',
    'saya panik karena baru saja membacakan',
    'apa yang harus saya lakukan detik ini juga setelah terlanjur kasih',
    'bagaimana cara mengamankan rekening setelah mengisi',
    'saya kena tipu telepon halo bca mandiri bri palsu dan memberikan',
    'cara blokir m-banking segera karena saya terlanjur menyerahkan',
    'apakah penipu bisa langsung menguras saldo setelah saya kasih',
    'tolong panduan darurat penghentian akses akun karena bocor',
    'saya baru sadar telah tertipu memberikan',
];

foreach ($otpVictims as $ov) {
    foreach ($otpSecrets as $os) {
        $addScenario("{$ov} {$os}", 'intent_emergency_otp');
    }
}

// =========================================================================
// 20. INTENT: intent_modus_like & intent_modus_undian (~100 skenario)
// =========================================================================
$jobPhrases = [
    'saya ditawari kerja paruh waktu freelance like dan subscribe video youtube di telegram',
    'apakah tawaran tugas like video tiktok dapat komisi 50 ribu per tugas itu penipuan',
    'saya dimasukkan ke grup telegram misi berbayar review google maps dan shopee',
    'modus kerja sampingan like youtube awalnya dibayar 30 ribu lalu disuruh deposit misi vip',
    'apakah lowongan kerja freelance paruh waktu yang meminta top up modal itu scam',
];
$jobFollows = [
    'bagaimana cara kerja modus penipuan tugas like subscribe ini',
    'apakah saya harus berhenti mengikuti instruksi mentor grup telegram tersebut',
    'mengapa awalnya mereka benar-benar mentransfer uang komisi kecil ke rekening kita',
    'apakah ini jebakan penipuan komisi tugas berbayar',
    'tolong jelaskan tanda bahaya modus freelance like video di telegram',
    'jangan pernah menyetorkan uang deposit untuk menebus misi berbayar',
    'kemana saya harus melaporkan grup telegram penipuan kerja paruh waktu ini',
    'apakah bukti transfer komisi di grup itu palsu',
    'bagaimana jika saya baru menyelesaikan tugas pertama dan belum setor uang',
    'langkah aman keluar dari grup jebakan tugas online palsu',
];
foreach ($jobPhrases as $jp) {
    foreach ($jobFollows as $jf) {
        $addScenario("{$jp} {$jf}", 'intent_modus_like');
    }
}

$lotteryPhrases = [
    'saya mendapat pesan wa menang undian berhadiah 100 juta tapi disuruh bayar pajak pemenang',
    'ada kupon gosok hadiah mobil di dalam kemasan produk yang meminta biaya administrasi bbn',
    'apakah pengumuman pemenang gebyar undian bank yang minta transfer biaya pencairan itu asli',
    'saya dihubungi artis atau influencer di sosmed katanya menang giveaway uang tunai',
    'pesan sms selamat nomor anda terpilih memenangkan hadiah resmi tapi wajib tebus murah',
];
$lotteryFollows = [
    'apakah pemenang undian resmi wajib mentransfer uang pajak hadiah di muka',
    'bagaimana cara membedakan pengumuman undian resmi dengan penipuan hadiah palsu',
    'mengapa penipu selalu meminta biaya materai atau biaya pengesahan notaris palsu',
    'apakah bukti video testimoni pemenang giveaway di instagram itu hasil editan',
    'langkah memverifikasi keaslian program undian melalui call center resmi perusahaan',
    'jangan pernah mentransfer biaya admin atau pajak tebusan hadiah sepeser pun',
    'cara melaporkan nomor pengirim pesan undian palsu ke cekrekening dan ojk',
    'apakah surat keputusan pemenang berlogo pejabat dan kementerian itu palsu',
    'mengapa pajak undian yang sah selalu dipotong langsung dari nilai hadiah',
    'panduan menghadapi modus penipuan klaim hadiah dan giveaway palsu',
];
foreach ($lotteryPhrases as $lp) {
    foreach ($lotteryFollows as $lf) {
        $addScenario("{$lp} {$lf}", 'intent_modus_undian');
    }
}

// =========================================================================
// 21. INTENT: intent_gratitude (~50 skenario)
// =========================================================================
$gratitudeList = [
    'terima kasih banyak min sangat membantu',
    'makasih ya asisten atas penjelasannya',
    'alhamdulillah sekarang saya paham langkah yang harus dilakukan',
    'terima kasih informasinya sangat jelas dan menenangkan',
    'oke siap min makasih banyak panduannya',
    'baik kak terima kasih atas bantuan daruratnya',
    'matur nuwun sanget informasinya',
    'syukron katsiron atas arahannya',
    'thank you so much sangat membantu di saat panik',
    'trims min saya akan segera hubungi bank dan iasc ojk sekarang',
];
foreach ($gratitudeList as $g) {
    $addScenario($g, 'intent_gratitude');
}

// Pastikan tidak ada kata terlarang "Aman" (case-sensitive word boundary \bAman\b)
$corpusData = [
    'version'           => '2.0.0',
    'generated_at'      => '2026-10-31',
    'total_scenarios'   => count($scenarios),
    'synonyms'          => $synonyms,
    'intent_keywords'   => $intentKeywords,
    'domain_vocabulary' => $domainVocabulary,
    'scenarios'         => $scenarios,
];

$export = "<?php\n\ndeclare(strict_types=1);\n\n/**\n * Korpus Skenario NLU & Kamus Semantik Asisten Darurat Scam Gak?\n * Dihasilkan otomatis oleh `scripts/build_assistant_corpus.php`.\n * Total Skenario Terindeks: " . count($scenarios) . "\n */\nreturn " . var_export($corpusData, true) . ";\n";

$targetFile = dirname(__DIR__) . '/config/assistant_corpus.php';
file_put_contents($targetFile, $export);

echo "Berhasil menghasilkan config/assistant_corpus.php dengan " . count($scenarios) . " skenario unik.\n";
