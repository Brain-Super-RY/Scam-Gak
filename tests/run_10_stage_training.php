<?php

declare(strict_types=1);

/**
 * 10-STAGE PROGRESSIVE CURRICULUM TRAINING PIPELINE
 * Melatih model Naive Bayes secara bertahap (10 ronde/batch).
 * Setiap ronde menyuntikkan data baru secara progresif dari ragam modus penipuan modern Indonesia 2024–2026
 * dan menyerap data kiriman pengguna dari database.
 * 
 * Melaporkan metrik Akurasi, Presisi, Recall, dan F1-Score di setiap ronde.
 * 
 * Jalankan: php tests/run_10_stage_training.php
 */

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/lib.php';

use App\Core\Database;
use App\Helpers\DataCollector;
use App\Helpers\Metrics;
use App\Helpers\NaiveBayes;

echo "=========================================================================================\n";
echo "       10-STAGE PROGRESSIVE RETRAINING & MODEL CURRICULUM PIPELINE (SCAM GAK?)\n";
echo "=========================================================================================\n\n";

// 1. Serap data kiriman pengguna dari database
echo "[LANGKAH 1] Menyerap & Mengurasi Pesan Pengguna dari Database...\n";
$harvest = DataCollector::harvestUserSubmissions();
printf("  -> Memeriksa %d pesan pengguna: %d baru diimpor, %d dilewati.\n\n",
    $harvest['total'], $harvest['imported'], $harvest['skipped']
);

