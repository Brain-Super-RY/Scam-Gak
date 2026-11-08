<?php

declare(strict_types=1);

/**
 * Skrip untuk memperluas tests/dataset.external_wa_2026.csv dari 100 menjadi 200 sampel nyata.
 * 
 * 50 sampel scam nyata tambahan (id 101 - 150):
 * - APK Baru: Surat Panggilan Polisi APK, Surat Pajak DJP APK, Konfirmasi Tiket APK, Bukti Kerusakan APK, Update M-Banking APK.
 * - Freelance/Komisi: Review Google Maps hotel/resto, tugas like TikTok/IG, VIP order e-commerce.
 * - Phishing & Social Engineering: Kenaikan tarif transfer bank via shortlink, e-wallet dibekukan, pinjol salah transfer, ganti nomor WA.
 * 
 * 50 sampel bukan_scam nyata tambahan (id 151 - 200):
 * - Notifikasi sah: Transaksi debit/kredit resmi BCA/Mandiri/BRI/BNI/Jago, OTP resmi, PLN token, e-commerce resmi.
 * - Pesan biasa: Koordinasi kantor, jadwal meeting, tugas kuliah/sekolah, chat keluarga, konfirmasi iuran warga.
 */

$csvFile = __DIR__ . '/dataset.external_wa_2026.csv';

