<?php

declare(strict_types=1);

/**
 * Aturan red flag bawaan (dipakai saat DB_ENABLED=false, dan sebagai sumber seed ke database).
 * Dikalibrasi dengan dataset pesan berbahasa Indonesia (termasuk korpus SMS penipuan nyata).
 *
 * code    : id unik
 * category: kelompok aturan
 * label   : judul singkat untuk pengguna (bahasa awam)
 * reason  : penjelasan untuk pengguna (bahasa awam, tanpa menyebut pola regex)
 * pattern : regex PCRE (delimiter ~, flag u). JANGAN ditampilkan ke publik.
 * weight  : bobot skor (0-100)
 */
return [
    [
        'code' => 'otp_pin', 'category' => 'data_rahasia', 'weight' => 35,
        'label' => 'Meminta kode rahasia (OTP/PIN)',
        'reason' => 'Pesan meminta atau mengarahkan pengisian kode rahasia seperti OTP atau PIN. Bank, e-wallet, dan toko resmi tidak pernah memintanya.',
        'pattern' => '~(\b(otp|kode verifikasi|kode rahasia|kode sms)\b|(\bkirim|\bmasukkan|\bisi(?!\s*ulang)|\bsebutkan|\bberikan|\bkonfirmasi|\bverifikasi).{0,40}\b(pin|otp|kode(?!\s*(transaksi|voucher|agen|cek|undian|pemenang)))\b|\bpin\b.{0,30}(mobile banking|atm|akun|kartu|anda di)|format\s+po\.pin\s+kirim)~u',
    ],
    [
        'code' => 'data_pribadi', 'category' => 'data_rahasia', 'weight' => 30,
        'label' => 'Meminta data pribadi atau akses akun',
        'reason' => 'Pesan meminta data sensitif (KTP, foto selfie, nomor kartu kredit/CVV, atau kata sandi) yang bisa dipakai membobol akunmu.',
        'pattern' => '~(foto (ktp|selfie)|copy (ktp|kartu kredit)|data diri|nomor ktp|\bnik\b|\bcvv\b|kartu kredit|password|kata sandi|nomor rekening|rekning tbungn anda error)~u',
    ],
    [
        'code' => 'desakan_waktu', 'category' => 'tekanan', 'weight' => 15,
        'label' => 'Mendesak harus cepat',
        'reason' => 'Pesan membuatmu terburu-buru atau panik. Penipu sengaja memberi tenggat sempit supaya kamu tidak sempat mengecek kebenarannya.',
        'pattern' => '~(segera|sekarang juga|sekarang\s+penting|secepatnya|hari ini (juga|terakhir)|dalam \d+ ?(jam|menit)|batas waktu|akun (anda|kamu) (akan )?(diblokir|ditutup|dibekukan)|penting (banget|bgt|sekali)|cepet saiki)~u',
    ],
    [
        'code' => 'ancaman', 'category' => 'tekanan', 'weight' => 20,
        'label' => 'Mengandung ancaman atau masalah darurat',
        'reason' => 'Pesan menakut-nakuti dengan ancaman blokir, sanksi hukum, kantor polisi, atau kondisi darurat rumah sakit agar korban panik.',
        'pattern' => '~(diblokir permanen|kasus hukum|surat panggilan|akan dilaporkan|denda sebesar|ditangkap|kantor polisi|masuk rumah sakit|musibah mendadak|pembayaran anda sudah jatuh tempo silahkan melapor)~u',
    ],
    [
        'code' => 'hadiah_undian', 'category' => 'iming_iming', 'weight' => 35,
        'label' => 'Klaim hadiah atau undian mencurigakan',
        'reason' => 'Pesan mengabarkan kamu menang hadiah, cek tunai, atau undian. Ini salah satu modus penipuan paling sering di Indonesia.',
        'pattern' => '~((selamat|slmt|slmat).{0,55}(\bmenang\b|\bmemenangkan\b|\bterpilih\b|t[.,\']?pilih|t[.\']?dftar|\bpemenang\b|\bpmenang\b|(m[-’\']?dpt(kan)?|mndpt(kan)?|mendpt(kan)?|mendapatkan|meraih)\s+(hadiah|cek|uang|mobil|\d+\s*unit|rp))|anda (\bmenang\b|\bmemenangkan\b|\bterpilih\b)|\bundian\b|\bgiveaway\b|klaim hadiah|(pin|kode)[\s_]*(pemenang|pmenan|undian|cek|triple|code)|cek\s*tunai|cektunai|dapat\s*cek\s*(rp|\d)|surat\s*keputusan.{0,45}(tri|3care|pin|hadiah|resmi)|simcard\s*anda.{0,30}(pemenang|hadiah|m-?dpt)|dana\s*bantuan\s*rp|total\s*hadiah\s*ratusan\s*juta)~u',
    ],
    [
        'code' => 'biaya_di_muka', 'category' => 'transfer', 'weight' => 35,
        'label' => 'Meminta bayar atau transfer di muka',
        'reason' => 'Pesan meminta kamu membayar lebih dulu (biaya admin, pajak, mahar, deposit, atau uang muka) sebelum menerima sesuatu.',
        'pattern' => '~(biaya (administrasi|pendaftaran|admin|pengiriman|pajak|pembatalan)|transfer (dulu|terlebih dahulu)|uang muka|\bdeposit\s+(dulu|awal|asuransi)\b|bayar\s+deposit|bayar (dulu|di muka)|\bmaharnya\b)~u',
    ],
    [
        'code' => 'instruksi_transfer_rekening', 'category' => 'transfer', 'weight' => 35,
        'label' => 'Instruksi langsung transfer ke rekening pribadi',
        'reason' => 'Pesan langsung menyuruh mentransfer uang ke nomor rekening atas nama perorangan atau mengarahkan pembayaran ke nomor baru/atasan.',
        'pattern' => '~((uangnya|uang\'?nya|pembayaran\'?nya|angsuran\'?nya|uang\s*kontrakan).{0,45}(di\s*)?(transfer|trnsfer|kirim|dikirim|bayar|diteruskan|terusin)|transfer(nya)?\s+(saja|aja)?\s*(uangnya\s+)?ke\s+(rek|bank|bni|bri|bca|mandiri|danamon)|(kirim|krim)\s+ke\s+(bni|bri|bca|mandiri)\s+aja|ini[,\s]*(no\.?\s*)?rekeningnya[.\s]*(bank|bri|bni|bca|mandiri)|\ba/?n[.:]?\s*[a-z].{0,35}(no\.?\s*rek|\[angka-panjang\])|(kalau|klo|bila)\s+(sudah|sdh|udah)\s+(di\s*)?(transfer|trnsfer|kirim|dikirim)\s+(sms|kbrin|kabarin)|kalau\s+mau\s+(di\s*)?(bayar|transfer|diteruskan)\s*(harap|,)\s*(hubungi|tlp|telpon|tipon|ke\s+bpk))~u',
    ],
    [
        'code' => 'catut_instansi', 'category' => 'penyamaran', 'weight' => 15,
        'label' => 'Mengatasnamakan bank, kurir, atau instansi',
        'reason' => 'Pesan mengaku dari bank, operator, kurir, atau pejabat/instansi resmi. Penipu sering mencatut nama lembaga tepercaya.',
        'pattern' => '~(pihak (bank|ojk|polisi|kepolisian|kurir|bea cukai|toko resmi)|petugas (bank|ojk|pajak)|call center|paket (anda|kamu) (tertahan|ditahan|tidak bisa)|pt\.?\s*(tri\s*care|3\s*care|m-?kios|indofood)|diminta\s*(segera\s*)?(hubungi|menghub|hbngi))~u',
    ],
    [
        'code' => 'minta_pinjam_kenalan', 'category' => 'penyamaran', 'weight' => 35,
        'label' => 'Mengaku kenalan/keluarga minta pulsa atau uang',
        'reason' => 'Pesan mengaku nomor baru dari keluarga/teman lalu meminta dikirimi pulsa atau uang, atau memakai kode jebakan transfer pulsa (*886*).',
        'pattern' => '~(ini (nomor|no|nmr|wa) baru|nomor (saya|aku|mama|bapak|papa) (ganti|baru)|no(mor)?\s*baru(nya|ku|q)|(tolong|tlong|tlng)\s*(transfer|trnsfer|pinjam(i)?)\b|(tolong|tlong|tlng|minta)?\s*(belikan|bliin|isikan|isi[\'’]?in|kirimin|kirimkan|kirimi|tukokno|pangmeulikeun)\s*(dulu|dl|ndisek|heula|besok|ayah|mama|bapak|bpa|papa|aku)?\s*(mama|bapak|bpa|papa|ayah|aku)?\s*(pulsa|ulsa|uang)\b|pake\s*no\s*temen|jangan\s*dulu\s*(tlp|sms|telepon)|pesan\s*suara.{0,50}\*886\*)~u',
    ],
    [
        'code' => 'modus_survei_properti', 'category' => 'penyamaran', 'weight' => 35,
        'label' => 'Modus survei rumah, tanah, atau mobil',
        'reason' => 'Pesan mengaku sudah melihat/survei rumah, tanah, atau mobil yang dijual lalu menyuruh menghubungi orang lain (suami/bapak) untuk negosiasi harga.',
        'pattern' => '~(((mengenai|mngenai|meganai|soal)\s+(rumah|tanah|mobil|kontrakan)|(rumah|tanah|mobil)\s*(dan\s*tanah\s*|&\s*tanah\s*)?(yg|yang|bpk|ibu)).{0,120}(survei|survey|cocok|liat|lihat|berminat|nego|hub\b|hubungi|suami\s*saya|bapa\s*sy|saudara\s*sy|sodara\s*sy|jgn\s*ditawarkan\s*lg))~u',
    ],
    [
        'code' => 'tautan_pendek', 'category' => 'tautan', 'weight' => 20,
        'label' => 'Tautan pendek yang menyembunyikan alamat',
        'reason' => 'Pesan memuat tautan pendek yang menyamarkan alamat situs tujuan sebenarnya.',
        'pattern' => '~(bit\.ly|tinyurl|\bs\.id|\bt\.ly|cutt\.ly|shorturl|rebrand\.ly|is\.gd|fb\.com/l\.)~u',
    ],
    [
        'code' => 'domain_mencurigakan', 'category' => 'tautan', 'weight' => 30,
        'label' => 'Alamat situs gratisan atau domain mencurigakan',
        'reason' => 'Pesan mengarahkan ke blog gratisan (blogspot, jimdo, weebly, webs, wix) atau domain tidak resmi yang sering dipakai penipuan.',
        'pattern' => '~((https?://|www\.)[^\s]*\.(xyz|top|click|buzz|icu|vip|loan|work|live|tk|blogspot\.com|jimdo\.com|weebly\.com|webs\.com|wix\.com/)|\b3care\d*\.com\b|\b[^\s]+\.(blogspot|jimdo|weebly|webs)\.com\b)~u',
    ],
    [
        'code' => 'apk_aplikasi', 'category' => 'tautan', 'weight' => 35,
        'label' => 'Meminta pasang aplikasi (file APK) dari luar',
        'reason' => 'Pesan meminta kamu memasang file APK dari luar Play Store/App Store. Aplikasi semacam ini bisa menyadap SMS dan menguras rekeningmu.',
        'pattern' => '~(\.apk\b|file apk|pasang aplikasi|install aplikasi|unduh aplikasi)~u',
    ],
    [
        'code' => 'untung_tidak_wajar', 'category' => 'iming_iming', 'weight' => 30,
        'label' => 'Janji penghasilan atau diskon barang miring tidak wajar',
        'reason' => 'Pesan menjanjikan uang besar dalam waktu singkat atau barang elektronik mahal (Blackberry/iPhone/Laptop) dengan diskon miring di luar kewajaran.',
        'pattern' => '~((\d+ ?(juta|jt|ribu|rb)|rp\.? ?[\d.,]{6,}).{0,25}(per ?hari|sehari|harian|per ?minggu|seminggu)|(big\s*sal[e]?|disc(ount|ond|n)?|discon|promo).{0,55}(blackberry|\bbb\b|dakota|onyx|torch|z10|iphone|gemini)|\b(blackberry|\bbb\b)\b.{0,45}(dakota|onyx|torch|z10|gemini))~u',
    ],
    [
        'code' => 'investasi_pasti', 'category' => 'iming_iming', 'weight' => 30,
        'label' => 'Janji untung pasti, judi/togel, atau investasi mencurigakan',
        'reason' => 'Pesan menjamin untung pasti tanpa risiko, menawarkan angka togel/judi online/slot gacor, atau mengajak kerja sama investasi uang dari luar negeri.',
        'pattern' => '~(pasti (untung|profit|cair)|tanpa (resiko|risiko)|jaminan (profit|untung)|modal kecil|tanpa modal|100% (aman|cair|untung|profit|tembus)|\btogel\b|angka\s*jitu|raja\s*shio|kalahkan\s*bandar|\b(casino|judi)\s*online\b|sportsbook|investasikan\s*uang\s*sy|profit\s*\d{2,3}%|\b(slot|slot\s*gacor|slot\s*online|situs\s*slot|link\s*slot|judol|taruhan\s*bola|sbobet|pragmatic(\s*play)?|maxwin|kakek\s*zeus|olympus|mahjong\s*ways|scatter(\s*hitam)?|pola\s*gacor|rtp\s*slot|bocoran\s*slot|depo\s*pulsa|depo\s*\d+k?|depo\s*receh|freebet|bonus\s*new\s*member|agen\s*slot|bandar\s*slot|situs\s*gacor|garansi\s*kekalahan|cashback\s*kekalahan|jackpot\s*(terbesar|slot)|menang\s*slot)\b)~iu',
    ],
    [
        'code' => 'loker_mudah', 'category' => 'lowongan', 'weight' => 30,
        'label' => 'Lowongan instan, spam agen pulsa, atau tiket/ijazah kilat',
        'reason' => 'Pesan menawarkan kerja instan tanpa seleksi, spam perekrutan agen pulsa/tiket, atau pembuatan ijazah kilat.',
        'pattern' => '~(kerja (santai|dari rumah)|tanpa (pengalaman|interview|wawancara|seleksi)|rekrutmen online|tugas (like|subscribe|follow)|like (dan|&) subscribe|(agen\s*pulsa|jual\s*pulsa|mkios|m-?kios|all\s*operator).{0,65}(v\.?5|p5|5=\d|daftar\s*ketik|harga\s*murah)|ijazah\s*(d3|s1|s2)\s*asli|(e-?tiket|tiket\s*(murah|pesawat)|tour[\s-]*travel).{0,65}(domestik|domestic|internasional|booking\s*online))~u',
    ],
    [
        'code' => 'pindah_chat', 'category' => 'penyamaran', 'weight' => 15,
        'label' => 'Mengajak pindah ke chat atau kontak pribadi',
        'reason' => 'Pesan mengarahkan transaksi ke chat pribadi (WhatsApp/Telegram/BBM) supaya tidak terlacak oleh sistem resmi.',
        'pattern' => '~(wa\.me|t\.me|hubungi (kami|wa)|chat (wa|pribadi)|\bjapri\b|via telegram|pin[\s:]*bb\b|invite\s*to\s*bbm)~u',
    ],
    [
        'code' => 'pinjol_instan', 'category' => 'iming_iming', 'weight' => 30,
        'label' => 'Pinjaman dana tunai / KTA / pelunasan kartu kredit',
        'reason' => 'Pesan menawarkan pinjaman tunai kilat, gesek tunai, atau jasa penutupan kartu kredit/KTA melalui nomor pribadi.',
        'pattern' => '~((pinjaman|pinjol|dana\s*(cair|tunai)|kredit\s*tanpa\s*a[ng]?gunan|\bkta\b|modal\s*usaha|pembiayaan\s*usaha).{0,65}(tanpa\s*(bi\s*checking|jaminan|agunan|survey|survei)|cair\s*(cepat|\d+\s*(menit|hari))|bunga\s*(rendah|0|[\d,]+\s*%)|syarat\s*(mudah|ktp|copy\s*ktp|pemilik\s*kartu|kartu\s*kredit)|proses\s*(dijamin|\d+\s*hari))|(bermasalah\s*dgn|penutupan|pelunasan).{0,30}(cc/kt|kartu\s*kredit)|\bapply\s*pinjaman\b)~u',
    ],
    [
        'code' => 'kenaikan_tarif_bank', 'category' => 'penyamaran', 'weight' => 35,
        'label' => 'Rekayasa kenaikan tarif transaksi atau autodebet bank',
        'reason' => 'Pesan mengklaim ada perubahan tarif transaksi bank (misal Rp 150rb/bulan) dan memaksamu mengklik tautan pembatalan. Bank resmi tidak pernah mengirimkan pesan semacam ini.',
        'pattern' => '~((perubahan|kenaikan)\s*tarif\s*(transaksi|antar\s*bank|bulanan|transfer|bca|bri|bni|mandiri)|tarif\s*(baru|transaksi|bulanan|transfer)\s*(menjadi\s*)?rp\s*150|saldo\s*(akan\s*)?terdebet\s*otomatis|(konfirmasi|lakukan)\s*pembatalan\s*(di|melalui|link)|batal[\s-]*tarif|skema\s*(baru\s*)?tarif\s*rp|tetap\s*menggunakan\s*tarif\s*lama)~iu',
    ],
    [
        'code' => 'lelang_sitaan_fiktif', 'category' => 'iming_iming', 'weight' => 35,
        'label' => 'Lelang barang sitaan atau cuci gudang fiktif',
        'reason' => 'Pesan menawarkan barang elektronik murah yang diklaim sebagai sitaan Bea Cukai/negara dan meminta pembayaran uang muka (DP) atau jaminan ke rekening pribadi.',
        'pattern' => '~(lelang\s*(sitaan|resmi|negara|online|bea\s*cukai|pegadaian)|sitaan\s*(bea\s*cukai|negara)|ex\s*bea\s*cukai|cuci\s*gudang\s*sitaan|bayar\s*uang\s*jaminan\s*dp|uang\s*jaminan\s*dp|stok\s*terbatas\s*hanya\s*\d+\s*unit\s*cuci\s*gudang)~iu',
    ],
];