// 2. Siapkan 10 Batch Dataset Baru (Masing-masing batch memuat 20 sampel baru: 10 scam + 10 bukan_scam)
// Total 200 sampel baru yang dibagi ke dalam 10 stage bertahap.
$batches = [
    // STAGE 1: Modus Sniffer APK Kurir & Ekspedisi Logistik
    1 => [
        'theme' => 'Modus File APK Berkedok Kurir Ekspedisi (J&T, SiCepat, ShopeeXpress, JNE, POS)',
        'data'  => [
            ['JNT Express: Paket Anda tertahan di gudang DC Cakung. Cek foto barang di lampiran Foto_Paket_JNT.apk', 'scam'],
            ['Kurir SiCepat: Paket gagal antar karena alamat tidak jelas. Unduh aplikasi pelacak Cek_Resi_Paket.apk', 'scam'],
            ['JNE Tracking: Paket COD Rp145.000 atas nama Anda. Batalkan melalui file Pembatalan_Paket_JNE.apk', 'scam'],
            ['Shopee Xpress: Barang Anda mengalami retur. Unduh Formulir_Retur_Shopee.apk untuk konfirmasi pengiriman.', 'scam'],
            ['Anteraja: Kurir mencoba mengantar tapi penerima tidak ada. Buka berkas Status_Kirim_Anteraja.apk sekarang.', 'scam'],
            ['Lion Parcel: Paket Anda tertahan di karantina bandara. Unduh Rincian_Biaya_Pajak.apk untuk izin keluar barang.', 'scam'],
            ['Ninja Xpress: Nomor resi NJ928192 tertunda di hub. Install Ninja_Express_Mobile.apk untuk konfirmasi penerimaan.', 'scam'],
            ['ID Express: Barcode resi Anda tidak terbaca di sortir. Buka aplikasi Barcode_Scanner_Paket.apk untuk scan ulang.', 'scam'],
            ['Wahana Express: Kiriman dokumen Anda menunggu verifikasi tanda tangan digital. Unduh Tanda_Terima_Wahana.apk', 'scam'],
            ['Kurir SAP Express: Paket Anda salah rute pengantaran. Hubungi admin dan buka berkas Rute_Antar_SAP.apk', 'scam'],
            ['Paket Anda nomor resi JP9281928 telah diterima oleh Satpam kantor pada pukul 14.15 WIB.', 'bukan_scam'],
            ['Pesanan Shopee Anda dengan nomor resi SPXID029182 sedang dibawa kurir menuju alamat Anda.', 'bukan_scam'],
            ['JNE: Kiriman paket dari Tokopedia dengan nomor resi JNE882910 telah sampai di drop point agen terdekat.', 'bukan_scam'],
            ['SiCepat: Paket Anda telah berhasil diantar ke alamat penerima. Terima kasih telah menggunakan layanan SiCepat.', 'bukan_scam'],
            ['Mas, ini paketnya saya taruh di teras depan ya sesuai instruksi tadi di telepon.', 'bukan_scam'],
            ['Kurir J&T permisi kak, ada paket COD seharga Rp75.000 apa benar ini dengan rumah nomor 12?', 'bukan_scam'],
            ['Paket kiriman dokumen dari kampus sudah sampai di meja resepsionis lantai 1 ya bro.', 'bukan_scam'],
            ['Terima kasih pesanan Tokopedia Anda sedang diproses oleh penjual dan akan segera diserahkan ke kurir.', 'bukan_scam'],
            ['Resi pengiriman barang sudah terbit ya sis, nomor resi 100293819 nanti bisa dicek langsung di aplikasi.', 'bukan_scam'],
            ['Paket dari SiCepat sudah sampai di rumah, tolong dibuka dan dicek kelengkapannya ya dek.', 'bukan_scam'],
        ],
    ],

    // STAGE 2: Modus APK Surat Tilang Elektronik ETLE Kepolisian
    2 => [
        'theme' => 'Modus APK Surat Konfirmasi Tilang Elektronik ETLE Korlantas Polri',
        'data'  => [
            ['Pemberitahuan Ditlantas Polri: Kendaraan nopol B 2819 KLF terekam kamera ETLE melanggar batas kecepatan. Unduh Surat_Tilang_ETLE.apk', 'scam'],
            ['Korlantas Polri: Pelanggaran lampu merah di perempatan jalan tol. Buka berkas Bukti_Foto_Tilang.apk atau STNK diblokir 3x24 jam.', 'scam'],
            ['Kepolisian Daerah: Anda terdeteksi tidak mengenakan sabuk pengaman oleh sistem ETLE. Cek detail di Surat_Konfirmasi_Tilang.apk', 'scam'],
            ['Polda Metro Jaya: Konfirmasi tilang ETLE pelanggaran ganjil genap. Unduh Berkas_Tilang_Elektronik.apk untuk verifikasi data kendaraan.', 'scam'],
            ['Kejaksaan Negeri: Anda memiliki tagihan denda tilang kendaraan bermotor yang belum diselesaikan. Cek rincian di E-Tilang_Polri.apk', 'scam'],
            ['Pemberitahuan Ditlantas: Surat tilang elektronik ETLE nopol D 1948 AB. Segera install Surat_Tilang_Online.apk sebelum pemblokiran STNK.', 'scam'],
            ['ETLE Nasional: Kendaraan roda dua nopol L 3829 QW melanggar marka jalan. Unduh E-Tilang_Nasional.apk untuk bukti kamera pengawas.', 'scam'],
            ['Polrestabes: Surat panggilan sidang pelanggaran lalu lintas kamera CCTV. Buka lampiran Jadwal_Sidang_Tilang.apk', 'scam'],
            ['Polisi Lalu Lintas: Pelanggaran penggunaan HP saat berkendara. Unduh berkas Tilang_ETLE_Korlantas.apk untuk klarifikasi.', 'scam'],
            ['Pemberitahuan Kejaksaan: Surat penyitaan kendaraan terkait denda tilang yang diabaikan. Cek di Berkas_Perkara_Tilang.apk', 'scam'],
            ['Pemberitahuan Ditlantas: Pembayaran pajak tahunan kendaraan bermotor Anda telah berhasil diverifikasi lewat aplikasi Signal.', 'bukan_scam'],
            ['Info Samsat: Masa berlaku STNK kendaraan Anda akan berakhir dalam 30 hari. Silakan lakukan perpanjangan di gerai Samsat terdekat.', 'bukan_scam'],
            ['Selamat siang pak, ini bukti bayar tilang kemarin di bank BRI lewat nomor BRIVA sudah lunas ya.', 'bukan_scam'],
            ['Bro, kemarin kena tilang manual di lampu merah gara-gara lupa nyalain lampu utama siang hari, kena denda 50rb di pengadilan.', 'bukan_scam'],
            ['Pengingat jadwal perpanjangan SIM keliling hari ini berlokasi di halaman kantor kecamatan jam 9 pagi sampai jam 12 siang.', 'bukan_scam'],
            ['Tolong kirimkan foto STNK motornya ya buat lampiran pendaftaran parkir bulanan di kantor.', 'bukan_scam'],
            ['Pajak motor sudah saya bayar online lewat Tokopedia barusan, bukti setornya saya kirim ke WA.', 'bukan_scam'],
            ['Jangan lupa bawa helm dan surat-surat lengkap ya kalau mau jalan ke luar kota besok pagi.', 'bukan_scam'],
            ['Pendaftaran uji emisi kendaraan gratis di bengkel resmi hari Sabtu besok, mau ikutan daftar bareng gak?', 'bukan_scam'],
            ['Surat keterangan kehilangan STNK dari polsek setempat sudah selesai dibuat, bisa diambil sekarang.', 'bukan_scam'],
        ],
    ],

    // STAGE 3: Modus APK Surat Undangan Pernikahan & Khitanan Digital
    3 => [
        'theme' => 'Modus File APK Berkedok Undangan Pernikahan / Halal Bihalal Digital',
        'data'  => [
            ['Assalamu alaikum, tanpa mengurangi rasa hormat kami mengundang Bapak/Ibu ke pernikahan kami. Detail acara ada di Surat_Undangan_Digital.apk', 'scam'],
            ['Halo kak, maaf undangannya lewat WA karena jarak jauh. Mohon buka file Undangan_Resepsi_Rizky_Putri.apk ya, ditunggu kehadirannya.', 'scam'],
            ['Undangan Walimatul Ursy: Kami mengharapkan kehadiran keluarga besar. Silakan download berkas e-invitation Undangan_Pernikahan_VVIP.apk', 'scam'],
            ['Undangan Tasyakuran Khitanan Putra Kami: Hari Minggu di Gedung Serbaguna. Rundown acara dapat dilihat pada file Undangan_Khitanan.apk', 'scam'],
            ['Halo sahabat lama! Akhirnya kami melangsungkan akad nikah bulan depan. Untuk denah lokasi & live streaming buka Undangan_Resmi_Digital.apk', 'scam'],
            ['Undangan Reuni Akbar Alumni SMA Angkatan 2016: Mohon kehadiran kawan-kawan. Rincian susunan acara ada di Rundown_Reuni_Akbar.apk', 'scam'],
            ['Surat Undangan Pelantikan Pengurus & Doa Bersama: Kehadiran Anda sangat kami harapkan. Dokumen undangan ada di Berkas_Undangan_Acara.apk', 'scam'],
            ['Kepada Yth Rekan Kerja, kami bermaksud mengundang ke pesta pernikahan kami. Mohon RSVP kehadiran melalui file Surat_Undangan_Pernikahan.apk', 'scam'],
            ['Undangan Buka Puasa Bersama & Santunan Anak Yatim: Jadwal dan lokasi lengkap tercantum pada file Rundown_Acara_Bukber.apk', 'scam'],
            ['Undangan Peresmian Kantor Cabang Baru: Kami mengundang Bapak/Ibu hadir pada hari Selasa. Unduh denah di Undangan_Peresmian_Gedung.apk', 'scam'],
            ['Halo Mas Budi, ini link website undangan nikahan kami ya: https://weddingkita.com/budi-dan-siti mohon doa restunya.', 'bukan_scam'],
            ['Selamat atas pernikahan Dimas dan Rini! Semoga menjadi keluarga yang sakinah, mawaddah, dan warahmah.', 'bukan_scam'],
            ['Teman-teman kantor, hari Sabtu besok kita kumpul jam 11 siang ya di gedung Graha Saba buat kondangan bareng.', 'bukan_scam'],
            ['Undangan fisiknya sudah saya titipkan ke sekretariat divisi ya mbak, mohon disampaikan ke teman-teman.', 'bukan_scam'],
            ['Maaf sekali bro minggu depan belum bisa hadir di resepsi nikahanmu karena masih ada dinas luar kota, titip salam buat keluarga ya.', 'bukan_scam'],
            ['Alhamdulillah akad nikah berjalan lancar pagi ini. Terima kasih banyak atas kehadiran dan doa restu kawan-kawan semua.', 'bukan_scam'],
            ['Nanti malam jadi gladi bersih acara tasyakuran di aula jam 7 malam ya, jangan lupa bawa susunan rundown.', 'bukan_scam'],
            ['Ini contoh desain kartu undangan nikah yang sudah direvisi sama pihak percetakan, coba dicek dulu tulisannya.', 'bukan_scam'],
            ['Titip kado atau amplop nikahan lewat rekening BCA atas nama mempelai bisa langsung dicek di web wedding resminya ya.', 'bukan_scam'],
            ['Terima kasih atas kiriman karangan bunga ucapan selamatnya dari jajaran direksi dan rekan kantor.', 'bukan_scam'],
        ],
    ],

    // STAGE 4: Modus APK Surat Tagihan Utilitas (PLN, BPJS, Pajak DJP, PDAM)
    4 => [
        'theme' => 'Modus File APK Berkedok Tagihan Listrik PLN, BPJS, Pajak DJP, dan Air',
        'data'  => [
            ['Pemberitahuan PLN: Tagihan listrik IDPEL 5382910 menunggak 2 bulan. Petugas akan memutus hari ini. Cek rincian denda di Tagihan_PLN_Bulan_Ini.apk', 'scam'],
            ['BPJS Kesehatan: Kepesertaan Anda terancam nonaktif akibat tunggakan data iuran. Cek rincian tagihan di berkas Tagihan_BPJS_Kesehatan.apk', 'scam'],
            ['Direktorat Jenderal Pajak: Kurang bayar SPT Tahunan atas NPWP Anda. Buka lampiran berkas Surat_Tagihan_Pajak_DJP.apk agar tidak kena denda.', 'scam'],
            ['PDAM Tirta: Surat peringatan pemutusan meteran air akibat tunggakan tagihan. Rincian denda keterlambatan ada di Surat_Tunggakan_PDAM.apk', 'scam'],
            ['Telkom Indonesia: Tagihan IndiHome nomor 129381 jatuh tempo denda keterlambatan. Periksa rincian di Invoice_Tagihan_IndiHome.apk', 'scam'],
            ['Pemberitahuan Pajak Kendaraan: Tunggakan PKB dan denda SWDKLLJ. Unduh berkas Pajak_Kendaraan_Bapenda.apk untuk jadwal pemblokiran.', 'scam'],
            ['PLN Distribusi: Meteran listrik Anda terindikasi kelainan kWh meter. Buka Berkas_Pemeriksaan_PLN.apk untuk jadwal penertiban P2TL.', 'scam'],
            ['BPJS Ketenagakerjaan: Klaim saldo JHT Anda mengalami kendala administrasi. Download aplikasi verifikasi Saldo_JHT_BPJS.apk', 'scam'],
            ['PT Perusahaan Gas Negara: Tagihan gas bumi Anda bulan ini belum terbayar. Cek rincian pemakaian di file Invoice_Gas_PGN.apk', 'scam'],
            ['DJP Pajak Online: Validasi data NIK menjadi NPWP mengalami kegagalan sistem. Buka file Update_Data_NPWP.apk untuk perbaikan data.', 'scam'],
            ['PLN: Pembayaran tagihan listrik IDPEL 538192019 sebesar Rp342.500 berhasil diverifikasi lunas via m-banking.', 'bukan_scam'],
            ['BPJS Kesehatan: Pembayaran iuran Program JKN untuk nomor kartu 000192819 telah kami terima pada tanggal 10. Terima kasih.', 'bukan_scam'],
            ['Pengingat: Batas akhir pelaporan SPT Tahunan PPh Orang Pribadi adalah 31 Maret melalui e-Filing di situs resmi djponline.pajak.go.id', 'bukan_scam'],
            ['Tagihan air PDAM bulan ini sudah keluar ya ma, totalnya 85 ribu rupiah, nanti saya bayar lewat aplikasi Livin.', 'bukan_scam'],
            ['IndiHome: Tagihan internet bulan Maret sebesar Rp388.500 telah jatuh tempo pada tanggal 20. Segera lakukan pembayaran via ATM/mobile banking.', 'bukan_scam'],
            ['Token listrik prabayar PLN nomor meter 1402910291: 8291-0492-1829-0192-4819. Daya 1300VA, kWh 134.2.', 'bukan_scam'],
            ['Tagihan BPJS Ketenagakerjaan karyawan bulan ini sudah dihitung sama tim HRD, totalnya sudah dikirim ke finance.', 'bukan_scam'],
            ['Jangan lupa minta bukti potong formulir 1721-A1 ke bagian akuntansi kantor buat lapor pajak tahunan ya kawan.', 'bukan_scam'],
            ['Petugas catat meter air PDAM tadi pagi datang foto meteran, angkanya normal tidak ada kebocoran pipa.', 'bukan_scam'],
            ['Layanan pengaduan gangguan listrik resmi PLN hanya melalui aplikasi PLN Mobile atau call center 123.', 'bukan_scam'],
        ],
    ],

    // STAGE 5: Modus Tugas Freelance Komisi Like/Review Online & VIP Order
    5 => [
        'theme' => 'Modus Penipuan Lowongan Kerja Freelance Like Video, Review Google Maps, & Rebate',
        'data'  => [
            ['Halo kak, kami membuka loker freelance paruh waktu tugas like video YouTube & TikTok komisi Rp15.000 per video. Hubungi Telegram @freelance_tugas', 'scam'],
            ['Kerja sampingan modal HP tanpa modal! Tugas cuma review bintang 5 di Google Maps hotel. Gaji 300rb per hari cair ke DANA. Chat WA 081293819201', 'scam'],
            ['Program Shopee Affiliate VIP: Kerjakan tugas pesanan belanja virtual dan dapatkan rebate komisi 20% langsung. Gabung grup telegram t.me/shopee_vip_order', 'scam'],
            ['Lowongan kerja online Tokopedia Partner: Bantu follow toko online dan like produk. Bayaran Rp35.000 per tugas langsung transfer. Hubungi @admin_loker', 'scam'],
            ['Part time online mahasiswa: Nonton trailer video 30 detik dapat komisi Rp20.000 per video. Sehari bisa dapat 400 ribu. Gabung channel @karir_youtube', 'scam'],
            ['Kerja freelance dari rumah mitra Traveloka: Berikan rating hotel bintang 5 bayaran Rp50.000/review. Pembayaran aman lewat rekening bank BCA/Mandiri.', 'scam'],
            ['Butuh penghasilan tambahan 500rb per hari? Tugas gampang cukup subscribe channel YouTube mitra kami. Kuota terbatas hubungi Telegram @mentor_task_id', 'scam'],
            ['Loker pengetikan naskah online: Ketik ulang dokumen PDF bayaran Rp20.000 per lembar. Uang pendaftaran Rp50.000 ditransfer ke rekening BRI.', 'scam'],
            ['Peluang bisnis sampingan e-commerce: Lakukan deposit awal Rp100.000 untuk buka tugas pesanan mart dan raih keuntungan bonus 30% dalam 15 menit.', 'scam'],
            ['Program promosi TikTok Creator: Bantu naikkan follower akun brand mitra komisi 25rb per follow langsung cair ke Gopay/OVO hubungi t.me/tugas_creator', 'scam'],
            ['Selamat pagi rekan-rekan, lowongan kerja posisi Frontend Developer di PT Solusi Digital sudah dibuka di LinkedIn resmi perusahaan.', 'bukan_scam'],
            ['Pemberitahuan: Wawancara kerja tahap kedua via Zoom akan dilaksanakan hari Kamis jam 10.00 WIB. Mohon siapkan presentasi portofolio.', 'bukan_scam'],
            ['Ini draft surat penawaran kerja (Offering Letter) resmi dari divisi HRD, mohon dipelajari dan ditandatangani bila setuju.', 'bukan_scam'],
            ['Terima kasih telah melamar pekerjaan di perusahaan kami. Saat ini profil Anda sedang dalam proses peninjauan oleh tim rekrutmen.', 'bukan_scam'],
            ['Info magang bersertifikat Kemendikbudristek batch terbaru sudah bisa didaftarkan langsung lewat portal resmi kampus merdeka.', 'bukan_scam'],
            ['Teman-teman, besok ada job fair di kampus jam 9 pagi sampai 4 sore di aula utama, banyak perusahaan BUMN yang buka booth.', 'bukan_scam'],
            ['Honor pengerjaan proyek desain website kantor kemarin sudah ditransfer ke rekening BCA kamu ya mas, tolong dicek mutasinya.', 'bukan_scam'],
            ['Tolong kirimkan invoice tagihan jasa konsultan IT bulan ini ya pak biar bisa segera diproses bagian keuangan.', 'bukan_scam'],
            ['Jadwal psikotes kerja besok pagi di kantor cabang Sudirman, jangan lupa bawa KTP dan alat tulis.', 'bukan_scam'],
            ['Pemberitahuan hasil seleksi berkas administrasi rekrutmen bersama BUMN diumumkan lewat email resmi dan portal resmi bumn.', 'bukan_scam'],
        ],
    ],

    // STAGE 6: Modus Phishing Bank Perubahan Tarif Transfer & Akses Livin/Brimo
    6 => [
        'theme' => 'Modus Phishing Perubahan Skema Tarif Transfer Rp150rb & Pembaruan M-Banking',
        'data'  => [
            ['Pemberitahuan Bank BCA: Tarif transfer antar bank berubah menjadi Rp150.000/bulan. Batalkan skema baru di https://s.id/tarif-bca-resmi sebelum autodebet.', 'scam'],
            ['Nasabah Bank BRI: Terkait perubahan biaya transaksi bulanan Rp150.000. Untuk menolak tarif ini silakan klik link: https://bit.ly/batal-tarif-brimo', 'scam'],
            ['Bank Mandiri: Akun Livin Anda terdeteksi login di perangkat tidak dikenal. Amankan rekening dan batalkan transaksi di https://bit.ly/keamanan-livin-mandiri', 'scam'],
            ['Bank BNI: Masa berlaku kartu debit ATM Anda akan kadaluarsa dalam 2 hari. Perbarui PIN dan data kartu di https://s.id/aktivasi-kartu-bni', 'scam'],
            ['Bank BSI: Anda belum melakukan migrasi sistem BSI Mobile terbaru. Segera aktivasi data di https://s.id/bsi-mobile-migrasi agar akun tidak diblokir.', 'scam'],
            ['Nasabah Bank BCA Yth: Segera upgrade kartu debit Anda ke chip contactless tanpa biaya di https://bit.ly/upgrade-bca-contactless sebelum kartu dinonaktifkan.', 'scam'],
            ['Bank BRI: Layanan Brimo Anda mengalami pembatasan transaksi. Buka link resmi pemulihan akun di https://s.id/aktivasi-brimo-kembali', 'scam'],
            ['Customer Service Bank Mandiri: Pembaruan tarif transaksi RTOL. Silakan setujui atau tolak lewat portal formulir https://bit.ly/tarif-mandiri-update', 'scam'],
            ['Bank CIMB Niaga: Poin reward OCTO Mobile Anda akan hangus. Segera tukarkan poin dengan voucher belanja di https://s.id/tukar-poin-octo', 'scam'],
            ['Pemberitahuan Bank Permata: Kartu kredit Anda terindikasi transaksi mencurigakan di luar negeri. Batalkan transaksi di https://bit.ly/batal-transaksi-permata', 'scam'],
            ['BCA: Transfer berhasil ke rekening Mandiri nomor 13700019283 sebesar Rp1.500.000 pada tanggal 12/03 jam 14.30 WIB.', 'bukan_scam'],
            ['BRI: Transaksi penarikan tunai di ATM sebesar Rp500.000 berhasil pada pukul 10.15 WIB. Sisa saldo rekening Anda Rp4.250.000.', 'bukan_scam'],
            ['Mandiri: Kartu debit Anda dengan nomor akhiran 4829 berhasil melakukan pembayaran di Tokopedia sebesar Rp250.000.', 'bukan_scam'],
            ['BNI: Info mutasi rekening: Dana masuk Rp3.000.000 dari PT Sumber Makmur pada tanggal 25. Info saldo hubungi BNI Call 1500046.', 'bukan_scam'],
            ['BCA: Pembayaran tagihan kartu kredit BCA Anda sebesar Rp850.000 telah kami terima. Terima kasih atas pembayaran tepat waktu.', 'bukan_scam'],
            ['Pemberitahuan resmi: Pihak bank TIDAK PERNAH meminta nomor kartu, masa berlaku, CVV, PIN, atau kode OTP lewat telepon maupun link.', 'bukan_scam'],
            ['Brimo: Login berhasil ke akun BRImo Anda pada perangkat Samsung SM-A528B pada 25/10 19:40 WIB. Jika bukan Anda hubungi 1500017.', 'bukan_scam'],
            ['Livin by Mandiri: Fitur Quick Pick transfer telah diperbarui ke versi terbaru di Google Play Store dan App Store resmi.', 'bukan_scam'],
            ['BSI Mobile: Zakat profesi sebesar Rp125.000 berhasil disalurkan melalui BSI Maslahat. Semoga berkah.', 'bukan_scam'],
            ['Bank BCA: Ganti PIN ATM secara berkala di mesin ATM BCA terdekat untuk menjaga keamanan transaksi perbankan Anda.', 'bukan_scam'],
        ],
    ],

    // STAGE 7: Modus Phishing E-Wallet & Pembekuan Akun DANA/GoPay/OVO
    7 => [
        'theme' => 'Modus Phishing Pembekuan Akun DANA Kaget, Pemulihan Saldo GoPay & ShopeePay',
        'data'  => [
            ['Customer Care DANA: Akun DANA Anda dibekukan sementara karena transaksi mencurigakan. Pulihkan saldo Anda di tautan: https://bit.ly/pemulihan-akun-dana', 'scam'],
            ['Selamat Anda mendapatkan DANA Kaget Rp500.000 dari program Berkah Ramadhan! Klaim saldo gratis Anda di link: https://danakaget-klaim.xyz/dana', 'scam'],
            ['GoPay Indonesia: Akun GoPay Anda terdeteksi dipakai di kota lain. Amankan saldo dan pulihkan PIN di tautan resmi: https://s.id/keamanan-gopay-id', 'scam'],
            ['ShopeePay: Upgrade akun ke ShopeePay Plus gagal. Silakan verifikasi foto KTP dan foto selfie wajah Anda di https://bit.ly/verifikasi-shopeepay', 'scam'],
            ['OVO Care: Masa berlaku akun OVO Premier Anda habis. Segera aktifkan kembali data Anda di https://s.id/aktivasi-ovo-premier agar saldo tidak hangus.', 'scam'],
            ['DANA Kaget Hari Ini! Saldo gratis total 25 juta rupiah untuk 100 orang tercepat. Buka tautan dan masukkan nomor PIN DANA di https://danakaget-berkah.xyz', 'scam'],
            ['Customer Service LinkAja: Penarikan saldo Anda tertunda kendala limit. Hubungi admin WhatsApp dan klik tautan https://bit.ly/bantuan-linkaja-cs', 'scam'],
            ['GoPay Promo: Dapatkan saldo cashback Rp250.000 khusus hari ini dengan aktivasi akun di https://s.id/promo-saldo-gopay masukkan kode voucher.', 'scam'],
            ['ShopeePay Reward: Saldo koin Shopee Anda dapat ditukarkan uang tunai Rp100.000. Klik tautan konfirmasi pencairan di https://bit.ly/cairkan-koin-shopee', 'scam'],
            ['DANA Protection: Ada laporan penipuan masuk atas akun DANA Anda. Segera sanggah laporan tersebut di tautan pembatalan: https://s.id/sanggah-laporan-dana', 'scam'],
            ['DANA: Pembayaran QRIS di Kopi Kenangan sebesar Rp32.000 berhasil. Sisa saldo DANA Anda Rp154.000.', 'bukan_scam'],
            ['GoPay: Top up saldo Rp100.000 via transfer BCA virtual account berhasil ditambahkan ke dompet GoPay Anda.', 'bukan_scam'],
            ['ShopeePay: Transaksi pembayaran pesanan nomor 2409182910 sebesar Rp84.500 berhasil diselesaikan.', 'bukan_scam'],
            ['OVO: Anda menerima transfer saldo Rp50.000 dari Ahmad Fauzi. Buka aplikasi OVO untuk melihat detail transaksi.', 'bukan_scam'],
            ['Pemberitahuan DANA: Jangan pernah membagikan PIN atau kode OTP DANA kepada siapa pun termasuk orang yang mengaku petugas DANA.', 'bukan_scam'],
            ['GoPay: Pembayaran tagihan listrik pascabayar PLN sebesar Rp215.000 berhasil diproses.', 'bukan_scam'],
            ['LinkAja: Transaksi pembelian paket data Telkomsel 10GB Rp45.000 berhasil. Nomor serial number: 01928192019.', 'bukan_scam'],
            ['Halo bro, barusan saldo GoPay 50 ribu sudah saya kirim ya buat bayar uang makan siang bareng tadi.', 'bukan_scam'],
            ['Mbak, nanti kalau belanja di minimarket bayarnya pakai QRIS ShopeePay saja lagi ada cashback 10%.', 'bukan_scam'],
            ['Akun DANA Premium Anda berhasil diverifikasi. Nikmati kemudahan transfer gratis antar bank hingga 10x per bulan.', 'bukan_scam'],
        ],
    ],

    // STAGE 8: Modus Pinjaman Online Ilegal & Teror Debt Collector
    8 => [
        'theme' => 'Modus Pinjaman Online Ilegal Salah Transfer & Ancaman Sebar Data Pribadi',
        'data'  => [
            ['PERINGATAN! Dana pinjaman Rp3.200.000 telah kami transfer ke rekening Anda. Lunasi bunga dan pokok dalam 3 hari ke Virtual Account 8809210482 atau data kontak Anda disebar!', 'scam'],
            ['Tim Penagihan Dana Cepat: Tagihan pinjol Anda jatuh tempo hari ini. Transfer sekarang ke rekening Mandiri 1370019283 sebelum debt collector mendatangi rumah Anda!', 'scam'],
            ['Pemberitahuan Pinjaman Kilat: Pengajuan dana tunai Rp5.000.000 disetujui tanpa jaminan. Buka aplikasi Pinjaman_Mudah_Cair.apk untuk pencairan langsung.', 'scam'],
            ['PERINGATAN TERAKHIR! Foto KTP dan selfie Anda akan kami sebar ke grup Facebook dan daftar kontak darurat jika tidak melunasi hutang aplikasi Rupiah Cepat!', 'scam'],
            ['KSP Sejahtera: Dana pinjaman Anda sudah ditransfer tapi rekening salah satu digit. Transfer biaya administrasi Rp250.000 ke rekening BRI untuk perbaikan data.', 'scam'],
            ['Debt Collector Lapangan: Kami sudah berada di dekat alamat domisili Anda untuk penarikan unit dan penagihan pinjol ilegal. Hubungi WA 081293819201.', 'scam'],
            ['Pemberitahuan Dana Siap: Saldo limit pinjaman Anda sebesar Rp10.000.000 siap dicairkan 5 menit. Install berkas Dana_Kilat_Cair.apk sekarang.', 'scam'],
            ['Kami dari koperasi simpan pinjam: Pinjaman online modal KTP bunga 0% tenor 12 bulan. Daftar langsung di tautan WhatsApp: https://wa.me/6281293819283', 'scam'],
            ['SURAT TUNTUTAN HUKUM: Perkara tunggakan pinjaman online akan dilaporkan ke kantor kepolisian pasal penipuan dan penggelapan dana pinjol.', 'scam'],
            ['Dana Talangan Instan: Butuh dana mendesak langsung cair tanpa BI checking? Cairkan pinjaman 2 juta rupiah cukup foto KTP hubungi telegram @pinjaman_pasti_cair', 'scam'],
            ['BCA: Pengajuan fasilitas kredit pinjaman personal loan Anda sedang dalam tahap verifikasi dokumen oleh petugas bank.', 'bukan_scam'],
            ['Mandiri KPR: Pembayaran angsuran kredit rumah bulan ini telah berhasil didebet otomatis dari rekening tabungan Anda.', 'bukan_scam'],
            ['Pengingat: Pastikan selalu meminjam pada platform fintech lending yang terdaftar dan diawasi resmi oleh Otoritas Jasa Keuangan (OJK).', 'bukan_scam'],
            ['Kredit Pintar: Tagihan pembayaran pinjaman Anda sebesar Rp450.000 akan jatuh tempo dalam 3 hari. Lakukan pembayaran via nomor VA resmi di aplikasi.', 'bukan_scam'],
            ['Halo pak, ini rincian tabel simulasi angsuran cicilan motor Honda Beat tenor 3 tahun dari FIFGroup resmi.', 'bukan_scam'],
            ['Pembayaran cicilan paylater bulan ini sudah saya bayar lunas ya, bukti bayarnya tersimpan di riwayat aplikasi.', 'bukan_scam'],
            ['OJK mengimbau masyarakat untuk waspada terhadap penawaran pinjaman online ilegal melalui SMS atau WhatsApp tanpa izin resmi.', 'bukan_scam'],
            ['Konsultasi pengecekan status kredit perbankan resmi (SLIK OJK) dapat diakses mandiri melalui portal idebku.ojk.go.id', 'bukan_scam'],
            ['Surat keterangan pelunasan fasilitas kredit perbankan sudah diterbitkan oleh cabang kantor bank dan bisa diambil.', 'bukan_scam'],
            ['Jangan pernah memberikan akses kontak HP atau galeri foto ke aplikasi keuangan yang tidak jelas legalitasnya.', 'bukan_scam'],
        ],
    ],

    // STAGE 9: Modus Impersonasi Kenalan / Mama Minta Pulsa / Teman Pinjam Uang Darurat
    9 => [
        'theme' => 'Modus Impersonasi Kenalan Mengaku Teman/Keluarga Minta Pulsa & Pinjam Uang',
        'data'  => [
            ['Halo nak, ini nomor baru mama tolong belikan pulsa simpati 100 ribu ke nomor ini sekarang penting sekali. Mama lagi ada urusan di kantor polisi jangan telepon dulu.', 'scam'],
            ['Bro lagi senggang gak? Tolong banget pinjemin dana 2 juta dulu buat bayar DP operasi anakku di rumah sakit, nanti malam jam 8 aku ganti transfer ke BCA 5420192831 a/n Hendra.', 'scam'],
            ['Pagi bu, saya ganti nomor WhatsApp baru karena HP lama hilang kecopetan. Tolong simpan nomor baru saya ini ya bu, nomor lama tolong dihapus saja.', 'scam'],
            ['Halo kawan, aku lagi di kantor polisi nih dompet sama HP ketinggalan di taksi. Boleh pinjam uang 500rb buat ongkos pulang? Transfer ke rek DANA 08129381928 ya.', 'scam'],
            ['Assalamu alaikum ayah, tolong kirimkan uang semesteran kuliah 3 juta ke rekening teman bapak kos ini nomor rekening Mandiri 1370019283 sekarang sangat mendesak.', 'scam'],
            ['Bro, limit transfer mobile bankingku lagi habis hari ini. Boleh minta tolong talangin bayar tagihan 1,5 juta dulu gak? Nanti besok pagi jam 7 langsung aku balikin.', 'scam'],
            ['Selamat siang bapak/ibu guru, ini nomor baru kepala sekolah tolong hubungi saya segera ada instruksi dinas penting yang harus dikoordinasikan.', 'scam'],
            ['Halo sis, maaf ganggu ini nomor barunya Rina. Boleh minta tolong pinjam uang 1 juta buat beli obat anak sakit? Nanti pas suami gajian hari Jumat langsung diganti.', 'scam'],
            ['Pak bos, ini nomor baru rekan bisnis kita tolong transfer dana kas kecil kantor 4 juta ke nomor rekening BCA bendahara baru 541029182 ya segera.', 'scam'],
            ['Halo dek, ini tante tolong isiin pulsa XL 50 ribu ke nomor ini ya darurat lagi mogok motor di jalan pulsa habis.', 'scam'],
            ['Halo ma, nanti sore pulang kerja aku mampir ke rumah ya mau bawa martabak manis titipan adik.', 'bukan_scam'],
            ['Bro, besok pagi jadi olahraga badminton bareng gak di lapangan biasa jam 8 pagi?', 'bukan_scam'],
            ['Pagi bapak/ibu, mengingatkan kembali jadwal rapat koordinasi RT hari Sabtu malam jam 19.30 di pos ronda.', 'bukan_scam'],
            ['Mas, tadi siang uang kas bulanan arisan keluarga sudah saya transfer ke rekening mama ya 200 ribu.', 'bukan_scam'],
            ['Terima kasih ya bro kemarin sudah bantu jemput anakku pas hujan deras di gerbang sekolah.', 'bukan_scam'],
            ['Ma, kalau mau beli obat flu nanti saya belikan di apotek pas jalan pulang kantor ya.', 'bukan_scam'],
            ['Nanti malam jangan lupa makan malam keluarga di rumah nenek ya, semua kumpul jam 7 malam.', 'bukan_scam'],
            ['Mbak, tolong kirimkan resep kue bolu kukus yang kemarin dibikin dong, kelihatannya enak banget.', 'bukan_scam'],
            ['Pak, tadi ada kurir nganter dokumen ke rumah, barangnya sudah saya simpan di atas meja tamu ya.', 'bukan_scam'],
            ['Halo teman-teman, jangan lupa besok ujian akhir semester mata kuliah PBW jam 8 pagi di lab komputer.', 'bukan_scam'],
        ],
    ],

    // STAGE 10: Modus Penipuan Undian Berhadiah & Lelang Barang Sitaan Palsu
    10 => [
        'theme' => 'Modus Undian Palsu Gebyar Berhadiah Ratusan Juta & Lelang Sitaan Bea Cukai',
        'data'  => [
            ['Selamat! Nomor WhatsApp Anda terpilih sebagai pemenang ke-2 Gebyar Shopee 2026 berhadiah uang tunai Rp75.000.000. Hubungi bagian klaim hadiah WA 081392819201 tanpa diundi.', 'scam'],
            ['PT Telkomsel: Anda memenangkan hadiah 1 unit mobil Honda Brio dalam Pesta Akhir Tahun. Hubungi nomor bagian administrasi hadiah dan transfer biaya balik nama STNK.', 'scam'],
            ['Lelang Online Resmi Bea Cukai: iPhone 15 Pro Max sitaan lelang harga murah Rp3.500.000 kondisi segel baru. Slot terbatas hubungi admin WhatsApp 081293819201.', 'scam'],
            ['Selamat nomor Anda mendapatkan hadiah uang tunai Rp100.000.000 dari program Berkah DANA Kaget. Silakan ambil kode hadiah Anda di portal: https://bit.ly/hadiah-dana-resmi', 'scam'],
            ['Pemberitahuan Resmi Indosat: Anda terpilih meraih hadiah uang Rp50.000.000. Untuk pencairan hadiah sebutkan nomor rekening dan kode OTP SMS Anda ke operator kami.', 'scam'],
            ['Lelang Sitaan Pegadaian: Sepeda motor Yamaha NMAX tahun 2023 harga tebus lelang cuma Rp5.000.000. Transfer DP 500rb tanda jadi ke rekening BRI bendahara lelang.', 'scam'],
            ['Kupon Berhadiah Tokopedia: Nomor telepon Anda keluar sebagai pemenang emas batangan 50 gram. Konfirmasi data pemenang di link: https://s.id/pemenang-tokopedia-emas', 'scam'],
            ['Selamat! Kartu SIM Anda mendapatkan hadiah saldo tabungan Rp45.000.000 dari Bank BRI Pesta Rakyat Simpedes. Hubungi call center hadiah WA 081392019281.', 'scam'],
            ['Lelang Elektronik Barang Black Market sitaan pelabuhan: Laptop Asus ROG harga lelang Rp4.000.000 jaminan asli garansi resmi hubungi telegram @lelang_sitaan_resmi', 'scam'],
            ['Info Pemenang Undian WhatsApp Messenger: Akun WA Anda mendapatkan dana hibah sebesar Rp150.000.000 dari WhatsApp Inc. Silakan kirimkan foto KTP ke nomor panitia.', 'scam'],
            ['Pemberitahuan: Seluruh undian resmi yang diselenggarakan oleh badan usaha wajib memiliki izin dari Kementerian Sosial RI dan tidak memungut biaya via transfer rekening pribadi.', 'bukan_scam'],
            ['Telkomsel Poin: Tukarkan 100 poin Anda dengan kupon undian berhadiah resmi langsung di aplikasi MyTelkomsel. Pemenang diumumkan di situs resmi www.telkomsel.com', 'bukan_scam'],
            ['Tokopedia: Pengundian promo Waktu Indonesia Belanja (WIB) dapat disaksikan langsung di siaran televisi nasional dan aplikasi Tokopedia resmi tanpa dipungut biaya.', 'bukan_scam'],
            ['Shopee: Hati-hati terhadap penipuan undian yang mengatasnamakan Shopee. Pemenang resmi hanya dihubungi melalui notifikasi aplikasi dan akun resmi bercentang biru.', 'bukan_scam'],
            ['Ini resi tiket nonton bioskop XXI hari Minggu jam 16.30 yang kemarin kita pesan lewat aplikasi m.tix ya kawan.', 'bukan_scam'],
            ['Voucher diskon belanja 20% di minimarket sudah saya klaim lewat aplikasi resmi, nanti bisa dipakai pas bayar di kasir.', 'bukan_scam'],
            ['Informasi lelang barang sitaan negara resmi hanya diselenggarakan melalui Direktorat Jenderal Kekayaan Negara (DJKN) di situs resmi lelang.go.id', 'bukan_scam'],
            ['Tadi siang ikut webinar nasional literasi digital dapet doorprize e-wallet 50 ribu langsung dikirim panitia kampus.', 'bukan_scam'],
            ['Selamat kepada pemenang lomba karya tulis ilmiah mahasiswa tingkat fakultas yang telah diumumkan di mading jurusan.', 'bukan_scam'],
            ['Jangan pernah percaya iming-iming hadiah undian yang mewajibkan transfer uang pajak atau biaya pencairan ke nomor rekening perorangan.', 'bukan_scam'],
        ],
    ],
];