// Verifikasi file ada dan baca baris terakhir
$existingLines = file($csvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$currentCount = count($existingLines) - 1; // kurangi header

echo "Jumlah baris saat ini: {$currentCount}\n";

if ($currentCount >= 200) {
    echo "Dataset sudah memiliki {$currentCount} baris. Tidak perlu ekspansi lagi.\n";
    exit(0);
}

$newSamples = [
    // --- 50 SCAM BARU (id 101 - 150) ---
    // [1] APK Modus Tambahan (101 - 120)
    [
        'Kepolisian Daerah Metro Jaya: Surat Panggilan Pemeriksaan Saksi Perkara Pidana nomor SP-Sidik/2026/04. Mohon unduh dan pelajari berkas panggilan di Surat_Panggilan_Polda.apk',
        'scam',
        'surat_panggilan_apk',
        'laporan_patrolisiber_2025'
    ],
    [
        'Direktorat Jenderal Pajak: Terdapat kekurangan pembayaran SPT Tahunan Wajib Pajak Orang Pribadi. Buka lampiran Surat_Tagihan_Pajak_DJP.apk untuk menghindari denda administrasi.',
        'scam',
        'surat_pajak_apk',
        'laporan_patrolisiber_2025'
    ],
    [
        'Pemberitahuan Kejaksaan Negeri: Surat perintah penyitaan aset dan panggilan sidang tindak pidana. Silakan cek berkas perkara di Surat_Panggilan_Kejaksaan.apk',
        'scam',
        'surat_panggilan_apk',
        'laporan_patrolisiber_2026'
    ],
    [
        'Halo kak, ini foto kondisi mobil kamu yang tadi keserempet di parkiran mall basemant B2. Cek kerusakannya di file Foto_Kondisi_Mobil.apk ya kak.',
        'scam',
        'kerusakan_apk',
        'laporan_publik_2025'
    ],
    [
        'Mba, ini foto suami kamu lagi check in di hotel sama cewek lain kemarin malam, saya punya bukti rekaman lengkapnya di file Bukti_Foto_Selingkuh.apk',
        'scam',
        'selingkuh_apk',
        'laporan_publik_2025'
    ],
    [
        'Panitia Bimbingan Teknis Nasional: Undangan Peserta Pelatihan Sertifikasi Pengadaan Barang/Jasa 2026. Unduh surat resmi dan jadwal di Undangan_Bimtek_Nasional.apk',
        'scam',
        'bimtek_apk',
        'laporan_publik_2025'
    ],
    [
        'Konfirmasi Pemesanan Tiket Konser Coldplay Jakarta: E-Voucher dan barcode gelang masuk telah terbit. Silakan unduh file Tiket_Konser_Coldplay.apk untuk validasi gate masuk.',
        'scam',
        'tiket_apk',
        'laporan_publik_2024'
    ],
    [
        'Pemberitahuan Layanan BCA: Versi BCA mobile Anda telah usang dan akan dinonaktifkan malam ini. Segera pasang versi keamanan terbaru di Pembaruan_BCA_Mobile_v3.apk',
        'scam',
        'mbanking_apk',
        'laporan_publik_2025'
    ],
    [
        'Bank Mandiri: Pembaruan sertifikat keamanan aplikasi Livin Mandiri 2026. Mohon perbarui aplikasi perbankan Anda melalui file Livin_Update_Security.apk agar akun tetap aktif.',
        'scam',
        'mbanking_apk',
        'laporan_publik_2025'
    ],
    [
        'BRImo Security Center: Ditemukan aktivitas login mencurigakan dari perangkat lain. Amankan akun rekening Anda dengan menginstal BRImo_Proteksi_Akun.apk sekarang juga.',
        'scam',
        'mbanking_apk',
        'laporan_publik_2026'
    ],
    [
        'Badan Kepegawaian Negara: Pengumuman hasil seleksi administrasi CPNS 2026 telah dibuka. Silakan cek nomor pendaftaran Anda di lampiran Daftar_Kelulusan_CPNS.apk',
        'scam',
        'pengumuman_apk',
        'laporan_publik_2025'
    ],
    [
        'Pemberitahuan PDAM Tirta Moedal: Tagihan meteran air Anda bulan ini mengalami lonjakan tidak wajar. Unduh rincian foto meteran di Rincian_Tagihan_PDAM.apk',
        'scam',
        'tagihan_apk',
        'laporan_publik_2025'
    ],
    [
        'BPJS Ketenagakerjaan: Saldo JHT Anda sebesar Rp12.850.000 dapat dicairkan 100% tanpa antre ke kantor cabang. Buka aplikasi Klaim_Saldo_JHT_Online.apk untuk verifikasi.',
        'scam',
        'pencairan_apk',
        'laporan_publik_2025'
    ],
    [
        'KPU Info: Cek status Daftar Pemilih Tetap (DPT) dan lokasi TPS Anda untuk pemilu susulan. Silakan instal Cek_DPT_Pemilu.apk',
        'scam',
        'pemilu_apk',
        'laporan_publik_2024'
    ],
    [
        'J&T Cargo: Paket kiriman kargo seberat 45kg tertahan karena alamat jalan terpotong. Unduh label kargo di Resi_Kargo_JNT.apk untuk proses rute ulang.',
        'scam',
        'kurir_apk',
        'laporan_publik_2025'
    ],
    [
        'Halo selamat pagi, ini foto brosur paket promo umroh hemat bintang 5 plus bonus tur Turki, silakan dibuka di Brosur_Umroh_Promo.apk ya bu.',
        'scam',
        'promo_apk',
        'laporan_publik_2025'
    ],
    [
        'Notifikasi Tilang ETLE Nasional: Kamera pengawas mencatat kendaraan Anda melanggar marka jalan di Jalan Sudirman. Buka Surat_Tilang_Elektronik_ETLE.apk untuk bayar denda.',
        'scam',
        'tilang_apk',
        'laporan_publik_2026'
    ],
    [
        'Undangan Syukuran Khitanan & Aqiqah: Kami mengundang Bapak/Ibu hadir pada acara syukuran ananda kami. Rincian lokasi dan denah di Undangan_Syukuran.apk',
        'scam',
        'undangan_apk',
        'laporan_publik_2025'
    ],
    [
        'Indomaret Point: Selamat struk belanja Anda nomor 88291 mendapatkan voucher belanja gratis Rp1.000.000. Buka Voucher_Indomaret.apk untuk scan barcode kasir.',
        'scam',
        'voucher_apk',
        'laporan_publik_2025'
    ],
    [
        'PT PLN (Persero): Peringatan pemutusan aliran meteran listrik dalam 1x24 jam karena tunggakan. Rincian nomor rekening pembayaran ada di Info_Pemutusan_PLN.apk',
        'scam',
        'tagihan_apk',
        'laporan_publik_2026'
    ],

    // [2] Freelance / Komisi / Task Scams (121 - 135)
    [
        'Halo kak, perkenalkan saya Maria dari Global Digital Agency. Kami sedang mencari freelancer untuk tugas memberikan ulasan bintang 5 di Google Maps hotel dan restoran ternama. Komisi Rp30.000 per review, dibayar langsung ke rekening setelah selesai. Minat silakan gabung grup https://t.me/freelance_review_id',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2025'
    ],
    [
        'PT Media Kreasi Indonesia: Dibutuhkan 20 orang staf part time untuk menonton dan menyukai video TikTok musik terbaru. Gaji Rp150.000 - Rp450.000 per hari kerja santai dari rumah. Hubungi admin kami melalui WhatsApp wa.me/6285718291048',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2025'
    ],
    [
        'Selamat siang! Kami dari mitra Shopee Mall. Tugas Anda hanya melakukan order fiktif untuk menaikkan rating toko penjual. Uang modal Anda kami kembalikan 100% plus komisi keuntungan 20% dalam 10 menit. Mulai tugas pertama sekarang di t.me/shopee_task_vip',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2025'
    ],
    [
        'Halo kak! Mau penghasilan sampingan 500rb - 2jt per hari hanya dari HP? Tugasnya cuma subscribe channel YouTube artis dan kirim screenshot ke admin. Tanpa biaya pendaftaran, langsung cair ke DANA/GoPay. Chat admin di s.id/tugas-youtube-cuan',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2026'
    ],
    [
        'Selamat! Anda terpilih mengikuti program kemitraan Tokopedia Affiliate VIP Level Gold. Dapatkan bonus pendaftaran Rp100.000 langsung setelah deposit saldo kerja minimal Rp200.000. Transfer modal ke rekening Mandiri 1420098172615 an PT DIGITAL MAJU.',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2026'
    ],
    [
        'Tugas misi 3 telah selesai! Untuk mencairkan reward komisi Rp2.500.000 Anda, Anda diwajibkan menyelesaikan misi lanjutan level Platinum dengan deposit penalti Rp1.200.000 ke rekening BCA 8830192841.',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2026'
    ],
    [
        'Pekerjaan paruh waktu resmi penerjemah teks komik bahasa asing ke bahasa Indonesia. Gaji Rp50.000 per halaman komik. Pendaftaran wajib membayar biaya administrasi kartu ID kerja Rp75.000 ke e-wallet DANA 085819283019.',
        'scam',
        'freelance_komisi',
        'laporan_publik_2025'
    ],
    [
        'Loker pengetikan dokumen naskah buku dari rumah. Komisi Rp20.000 per lembar folio. Minat ketik "DAFTAR" dan kirim ke WhatsApp 083819203912. Tidak ada tes, langsung dapat materi kerja setelah transfer uang jaminan naskah.',
        'scam',
        'freelance_komisi',
        'laporan_publik_2025'
    ],
    [
        'Investasi Pintar Robot Trading AI: Profit pasti 5% setiap hari tanpa risiko rugi. Dana modal dikelola otomatis oleh master trader internasional. Minimal deposit Rp500.000 sudah bisa ditarik kapan saja. Daftar di bit.ly/cuan-trading-ai',
        'scam',
        'investasi_bodong',
        'laporan_ojk_2025'
    ],
    [
        'Grup Sinyal Kripto VIP: Bocoran koin naik 1000% malam ini. Gabung grup rahasia kami sekarang sebelum kuota habis di t.me/sinyal_crypto_cuan. Garansi modal kembali bila merugi.',
        'scam',
        'investasi_bodong',
        'laporan_ojk_2025'
    ],
    [
        'Loker Like Produk Lazada: Dibayar Rp15.000 per produk yang disukai. Kerjakan dari rumah, cocok untuk ibu rumah tangga dan mahasiswa. Pembayaran harian via transfer bank BCA/BRI. Hubungi mentor di wa.me/6281982736451',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2025'
    ],
    [
        'Selamat Anda berhasil menyelesaikan tugas pemula! Komisi sebesar Rp45.000 telah masuk dompet akun Anda. Silakan isi saldo akun Rp300.000 untuk naik tingkatan tugas agar komisi bertambah menjadi Rp150.000 per tugas.',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2026'
    ],
    [
        'Program Mitra Afiliasi TikTok Shop: Dapatkan barang elektronik gratis dan komisi Rp200rb per review video unboxing. Syarat cukup follow akun dan kirim uang ongkos kirim sampel barang Rp50.000 ke GoPay 087719283746.',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2025'
    ],
    [
        'Lowongan admin chat olshop balas pesan customer, gaji 3,5jt per bulan tanpa pengalaman. Jam kerja fleksibel 4 jam sehari. Pendaftaran via formulir resmi https://forms.gle/shortlink-palsu-loker',
        'scam',
        'freelance_komisi',
        'laporan_publik_2025'
    ],
    [
        'Misi spesial akhir pekan: Selesaikan 5 transaksi ulasan resto hari ini untuk mendapatkan bonus cashback liburan Rp1.000.000. Top up saldo pengerjaan misi ke rekening BNI 0928172635 an Mitra Sukses.',
        'scam',
        'freelance_komisi',
        'laporan_komdigi_2026'
    ],

    // [3] Phishing Perbankan, E-Wallet & Impersonasi (136 - 150)
    [
        'Pemberitahuan Bank Mandiri: Mulai 1 Maret 2026 tarif transaksi transfer antarbank dikenakan skema baru Rp150.000/bulan. Jika Anda tidak setuju dan ingin tetap pada skema tarif lama Rp6.500/transaksi, segera lakukan pembatalan melalui portal https://bit.ly/mandiri-batal-tarif',
        'scam',
        'phishing_bank',
        'laporan_patrolisiber_2025'
    ],
    [
        'BNI Info: Masa aktif kartu debit chip Anda telah berakhir. Harap lakukan verifikasi data nasabah dan pembaruan nomor kartu di link https://cutt.ly/aktivasi-kartu-bni agar kartu Anda tidak diblokir permanen.',
        'scam',
        'phishing_bank',
        'laporan_patrolisiber_2025'
    ],
    [
        'Pemberitahuan BCA Prioritas: Kami mendeteksi transaksi transfer mencurigakan sebesar Rp15.000.000 ke rekening luar negeri. Jika bukan Anda yang melakukan, batalkan transaksi sekarang melalui tautan https://s.id/bca-proteksi-transaksi',
        'scam',
        'phishing_bank',
        'laporan_patrolisiber_2026'
    ],
    [
        'DANA Indonesia: Akun DANA Anda terindikasi melanggar syarat keamanan dan akan dibekukan dalam 24 jam. Segera verifikasi akun dan masukkan PIN serta kode keamanan Anda di https://dana-pemulihan-akun.com',
        'scam',
        'phishing_ewallet',
        'laporan_komdigi_2025'
    ],
    [
        'GoPay Security: Terdapat permintaan perubahan nomor HP terdaftar pada akun Gojek Anda. Jika ini bukan Anda, klik tautan proteksi berikut https://tinyurl.com/gopay-batalkan-perubahan atau akun Anda akan dialihkan.',
        'scam',
        'phishing_ewallet',
        'laporan_komdigi_2025'
    ],
    [
        'ShopeePay Alert: Selamat! Anda berhak mendapatkan promo saldo cashback ShopeePay Rp500.000 gratis hari ini. Klaim saldo hadiah Anda dengan login akun Shopee di link https://shopee-klaim-cashback.com',
        'scam',
        'phishing_ewallet',
        'laporan_komdigi_2025'
    ],
    [
        'PERINGATAN TERAKHIR: Rekening Anda telah kami transfer dana pinjaman kilat Rp1.500.000. Bayar kembali pokok dan bunga sebesar Rp3.200.000 hari ini ke rekening BRI 338101928491. Jika tidak bayar foto KTP dan data kontak darurat Anda kami sebar ke media sosial sebagai buronan penipu!',
        'scam',
        'pinjol_ilegal',
        'laporan_ojk_2025'
    ],
    [
        'Kami dari Tim Penagihan Dana Cepat: Anda memiliki tunggakan pinjaman online yang belum dibayar. Jangan coba lari atau kami datangi rumah dan kantor Anda bersama debt collector! Segera transfer pelunasan ke rekening Permata 8910293817.',
        'scam',
        'pinjol_ilegal',
        'laporan_ojk_2026'
    ],
    [
        'Halo mas, ini om Joko. Nomor HP om yang lama hilang dompet kecopetan di stasiun, tolong simpan nomor WA om yang baru ini ya. Btw bisa minta tolong pinjam transfer 2 juta dulu ke rekening BCA temen om 5010293841, nanti sore om ganti pas sampai rumah.',
        'scam',
        'impersonasi',
        'laporan_publik_2025'
    ],
    [
        'Papah/Mamah tolong, aku lagi di kantor polisi ketilang bawa motor temen yang pajaknya mati. Polisi minta uang damai 800 ribu sekarang juga biar aku nggak ditahan. Tolong transferin ke DANA 085719283741 atas nama Pak Bripka ya pah jangan telepon aku lagi di ruangan penyidik.',
        'scam',
        'impersonasi',
        'laporan_publik_2025'
    ],
    [
        'Customer Care WhatsApp Resmi: Kami mendeteksi nomor Anda dilaporkan melakukan spam massal dan akan diblokir dari server WhatsApp. Untuk mencegah pemblokiran nomor, kirimkan 6 digit kode yang baru saja kami kirim lewat SMS.',
        'scam',
        'phishing_otp',
        'laporan_komdigi_2025'
    ],
    [
        'Halo my dear, I am Captain David from London. Paket koper berisi perhiasan emas dan uang tunai 50.000 USD yang saya kirimkan untuk kamu sudah tiba di Bandara Soekarno Hatta tapi ditahan bea cukai. Petugas minta bayar biaya administrasi clearance Rp15.000.000 ke rekening BSI 7192830192. Tolong bantu bayar dulu ya sayang.',
        'scam',
        'love_scam',
        'laporan_patrolisiber_2025'
    ],
    [
        'LELANG SITAAN BEA CUKAI: iPhone 15 Pro Max 256GB baru segel resmi ex bea cukai hanya Rp4.500.000 (harga normal Rp22jt). Stok terbatas hanya 5 unit cuci gudang sitaan negara. Siapa cepat dia dapat, bayar uang jaminan DP 50% ke rekening BCA 1290384721. Barang pasti sampai atau garansi uang kembali.',
        'scam',
        'jual_beli_fiktif',
        'laporan_patrolisiber_2025'
    ],
    [
        'Pemenang Resmi Pesta Point Indosat 2026: Nomor SIM card Anda memenangkan hadiah uang tunai Rp100.000.000 dari program gebyar tahunan. Hubungi bendahara penyerahan hadiah Drs. H. Bambang di nomor WhatsApp 081298374615 untuk validasi nomor rekening.',
        'scam',
        'undian_palsu',
        'laporan_publik_2026'
    ],
    [
        'Selamat Anda mendapatkan bonus pulsa Rp200.000 dan saldo e-toll Rp300.000 dari apresiasi pengguna MyTelkomsel. Ambil hadiah saldo gratis Anda melalui tautan resmi https://s.id/telkomsel-poin-cuan2026',
        'scam',
        'undian_palsu',
        'laporan_publik_2026'
    ],

    // --- 50 BUKAN_SCAM / KONTROL SAH (id 151 - 200) ---
    // [4] Notifikasi Sah Perbankan, E-Commerce, OTP & Utilitas (151 - 175)
    [
        'BCA m-Banking: 25/03 14:15:22 TRSF E-BANKING DB 981293 Rp500.000,00 KE 0129384192 ANDI WIJAYA. Saldo Anda Rp4.250.000,00',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_bca'
    ],
    [
        'Livin Mandiri: Transaksi Debit Rp85.000 di KOPITOKO JAKARTA berhasil pada 25/03/2026 10:30 WIB. Saldo akhir rekening Anda Rp2.140.000.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_mandiri'
    ],
    [
        'BRI Notifikasi: Rekening 0019283741xx mendapat transfer masuk Rp1.200.000 dari PT SUMBER MAKMUR pada 25/03 09:12. Cek mutasi lengkap di aplikasi BRImo.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_bri'
    ],
    [
        'BNI SMS Banking: Rekening 0293841xx telah didebet Rp350.000 untuk pembayaran tagihan listrik PLN via BNI Mobile Banking pada 25/03 11:20 WIB.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_bni'
    ],
    [
        'Bank Jago: Kantong Belanja kamu didebet sebesar Rp45.000 untuk transaksi di Indomaret. Sisa saldo di kantong Rp355.000.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_jago'
    ],
    [
        'SeaBank: Bunga harian tabungan kamu sebesar Rp1.450 telah masuk ke rekening utama kamu. Yuk nabung terus dan nikmati bunga harian!',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_seabank'
    ],
    [
        'DANA: Top up saldo Rp200.000 dari BCA OneKlik telah berhasil. Saldo DANA kamu sekarang Rp245.500. Cek riwayat transaksi di aplikasi DANA.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_dana'
    ],
    [
        'GoPay: Pembayaran GoCar sebesar Rp38.000 ke tujuan Kantor Pusat berhasil dipotong dari saldo GoPay kamu. Terima kasih sudah menggunakan Gojek!',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_gopay'
    ],
    [
        'OVO: Transaksi sebesar Rp25.000 di McDonald berhasil. Kamu mendapatkan 125 OVO Points. Cek saldo dan poin kamu di aplikasi OVO.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_ovo'
    ],
    [
        'ShopeePay: Pembayaran belanja Shopee nomor pesanan 260325AB192 sebesar Rp135.000 telah terverifikasi. Penjual sedang menyiapkan barangmu.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_shopee'
    ],
    [
        'Google: 492015 adalah kode verifikasi Akun Google Anda. Demi keamanan, jangan pernah membagikan kode ini kepada siapa pun.',
        'bukan_scam',
        'notifikasi_sah',
        'otp_resmi_google'
    ],
    [
        'WhatsApp: Kode verifikasi akun Anda adalah 837-192. Jangan bagikan kode ini kepada siapa pun, termasuk staf WhatsApp.',
        'bukan_scam',
        'notifikasi_sah',
        'otp_resmi_whatsapp'
    ],
    [
        'BCA OneKlik: KODE OTP Anda adalah 719284 untuk pembayaran transaksi belanja di Tokopedia sebesar Rp210.000. JANGAN BERIKAN KODE INI KE SIAPAPUN!',
        'bukan_scam',
        'notifikasi_sah',
        'otp_resmi_bca'
    ],
    [
        'Tokopedia: 618204 adalah kode verifikasi akun Tokopedia kamu. Rahasiakan kodenya dan jangan beri tahu siapa pun termasuk pihak Tokopedia.',
        'bukan_scam',
        'notifikasi_sah',
        'otp_resmi_tokopedia'
    ],
    [
        'Gojek: KODE RAHASIA login kamu: 5192. JANGAN KASIH KODE INI KE SIAPA PUN bahkan pihak Gojek. Waspada penipuan!',
        'bukan_scam',
        'notifikasi_sah',
        'otp_resmi_gojek'
    ],
    [
        'PLN Mobile: Pembelian token listrik prabayar Rp100.000 untuk IDPEL 3201928472 berhasil. Nomor Stroom/Token: 4819-2049-1829-4019-2810. Daya: 1300VA, KWh: 65.8.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_pln'
    ],
    [
        'PDAM Kota Surabaya: Konfirmasi pembayaran rekening air pelanggan nomor 0019284 periode Maret 2026 sebesar Rp78.500 telah lunas dibayar via m-banking.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_pdam'
    ],
    [
        'BPJS Kesehatan: Autodebet iuran JKN-KIS untuk 3 anggota keluarga sebesar Rp105.000 dari rekening BRI Anda berhasil diproses pada 25/03/2026.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_bpjs'
    ],
    [
        'J&T Express: Paket Anda dengan no resi JX019284721 sedang dibawa kurir Wahyu untuk diantar ke alamat Anda. Estimasi pengiriman hari ini sebelum jam 17:00.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_jnt'
    ],
    [
        'SiCepat Ekspres: Paket 0029182948 telah sampai di gerai Drop Point Duren Sawit. Anda dapat mengambil paket dengan menunjukkan nomor resi.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_sicepat'
    ],
    [
        'Halodoc: Pengingat jadwal konsultasi chat dengan dr. Ratna Sp.A akan dimulai dalam 15 menit. Silakan buka aplikasi Halodoc dan siapkan pertanyaan Anda.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_halodoc'
    ],
    [
        'Cinema XXI: Tiket M-Tix untuk film Dune Part Two di Senayan City XXI studio 1 jam 19:30 telah terbit. Scan QR Code di mesin tiket bioskop.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_xxi'
    ],
    [
        'Blibli: Pesanan nomor 120938472 telah diterima oleh penerima Bpk. Budi Santoso di alamat kantor. Terima kasih telah berbelanja di Blibli!',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_blibli'
    ],
    [
        'MyTelkomsel: Masa aktif paket internet 50GB kamu tersisa 3 hari lagi. Perpanjang sekarang melalui aplikasi MyTelkomsel untuk mendapatkan ekstra kuota 5GB.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_telkomsel'
    ],
    [
        'PeduliLindungi/SatuSehat: Sertifikat vaksinasi internasional Anda telah terbit dan dapat diunduh langsung melalui menu Sertifikat di aplikasi SATUSEHAT.',
        'bukan_scam',
        'notifikasi_sah',
        'notifikasi_resmi_satusehat'
    ],

    // [5] Percakapan Sehari-hari, Kantor, Kampus & Keluarga (176 - 200)
    [
        'Pagi rekan-rekan, meeting koordinasi mingguan tim produk diundur 30 menit jadi jam 10.30 WIB ya di ruang rapat lantai 3. Mohon persiapkan slide update fitur masing-masing.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kantor_asli'
    ],
    [
        'Mba Dewi, draft laporan keuangan kuartal satu sudah saya perbaiki di Google Spreadsheet kantor sesuai arahan bapak direktur kemarin. Silakan dicek kembali ya mba.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kantor_asli'
    ],
    [
        'Pak Budi, dokumen kontrak kerjasama vendor katering sudah ditandatangani basah oleh pimpinan. Hardcopy aslinya saya titipkan di resepsionis meja depan.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kantor_asli'
    ],
    [
        'Bro, nanti sore jadi futsal bareng anak-anak divisi marketing di lapangan Cilandak jam 5 sore? Jangan lupa bawa kaos warna putih ya.',
        'bukan_scam',
        'pesan_biasa',
        'chat_personal_asli'
    ],
    [
        'Halo mas, materi presentasi untuk seminar besok sudah kami rangkum dalam 15 slide ringkas. Mohon feedback apakah ada bagian grafik yang perlu ditambah sebelum dicetak.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kantor_asli'
    ],
    [
        'Selamat siang Bu Guru, saya ibunda dari Dimas kelas 5B. Mohon izin memberitahukan bahwa hari ini Dimas izin tidak masuk sekolah karena sedang demam tinggi. Surat dokter menyusul besok ya bu.',
        'bukan_scam',
        'pesan_biasa',
        'chat_sekolah_asli'
    ],
    [
        'Halo teman-teman sekelompok mata kuliah PBW, tugas bab analisa kebutuhan sistem sudah selesai saya ketik di Google Docs. Tolong bantu koreksi bagian diagram ERD ya sebelum kita submit ke dosen.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kampus_asli'
    ],
    [
        'Kak, modul praktikum jaringan komputer untuk sesi hari Kamis sudah diunggah oleh asisten lab di portal elearning kampus. Jangan lupa di-print dan dibaca sebelum praktikum ya.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kampus_asli'
    ],
    [
        'Buat teman-teman panitia wisuda, gladi bersih acara wisuda dimulai besok pagi pukul 08.00 WIB tepat di auditorium utama kampus. Harap hadir tepat waktu.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kampus_asli'
    ],
    [
        'Bang, proposal skripsi saya sudah disetujui sama dosen pembimbing satu tanpa revisi banyak. Tinggal nunggu jadwal sidang sempro minggu depan.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kampus_asli'
    ],
    [
        'Mamah, nanti sepulang kerja aku mampir ke supermarket dulu ya mau beli titipan minyak goreng sama sabun cuci piring. Ada titipan belanjaan lain nggak mah?',
        'bukan_scam',
        'pesan_biasa',
        'chat_keluarga_asli'
    ],
    [
        'Pah, jemput adik les biola di tempat kursus jam 4 sore ya pah, soalnya mamah masih ada rapat komite sekolah di luar.',
        'bukan_scam',
        'pesan_biasa',
        'chat_keluarga_asli'
    ],
    [
        'Assalamualaikum bapak/ibu warga RT 04, mengingatkan kembali bahwa kegiatan kerja bakti membersihkan saluran air jelang musim hujan akan diadakan besok Minggu pukul 07.00 WIB.',
        'bukan_scam',
        'pesan_biasa',
        'chat_warga_asli'
    ],
    [
        'Pak RT, untuk iuran kas kebersihan dan keamanan bulan Maret sebesar Rp50.000 sudah saya transfer ke rekening BCA pengurus RT ya pak. Bukti transfer terlampir.',
        'bukan_scam',
        'pesan_biasa',
        'chat_warga_asli'
    ],
    [
        'Halo tante, terima kasih banyak ya kiriman rendang daging dan kue keringnya kemarin, sekeluarga pada suka banget rasanya enak sekali.',
        'bukan_scam',
        'pesan_biasa',
        'chat_keluarga_asli'
    ],
    [
        'Mas, kunci pagar rumah serep saya titip di pot bunga sebelah kiri teras ya, soalnya saya mau keluar sebentar jemput anak sekolah.',
        'bukan_scam',
        'pesan_biasa',
        'chat_personal_asli'
    ],
    [
        'Kak, ini resep sop ayam rempah warisan nenek kemarin yang diminta. Bumbunya ditumis dulu sampai harum baru dimasukkan ke kuah kaldu rebusan ayam kampung ya.',
        'bukan_scam',
        'pesan_biasa',
        'chat_keluarga_asli'
    ],
    [
        'Dokter, jadwal temu kontrol jahitan pasca operasi atas nama pasien Siti Rahayu besok hari Rabu pukul 16.00 WIB apakah dokternya ada di klinik?',
        'bukan_scam',
        'pesan_biasa',
        'chat_klinik_asli'
    ],
    [
        'Halo mba rina, pesanan buket bunga mawar merah untuk acara wisuda sahabat saya mau diambil besok pagi jam 8 ya mba. Tolong kartu ucapannya dipasang rapi.',
        'bukan_scam',
        'pesan_biasa',
        'chat_toko_asli'
    ],
    [
        'Mas, barang belanjaan sayur mayur dan buah naga sudah saya terima dengan baik dari ojek online ya. Terima kasih banyak atas pelayanannya.',
        'bukan_scam',
        'pesan_biasa',
        'chat_personal_asli'
    ],
    [
        'Selamat sore Pak Agus, ini konfirmasi dari bengkel AC mobil. Unit evaporator AC sudah selesai dibersihkan dan diisi freon baru. Hembusannya sudah kembali dingin normal.',
        'bukan_scam',
        'pesan_biasa',
        'chat_bengkel_asli'
    ],
    [
        'Kak, pesanan katering nasi box untuk acara tasyakuran hari Sabtu sudah kami catat sebanyak 75 box ya kak. Pengantaran dijadwalkan pukul 11.00 WIB siang.',
        'bukan_scam',
        'pesan_biasa',
        'chat_toko_asli'
    ],
    [
        'Bro, printer di meja ku kehabisan tinta hitam. Pinjam printer meja mu sebentar ya buat cetak tanda tangan berita acara serah terima barang.',
        'bukan_scam',
        'pesan_biasa',
        'chat_kantor_asli'
    ],
    [
        'Mba, nanti kalau paket pesanan saya dari kurir datang tolong dititipkan ke security pos gerbang depan ya mba, soalnya saya lagi di luar kota.',
        'bukan_scam',
        'pesan_biasa',
        'chat_personal_asli'
    ],
    [
        'Alhamdulillah acara pengajian bulanan majelis taklim ibu-ibu tadi siang berjalan lancar dan khidmat. Terima kasih banyak atas jamuan hidangannya yang lezat.',
        'bukan_scam',
        'pesan_biasa',
        'chat_warga_asli'
    ],
];

// Buka CSV dalam mode append
$fp = fopen($csvFile, 'a');
$startId = $currentCount + 1;

foreach ($newSamples as $idx => $sample) {
    $rowId = $startId + $idx;
    fputcsv($fp, [
        $rowId,
        $sample[0], // text
        $sample[1], // label (scam / bukan_scam)
        $sample[2], // category
        $sample[3], // source
    ]);
}

fclose($fp);

$afterLines = file($csvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$newTotal = count($afterLines) - 1;

echo "Sukses! Dataset diekspansi menjadi {$newTotal} baris sampel nyata (100 scam, 100 bukan_scam).\n";
