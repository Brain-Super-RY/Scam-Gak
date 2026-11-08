<?php

declare(strict_types=1);

/**
 * Generator dataset skala besar (default: 2.000 sampel unik berbahasa Indonesia: 1.000 scam + 1.000 bukan_scam)
 * mencakup 10 kategori pada docs/dataset-guidelines.md, termasuk hard negatives (OTP resmi, edukasi anti-scam,
 * tagihan sah) untuk menguji performa aplikasi dan skrip evaluasi pada skala ribuan baris.
 *
 * Catatan: baris ditandai source="synthetic_benchmark" agar terpisah jelas dari sampel lapangan asli.
 *
 * Pakai:
 *   php database/generate_large_dataset.php [jumlah_total=2000] [output=tests/dataset.synthetic_2000.csv]
 */

$totalTarget = max(100, (int) ($argv[1] ?? 2000));
$halfTarget = (int) floor($totalTarget / 2);
$outFile = $argv[2] ?? (dirname(__DIR__) . '/tests/dataset.synthetic_2000.csv');

mt_srand(20261024);

$banks = ['BCA', 'BRI', 'Mandiri', 'BNI', 'BSI', 'CIMB', 'Permata', 'Danamon', 'BTN'];
$ewallets = ['DANA', 'OVO', 'GoPay', 'ShopeePay', 'LinkAja'];
$couriers = ['J&T Express', 'JNE', 'SiCepat', 'AnterAja', 'Pos Indonesia', 'Ninja Xpress', 'SPX Express'];
$ShortLinks = ['bit.ly/klaim-dana', 's.id/verif-akun', 'tinyurl.com/cek-data', 't.ly/info-resmi', 'cutt.ly/bonus-ri', 'rebrand.ly/form-klaim'];
$badDomains = ['http://verifikasi-akun.xyz', 'https://info-bantuan.top', 'https://klaim-hadiah.click', 'http://portal-resmi.icu', 'https://cek-status.vip', 'http://layanan-nasabah.live'];
$amountsBig = ['Rp10.000.000', 'Rp25.000.000', 'Rp50.000.000', 'Rp75.000.000', 'Rp100.000.000', '15 juta rupiah', '30 juta rupiah', '50 juta'];
$amountsFee = ['Rp150.000', 'Rp250.000', 'Rp350.000', 'Rp500.000', 'Rp750.000', 'Rp1.000.000', 'Rp1.500.000'];
$amountsLoan = ['Rp1.200.000', 'Rp2.000.000', 'Rp3.500.000', 'Rp5.000.000', 'Rp750.000', 'Rp1.800.000'];
$times = ['dalam 15 menit', 'dalam 30 menit', 'dalam 1 jam', 'dalam 2 jam', 'hari ini juga', 'hari ini terakhir', 'sekarang juga'];
$greetings = ['Halo kak', 'Selamat pagi Bapak/Ibu', 'Selamat siang', 'Yth. Nasabah', 'Permisi kak', 'Info penting', 'Pemberitahuan resmi', 'Perhatian'];
$names = ['Budi', 'Siti', 'Rina', 'Andi', 'Dewi', 'Agus', 'Putri', 'Rizky', 'Fajar', 'Lestari', 'Hendra', 'Nadia'];
$courses = ['Pemrograman Berbasis Web', 'Statistika Probabilitas', 'Metode Numerik', 'Basis Data', 'Kecerdasan Buatan', 'Jaringan Komputer', 'Rekayasa Perangkat Lunak'];
$places = ['perpustakaan kampus', 'ruang lab lantai 3', 'aula fakultas', 'kantin depan', 'ruang rapat gedung B', 'sekretariat himpunan'];
$items = ['sepatu olahraga', 'jaket parasut', 'buku referensi', 'charger laptop', 'kemeja batik', 'tas ransel', 'botol minum', 'lampu meja'];

$pick = static fn (array $arr): string => (string) $arr[array_rand($arr)];