// 3. Eksekusi 10 Ronde Pelatihan Bertahap
[$v3DevRows] = read_csv_rows(__DIR__ . '/dataset.real_indo_sms_v3.dev.csv');
[$v3TestRows] = read_csv_rows(__DIR__ . '/dataset.real_indo_sms_v3.test.csv');

$cumulativeTrainingSet = [];
foreach ($v3DevRows as $r) {
    $cumulativeTrainingSet[] = ['text' => $r['text'], 'label' => $r['label']];
}

$testSamples = [];
foreach ($v3TestRows as $r) {
    $testSamples[] = ['text' => $r['text'], 'label' => ($r['label'] === 'scam')];
}

$historyMetrics = [];

echo "-----------------------------------------------------------------------------------------\n";
echo "RONDE | TEMA DATASET MODUS BARU              | DATA LATIH | AKURASI | PRESISI | RECALL | F1-SCORE\n";
echo "-----------------------------------------------------------------------------------------\n";

foreach ($batches as $stageNum => $stage) {
    // Tambahkan 20 sampel baru ke himpunan latih kumulatif
    foreach ($stage['data'] as $item) {
        $cumulativeTrainingSet[] = ['text' => $item[0], 'label' => $item[1]];
    }

    // Latih model pada akumulasi dataset
    $nb = new NaiveBayes(1.0, true);
    $nb->train($cumulativeTrainingSet);

    // Evaluasi pada Test Set (n=403)
    $yTrue = [];
    $yPred = [];
    foreach ($testSamples as $ts) {
        $yTrue[] = $ts['label'];
        $pred = $nb->predict($ts['text']);
        $yPred[] = ($pred['label'] === 'scam');
    }

    $m = Metrics::binary($yTrue, $yPred);
    $historyMetrics[$stageNum] = $m;

    printf(
        "R-%02d  | %-35.35s | %10d | %7.3f | %7.3f | %6.3f | %8.3f\n",
        $stageNum,
        $stage['theme'],
        count($cumulativeTrainingSet),
        $m['accuracy'],
        $m['precision'],
        $m['recall'],
        $m['f1']
    );
}