$scamGenerators = [
    'phishing_bank' => static function (int $idx, int $i) use ($pick, $greetings, $banks, $ewallets, $times, $badDomains, $ShortLinks): string {
        $inst = ($idx % 2 === 0) ? 'Bank ' . $pick($banks) : $pick($ewallets);
        $tpls = [
            "{$pick($greetings)}, pihak bank mendeteksi aktivitas mencurigakan pada akun {$inst} Anda. Akun Anda akan diblokir {$pick($times)} bila tidak konfirmasi kode OTP dan PIN melalui {$pick($badDomains)}.",
            "Peringatan keamanan {$inst}: terjadi perubahan tarif transaksi. Segera batalkan dengan mengisi nomor kartu kredit, CVV, dan kode verifikasi SMS di {$pick($ShortLinks)} (ref #{$i}).",
            "Yth. Pengguna {$inst}, akun Anda dibekukan sementara. Kirimkan kode rahasia OTP yang baru masuk ke SMS Anda sekarang juga ke petugas call center agar rekening tidak ditutup permanen (#{$i}).",
            "Kami petugas OJK dan {$inst}. Mohon segera kirim foto KTP, selfie, dan password akun Anda {$pick($times)} untuk pemutihan data nasabah di {$pick($badDomains)}/{$i}.",
            // Subtle scam (hard positive)
            "Yth. Nasabah {$inst}, terdapat pembaruan biaya layanan bulanan menjadi Rp150.000/bulan. Bila tidak setuju, silakan isi formulir pembatalan pada tautan https://form-nasabah-{$i}.com sebelum pukul 21.00.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'hadiah_undian' => static function (int $idx, int $i) use ($pick, $greetings, $banks, $ewallets, $amountsBig, $amountsFee, $ShortLinks, $badDomains): string {
        $sponsor = ($idx % 2 === 0) ? $pick($banks) : $pick($ewallets);
        $tpls = [
            "Selamat! Nomor Anda terpilih menang undian {$sponsor} senilai {$pick($amountsBig)}. Klaim hadiah sekarang juga di {$pick($ShortLinks)} dengan menyiapkan kode OTP (kupon #{$i}).",
            "{$pick($greetings)}, Anda menang giveaway resmi {$pick($amountsBig)}! Untuk pencairan hadiah, silakan transfer dulu biaya administrasi dan pajak sebesar {$pick($amountsFee)} hari ini juga (#{$i}).",
            "Pengumuman pemenang undian berhadiah #{$i}: Anda terpilih mendapatkan uang tunai {$pick($amountsBig)}. Hubungi kami via wa.me/628120000{$i} dan kirim foto KTP serta nomor rekening.",
            "Selamat Anda terpilih sebagai pemenang poin loyalitas {$sponsor} sebesar {$pick($amountsBig)}. Konfirmasi di {$pick($badDomains)} dalam 2 jam sebelum hangus (#{$i}).",
            // Subtle scam (hard positive)
            "Halo kak, akun belanja kakak mendapatkan apresiasi pelanggan aktif bulan ini berupa saldo belanja {$pick($amountsBig)}. Silakan konfirmasi penerimaan di https://apresiasi-pelanggan-{$i}.com.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'lowongan_palsu' => static function (int $idx, int $i) use ($pick, $greetings, $amountsFee, $ShortLinks): string {
        $daily = ($idx % 3 + 1) * 500;
        $weekly = ($idx % 4 + 3);
        $tpls = [
            "{$pick($greetings)}, lowongan kerja santai dari rumah tanpa pengalaman dan tanpa interview! Tugas like dan subscribe menghasilkan {$daily} ribu per hari. Hubungi kami lewat via telegram t.me/rekrut_{$i}.",
            "Rekrutmen online staf paruh waktu: penghasilan {$weekly} juta per minggu, kerja dari rumah tanpa seleksi. Wajib bayar dulu biaya pendaftaran dan seragam sebesar {$pick($amountsFee)} (#{$i}).",
            "Butuh tambahan penghasilan? Tugas follow dan review toko online, komisi 3 juta sehari pasti cair. Chat pribadi ke wa.me/62857000{$i} dan siapkan deposit awal {$pick($amountsFee)}.",
            "Panggilan kerja online #{$i}: diterima langsung tanpa wawancara! Gaji 8 juta per minggu. Segera transfer biaya administrasi pelatihan {$pick($amountsFee)} melalui {$pick($ShortLinks)}.",
            // Subtle scam (hard positive)
            "Panggilan interview PT Nusantara Karya #{$i}: Anda lolos tahap administrasi. Untuk reservasi tiket pesawat dan hotel keberangkatan, silakan lunasi talangan ke agen travel yang ditunjuk.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'impersonasi_kenalan' => static function (int $idx, int $i) use ($pick, $names, $amountsLoan): string {
        $name = $pick($names);
        $tpls = [
            "Halo, ini nomor baru saya ({$name}), nomor WA lama sudah tidak aktif. Tolong transfer dulu {$pick($amountsLoan)} ke rekening ini ya, mendesak banget nanti malam saya ganti (#{$i}).",
            "Assalamualaikum, nomor aku ganti baru ya. Bisa minta tolong pinjami uang {$pick($amountsLoan)} sekarang juga? Lagi ada musibah mendadak, tolong jangan telepon dulu langsung transfer aja (#{$i}).",
            "Kak, ini nomor WA baru aku ({$name}). Tolong transfer dulu {$pick($amountsLoan)} buat bayar rumah sakit, darurat sekali dalam 30 menit harus lunas (#{$i}).",
            "Bro, simpan nomor baru saya ya. Tolong pinjam dulu {$pick($amountsLoan)} buat talangan supplier hari ini juga, besok pagi pasti saya kembalikan lebih (#{$i}).",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'paket_kurir' => static function (int $idx, int $i) use ($pick, $couriers, $amountsFee, $badDomains): string {
        $courier = $pick($couriers);
        $tpls = [
            "Pihak kurir {$courier}: paket Anda dengan resi ID{$i}992 tertahan karena alamat rusak. Silakan pasang aplikasi cek resi dari file apk yang kami kirim di WA ini.",
            "Halo kak, saya kurir {$courier}. Paket kamu tidak bisa diantar hari ini. Mohon unduh aplikasi dan buka file apk foto paket berikut untuk konfirmasi ulang alamat (#{$i}).",
            "Pemberitahuan pihak bea cukai & {$courier}: paket Anda ditahan karena belum lunas pajak. Segera transfer dulu biaya pengiriman dan denda sebesar {$pick($amountsFee)} dalam 1 jam atau akan dilaporkan (#{$i}).",
            "Paket Anda dari luar negeri tertahan di gudang {$courier} (#{$i}). Klik {$pick($badDomains)} dan install aplikasi pelacakan resmi serta masukkan PIN mobile banking Anda.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'investasi' => static function (int $idx, int $i) use ($pick, $greetings, $amountsFee, $ShortLinks): string {
        $profit = ($idx % 5 + 2);
        $tpls = [
            "{$pick($greetings)}, program titip dana investasi modal kecil {$pick($amountsFee)} dijamin pasti untung {$profit} juta per hari! 100% aman tanpa risiko, daftar di {$pick($ShortLinks)} (#{$i}).",
            "Peluang emas trading otomatis: jaminan profit {$profit}0 juta seminggu tanpa resiko rugi! Cukup deposit dulu {$pick($amountsFee)} hari ini juga dan hubungi kami via telegram (#{$i}).",
            "Investasi saham & kripto VIP #{$i}: modal kecil hasil maksimal, pasti cair {$profit} juta sehari. Segera transfer uang muka ke rekening admin sebelum kuota ditutup!",
            "Bergabunglah di grup investasi tanpa modal besar #{$i}: jaminan untung 100% profit dalam 3 jam! Japri admin di wa.me/62819000{$i} dan bayar biaya pendaftaran.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'pinjol' => static function (int $idx, int $i) use ($pick, $amountsBig, $amountsFee, $ShortLinks, $badDomains): string {
        $tpls = [
            "Pinjaman online resmi dana cair 5 menit hingga {$pick($amountsBig)} tanpa BI checking, tanpa jaminan, dan tanpa survei! Bunga 0%, klik {$pick($ShortLinks)} (#{$i}).",
            "Butuh dana darurat? Pinjol kilat cair cepat 10 menit tanpa survey! Cukup kirim foto KTP dan selfie lalu transfer dulu biaya admin pencairan {$pick($amountsFee)} (#{$i}).",
            "Penawaran khusus pinjaman dana cair {$pick($amountsBig)} tanpa jaminan apa pun (#{$i}). Unduh aplikasi via file apk di {$pick($badDomains)} dan isi nomor rekening serta PIN Anda.",
            "Pinjaman instan langsung cair hari ini juga tanpa BI checking (#{$i}). Hubungi kami di wa.me/62877000{$i}, bayar deposit asuransi {$pick($amountsFee)} di muka.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'belanja_online' => static function (int $idx, int $i) use ($pick, $items, $amountsFee, $ShortLinks, $badDomains): string {
        $item = $pick($items);
        $tpls = [
            "Halo kak, pesanan {$item} (#{$i}) stoknya kosong. Untuk pengembalian dana, silakan klik {$pick($badDomains)} dan masukkan kode OTP serta PIN e-wallet kakak sekarang juga.",
            "Promo cuci gudang {$item} diskon 90% hari ini terakhir! Transaksi langsung di luar aplikasi, transfer dulu uang muka {$pick($amountsFee)} ke rekening pribadi admin via japri wa.me/62813000{$i} (#{$i}).",
            "Pihak toko resmi: Anda mendapat cashback belanja {$item} (#{$i}). Segera klaim hadiah dalam 15 menit melalui {$pick($ShortLinks)} dengan mengisi nomor kartu kredit dan CVV.",
            "Maaf kak, sistem kurir salah input ongkir pesanan {$item} (#{$i}). Mohon bayar dulu biaya administrasi pembatalan {$pick($amountsFee)} agar akun belanja kamu tidak diblokir permanen.",
        ];
        return $tpls[$idx % count($tpls)];
    },
];

$legitGenerators = [
    'notifikasi_sah' => static function (int $idx, int $i) use ($pick, $banks, $ewallets, $couriers, $courses, $items): string {
        $otp = str_pad((string) (($i * 7919) % 1000000), 6, '0', STR_PAD_LEFT);
        $tpls = [
            // Hard negative (memuat kata OTP secara sah)
            "Kode OTP {$pick($ewallets)} kamu adalah {$otp} (berlaku 5 menit). JANGAN BAGIKAN kode ini kepada siapa pun, termasuk pihak yang mengaku petugas {$pick($ewallets)}.",
            "Info {$pick($banks)}: transaksi pembayaran QRIS sebesar Rp" . (($i % 90 + 10) * 1000) . " pada " . date('d/m') . " berhasil. Saldo Anda aman.",
            "Pesanan {$pick($items)} (#INV-{$i}) telah dikirim melalui {$pick($couriers)}. Pantau status pengiriman langsung melalui menu Pesanan Saya di aplikasi resmi.",
            "Pengingat tagihan listrik PLN bulan ini untuk ID Pelanggan #5300{$i} jatuh tempo tanggal 20. Pembayaran dapat dilakukan lewat ATM atau aplikasi resmi.",
            // Hard negative (edukasi anti-scam)
            "Edukasi keamanan digital #{$i}: waspadai penipuan yang meminta kode rahasia atau mengarahkan ke tautan tidak dikenal. Selalu cek lewat kanal resmi.",
            "Tim HRD membuka lowongan staf teknologi informasi (kode posisi IT-{$i}). Silakan kirim CV ke karir@perusahaan.co.id sebelum akhir bulan. Seluruh tahapan seleksi tidak dipungut biaya apa pun.",
            "Notifikasi akademik: jadwal ujian mata kuliah {$pick($courses)} kelas {$i} dapat dilihat pada portal SIAKAD kampus mulai besok pagi.",
            "Terima kasih telah berbelanja {$pick($items)} di toko resmi kami (pesanan #{$i}). Jika ada kendala, gunakan fitur pusat resolusi di dalam aplikasi.",
            "Pengumuman perpustakaan #{$i}: peminjaman buku referensi Anda jatuh tempo besok. Silakan perpanjang melalui katalog daring perpustakaan.",
            "Notifikasi sistem #{$i}: pencadangan data mingguan selesai dilakukan pada pukul 02.00 WIB tanpa kendala.",
        ];
        return $tpls[$idx % count($tpls)];
    },
    'pesan_biasa' => static function (int $idx, int $i) use ($pick, $names, $courses, $places, $items): string {
        $name = $pick($names);
        $course = $pick($courses);
        $place = $pick($places);
        $item = $pick($items);
        $hour = ($i % 9) + 8;
        $tpls = [
            "Halo {$name}, besok rapat kelompok {$course} jadi jam {$hour}.00 di {$place} ya. Jangan lupa bawa catatan bab {$i}.",
            "Bu, nanti pulang kuliah aku mampir warung beli beras dan sayur ya. Titipannya sudah dicatat semua (#{$i}).",
            "Mas {$name}, pesanan katering untuk acara hari Sabtu sejumlah " . (($i % 40) + 20) . " kotak sudah kami siapkan. Terima kasih sudah memesan di warung kami.",
            "Teman-teman, materi presentasi {$course} pertemuan ke-" . (($i % 14) + 1) . " sudah diunggah ke folder kelas ya (#{$i}).",
            "Jangan lupa iuran kas kelas bulan ini Rp20.000 dikumpulkan ke bendahara ({$name}) waktu praktikum di {$place} (#{$i}).",
            "Kak {$name}, paket {$item} titipan kemarin sudah sampai di rumah dan diterima oleh ayah dengan baik (#{$i}).",
            "Selamat ulang tahun {$name}! Semoga sehat selalu, lancar skripsinya, dan sukses terus ke depannya (#{$i}).",
            "Pak, laporan penjualan toko cabang ke-{$i} hari ini sudah saya rekap di buku kas. Besok pagi saya serahkan waktu toko buka.",
        ];
        return $tpls[$idx % count($tpls)];
    },
];

$out = fopen($outFile, 'wb');
if ($out === false) {
    fwrite(STDERR, "Gagal membuka file output: {$outFile}\n");
    exit(1);
}

fputcsv($out, ['text', 'label', 'category', 'source', 'annotator'], ',', '"', '');

$scamCats = array_keys($scamGenerators);
$numScamCats = count($scamCats);
$scamCount = 0;
for ($i = 1; $i <= $halfTarget; $i++) {
    $cat = $scamCats[($i - 1) % $numScamCats];
    $idx = intdiv($i - 1, $numScamCats);
    $text = $scamGenerators[$cat]($idx, $i);
    fputcsv($out, [$text, 'scam', $cat, 'synthetic_benchmark', 'generator_v1'], ',', '"', '');
    $scamCount++;
}

$legitCats = array_keys($legitGenerators);
$numLegitCats = count($legitCats);
$legitCount = 0;
for ($i = 1; $i <= ($totalTarget - $halfTarget); $i++) {
    $cat = $legitCats[($i - 1) % $numLegitCats];
    $idx = intdiv($i - 1, $numLegitCats);
    $text = $legitGenerators[$cat]($idx, $i);
    fputcsv($out, [$text, 'bukan_scam', $cat, 'synthetic_benchmark', 'generator_v1'], ',', '"', '');
    $legitCount++;
}

fclose($out);
echo "Selesai membuat dataset: {$outFile} ({$scamCount} scam + {$legitCount} bukan_scam = " . ($scamCount + $legitCount) . " baris).\n";