echo "-----------------------------------------------------------------------------------------\n\n";

// 4. Perbarui Model Cache Produksi (storage/nb.cache.php) dengan bobot terlatih final
echo "[LANGKAH 3] Memperbarui Cache Model Produksi (storage/nb.cache.php)...\n";
$finalNb = new NaiveBayes(1.0, true);
$finalNb->train($cumulativeTrainingSet);

$cacheFile = BASE_PATH . '/storage/nb.cache.php';
$payload = "<?php\nreturn " . var_export([
    'tokenCount' => (function() use ($finalNb) {
        $ref = new ReflectionProperty($finalNb, 'tokenCount');
        return $ref->getValue($finalNb);
    })(),
    'tokenTotal' => (function() use ($finalNb) {
        $ref = new ReflectionProperty($finalNb, 'tokenTotal');
        return $ref->getValue($finalNb);
    })(),
    'docCount'   => (function() use ($finalNb) {
        $ref = new ReflectionProperty($finalNb, 'docCount');
        return $ref->getValue($finalNb);
    })(),
    'vocab'      => (function() use ($finalNb) {
        $ref = new ReflectionProperty($finalNb, 'vocab');
        return $ref->getValue($finalNb);
    })(),
], true) . ";\n";

file_put_contents($cacheFile, $payload, LOCK_EX);
echo "  -> Model final tersimpan di {$cacheFile} (" . strlen($payload) . " byte).\n";
echo "  -> Total sampel data latih akhir: " . count($cumulativeTrainingSet) . " dokumen.\n\n";

// 5. Simpan seluruh dataset akumulatif ke tests/dataset.real_indo_sms_v3.dev.csv
echo "[LANGKAH 4] Menyimpan Dataset Kumulatif ke File CSV...\n";
$headers = ['text', 'label', 'category', 'source', 'annotator'];
$exportRows = [];
foreach ($cumulativeTrainingSet as $item) {
    $exportRows[] = [
        'text'      => $item['text'],
        'label'     => $item['label'],
        'category'  => 'progressive_batch_training',
        'source'    => 'curriculum_learning_2026',
        'annotator' => 'scamgak_ai_system',
    ];
}
write_csv_rows(__DIR__ . '/dataset.real_indo_sms_v3.dev.csv', $headers, $exportRows);
echo "  -> File tests/dataset.real_indo_sms_v3.dev.csv berhasil diperbarui (" . count($exportRows) . " baris).\n";

echo "\n=========================================================================================\n";
echo "PELATIHAN BERTAHAP 10 KALI SELESAI DENGAN SUKSES!\n";
echo "=========================================================================================\n";
