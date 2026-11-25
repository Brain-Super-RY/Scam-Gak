<?php
$guideBanks = [
    ['BCA', 'Halo BCA', '1500888', 'bca'],
    ['BMRI', 'Mandiri Call', '14000', 'mandiri'],
    ['BRI', 'BRI Contact', '1500017', 'bri'],
    ['BNI', 'BNI Call', '1500046', 'bni'],
    ['DANA', 'DANA Care', '1500445', 'dana'],
];
?>
<section aria-labelledby="page-title" class="rescue-page">
    <section class="rescue-hero" aria-labelledby="page-title">
        <div class="rescue-hero-left">
            <span class="rescue-hero-tag">Bantuan Penanganan Penipuan</span>
            <h1 id="page-title">Langkah Pengamanan Rekening &mdash; Saya sudah tertipu, harus apa?</h1>
            <p>Jika kejadian baru berlangsung dalam 2 jam terakhir, hubungi bank dan amankan perangkat. Pemulihan dana tidak dapat dijamin.</p>
        </div>
        <div class="rescue-hero-right">
            <span class="rescue-hero-label">Pengingat Penanganan</span>
            <time class="rescue-hero-time" datetime="PT2H">02:00:00</time>
            <a href="#darurat" class="rescue-hero-cta">Lihat Panduan</a>
        </div>
    </section>

    <nav class="sample-bar guide-nav-pills" aria-label="Lompat ke bagian panduan">
        <a href="#darurat" class="chip"><?= icon('shield', 15) ?> Langkah darurat</a>
        <a href="#call-center-bank" class="chip"><?= icon('phone', 15) ?> Panggilan Bank 24 Jam</a>
        <a href="#cs-script" class="chip"><?= icon('message', 15) ?> Panduan Bicara CS</a>
        <a href="#modus" class="chip"><?= icon('help', 15) ?> Kenali modus</a>
        <a href="#kanal-pelaporan" class="chip"><?= icon('link', 15) ?> Tempat lapor</a>
        <a href="/asisten" class="chip"><?= icon('message', 15) ?> Asisten Interaktif</a>
    </nav>

    <div class="rescue-grid" id="darurat">
        <div class="rescue-left">
            <section class="rescue-card" aria-labelledby="guide-steps-title">
                <h2 id="guide-steps-title" class="rescue-card-title">Tiga Langkah Pengamanan</h2>
                <p class="rescue-card-sub">Ikuti langkah berikut sesuai kondisi perangkat dan rekening Anda.</p>
                <ol class="rescue-steps">
                    <li class="rescue-step rescue-step--safe"><strong><span class="rescue-num">01</span> Mode Pesawat</strong><span>Segera aktifkan mode pesawat untuk memutus akses jaringan dan kontrol malware APK.</span></li>
                    <li class="rescue-step rescue-step--warn"><strong><span class="rescue-num">02</span> Hapus Aplikasi Berbahaya</strong><span>Hapus paket APK penipuan dari pengaturan aplikasi dan cabut seluruh izin akses SMS/aksesibilitas.</span></li>
                    <li class="rescue-step rescue-step--danger"><strong><span class="rescue-num">03</span> Hubungi Bank Resmi</strong><span>Gunakan telepon lain untuk memblokir rekening dan kartu debit/kredit melalui kontak resmi.</span></li>
                </ol>
                <ol class="steps steps--cards">
                    <li><span><strong>Hubungi bank</strong> untuk blokir rekening/m-banking: BCA <a href="tel:1500888">1500888</a>, Mandiri <a href="tel:14000">14000</a>, BRI <a href="tel:1500017">1500017</a>, BNI <a href="tel:1500046">1500046</a>, BSI <a href="tel:14040">14040</a></span></li>
                    <li><span><strong>Pasang file .APK?</strong> Nyalakan Mode Pesawat, lalu hapus aplikasinya di Pengaturan.</span></li>
                    <li><span><strong>Simpan bukti:</strong> tangkapan layar chat, nomor pelaku, dan bukti transfer.</span></li>
                    <li><span><strong>Lapor ke OJK (IASC):</strong> telepon <a href="tel:157">157</a> atau <a href="https://wa.me/6281157157157" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="WhatsApp Resmi OJK 157">WA 081-157-157-157</a>.</span></li>
                    <li><span><strong>Waspada penipuan kedua:</strong> tawaran "jasa pengembalian dana / balikin uang" pasti penipuan lanjutan.</span></li>
                </ol>
            </section>

            <section class="rescue-card" id="cs-script" aria-labelledby="cs-script-title">
                <h2 id="cs-script-title" class="rescue-card-title">Panduan Bicara ke Customer Service Bank</h2>
                <span class="badge badge--low">Contoh Kalimat Resmi</span>
                <blockquote class="cs-script-quote">
                    &ldquo;Halo, saya baru saja menjadi korban penipuan transfer uang. Mohon bantuannya untuk segera memblokir akun m-banking saya dan melakukan penahanan saldo (freeze) pada rekening bank tujuan pelaku.&rdquo;
                </blockquote>
                <p class="muted"><strong>Data yang wajib disiapkan di depan Anda:</strong> Nomor rekening Anda, nomor rekening pelaku &amp; bank tujuan, bukti struk mutasi/transfer, dan nomor KTP pelapor.</p>
            </section>
        </div>

        <aside class="rescue-right" id="call-center-bank" aria-label="Informasi darurat">
            <section class="rescue-card" aria-labelledby="guide-bank-title">
                <h2 id="guide-bank-title" class="rescue-card-title"><span class="rescue-dot" aria-hidden="true"></span> Kontak Darurat Perbankan</h2>
                <p class="rescue-card-sub">Hubungi bank untuk meminta bantuan pengamanan rekening.</p>
                <ul class="rescue-banks">
                    <?php foreach ($guideBanks as [$code, $name, $tel, $mod]): ?>
                        <li class="rescue-bank">
                            <span class="rescue-logo rescue-logo--<?= $mod ?>" aria-hidden="true"><?= $code ?></span>
                            <span class="rescue-bank-detail"><strong><?= $name ?></strong><span class="rescue-tel"><?= $tel ?></span></span>
                            <a href="tel:<?= $tel ?>" class="rescue-call" aria-label="Hubungi <?= $name ?> <?= $tel ?>">Hubungi</a>
                        </li>
                    <?php endforeach; ?>
                    <li class="rescue-bank rescue-bank--ojk">
                        <span class="rescue-logo rescue-logo--ojk" aria-hidden="true">IASC</span>
                        <span class="rescue-bank-detail"><strong>OJK Satgas IASC</strong><span class="rescue-tel">Hotline: 157</span></span>
                        <a href="tel:157" class="rescue-call rescue-call--danger" aria-label="Hubungi OJK Satgas IASC 157">Hubungi</a>
                    </li>
                </ul>
                <p class="rescue-portal">Portal Anti-Scam OJK: <a href="https://iasc.ojk.go.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="IASC OJK">iasc.ojk.go.id</a></p>
            </section>

            <section class="rescue-card" aria-labelledby="guide-doc-title">
                <h2 id="guide-doc-title" class="rescue-card-title">Dokumen BAP &amp; Lembar STPL</h2>
                <p class="rescue-card-sub">Formulir laporan polisi dan sanggahan transaksi bank dalam format A4.</p>
                <div class="rescue-file-info">
                    <span class="rescue-file-icon" aria-hidden="true"><?= icon('file', 18) ?></span>
                    <div class="rescue-file-meta">
                        <strong>Dokumen PDF &middot; A4</strong>
                        <span class="rescue-file-status"><span class="rescue-dot" aria-hidden="true"></span> Siap Unduh &amp; Cetak</span>
                    </div>
                </div>
                <div class="rescue-actions">
                    <a href="/panduan/formulir-bap.pdf" class="rescue-btn rescue-btn--primary"><?= icon('download', 16) ?> Unduh Format Laporan (PDF)</a>
                    <button type="button" class="rescue-btn" data-print><?= icon('file', 16) ?> Cetak Formulir</button>
                </div>
            </section>
        </aside>
    </div>

    <section class="rescue-card" aria-labelledby="guide-evidence-title">
        <h2 id="guide-evidence-title" class="rescue-card-title">Bukti yang Perlu Disimpan</h2>
        <p class="rescue-card-sub">Simpan bukti berikut untuk membantu pelaporan sebelum melakukan reset pabrik.</p>
        <ol class="rescue-evidence">
            <li><strong><span class="rescue-num">01</span> Tangkapan Layar</strong><span>Tangkapan layar chat utuh, nomor telepon pelaku, serta histori panggilan.</span></li>
            <li><strong><span class="rescue-num">02</span> Bukti Transfer / Mutasi</strong><span>Rekening koran, nomor transaksi, serta nomor rekening penampung.</span></li>
            <li><strong><span class="rescue-num">03</span> Tautan Mencurigakan</strong><span>Salinan alamat situs tautan asli atau nama berkas paket APK malware.</span></li>
            <li><strong><span class="rescue-num">04</span> Waktu Transaksi</strong><span>Catatan tanggal, jam, dan menit kejadian tepat sesuai riwayat mutasi.</span></li>
        </ol>
    </section>

    <!-- Emergency Assistant Interaktif -->
    <div class="victim-callout">
        <div class="victim-callout-inner">
            <div class="victim-callout-left">
                <div class="victim-callout-icon" aria-hidden="true">
                    <?= icon('message', 20) ?>
                </div>
                <div class="victim-callout-text">
                    <div class="victim-callout-meta">
                        <span class="victim-callout-badge">Konsultasi Interaktif Siaga</span>
                        <span class="victim-callout-sub">&bull; Panduan Bertahap Tanpa Menghakimi</span>
                    </div>
                    <h2>Butuh panduan langkah demi langkah sesuai kasus Anda?</h2>
                    <p class="victim-callout-desc">Asisten Darurat kami siap membimbing Anda mengamankan akun m-banking, memulihkan HP dari APK, atau menyusun kronologi pelaporan polisi.</p>
                </div>
            </div>
            <div class="victim-callout-actions">
                <a href="/asisten" class="btn btn--primary victim-callout-btn"><?= icon('message', 16) ?> Buka Asisten Darurat Interaktif</a>
            </div>
        </div>
    </div>

    <!-- Kenali Ragam Modus -->
    <div class="block" id="modus">
        <h2>Kenali modusnya</h2>
        <div class="quick-steps">
            <div class="quick-step"><span class="step-num"><?= icon('link', 16) ?></span><div><strong>Link palsu</strong><span>Jangan klik link dari nomor asing atau domain tiruan.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('lock', 16) ?></span><div><strong>Minta kode OTP</strong><span>Pihak bank atau aplikasi resmi tidak pernah meminta OTP/PIN.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('file', 16) ?></span><div><strong>File .APK</strong><span>Undangan pernikahan, resi, surat tilang, atau tagihan asli bukan berkas APK.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('gift', 16) ?></span><div><strong>Undian palsu</strong><span>Pemenang undian resmi tidak pernah memungut biaya transfer pajak di awal.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('briefcase', 16) ?></span><div><strong>Kerja "like video"</strong><span>Pekerjaan sah tidak pernah menuntut uang deposit atau setoran tugas.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('phone', 16) ?></span><div><strong>Mama minta pulsa</strong><span>Verifikasi langsung dengan menghubungi nomor lama keluarga Anda terlebih dahulu.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('credit-card', 16) ?></span><div><strong>Investasi &amp; pinjol</strong><span>Periksa legalitas izin entitas melalui <a href="https://wa.me/6281157157157" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="WhatsApp Resmi OJK 157">WA OJK 081-157-157-157</a>.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('warning', 16) ?></span><div><strong>Salah transfer</strong><span>Jangan pernah mentransfer balik secara mandiri, segera laporkan ke bank.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('users', 16) ?></span><div><strong>Suara AI keluarga</strong><span>Sepakati kata sandi verbal rahasia keluarga untuk verifikasi panggilan mencurigakan.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('shield', 16) ?></span><div><strong>Video call "polisi"</strong><span>Aparat kepolisian tidak pernah melakukan interogasi atau transfer via WhatsApp.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('zap', 16) ?></span><div><strong>QR / QRIS palsu</strong><span>Selalu periksa nama merchant resmi sebelum memasukkan nominal atau PIN.</span></div></div>
            <div class="quick-step"><span class="step-num"><?= icon('layers', 16) ?></span><div><strong>Untung kecil dulu</strong><span>Pencairan komisi awal adalah umpan psikologis. Segera hentikan saat diminta deposit.</span></div></div>
        </div>
    </div>

    <!-- Kanal Pelaporan Resmi -->
    <div class="block" id="kanal-pelaporan">
        <h2>Direktori Saluran Pengaduan Resmi</h2>
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Direktori lembaga dan kanal resmi pengaduan penipuan digital di Indonesia</caption>
                <thead>
                    <tr><th scope="col">Layanan</th><th scope="col">Untuk</th><th scope="col">Kontak</th></tr>
                </thead>
                <tbody>
                    <tr><td><strong>IASC (OJK)</strong></td><td>Blokir rekening penipu</td><td><a href="tel:157">157</a> / <a href="https://wa.me/6281157157157" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="WhatsApp Resmi OJK 157">WA 081-157-157-157</a></td></tr>
                    <tr><td><strong>CekRekening.id</strong></td><td>Cek &amp; lapor rekening</td><td><a href="https://cekrekening.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="CekRekening.id (Kementerian Komdigi RI)">cekrekening.id</a></td></tr>
                    <tr><td><strong>AduanNomor.id</strong></td><td>Lapor nomor HP</td><td><a href="https://aduannomor.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="AduanNomor.id (Kementerian Komdigi RI)">aduannomor.id</a></td></tr>
                    <tr><td><strong>AduanKonten.id</strong></td><td>Lapor link/akun</td><td><a href="https://aduankonten.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="AduanKonten.id (Kementerian Komdigi RI)">aduankonten.id</a></td></tr>
                    <tr><td><strong>Patroli Siber</strong></td><td>Lapor ke polisi</td><td><a href="https://patrolisiber.id" target="_blank" rel="noopener noreferrer" data-external-link data-site-name="Patroli Siber (Bareskrim Polri)">patrolisiber.id</a> / <a href="tel:110">110</a></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Lembar Berita Acara Cetak Cepat A4 (Hanya muncul saat cetak) -->
    <div class="print-only-sheet" id="print-sheet">
        <h2>LEMBAR BERITA ACARA DARURAT PENIPUAN SIBER</h2>
        <p>Dokumen Lampiran Pelaporan Resmi Korban ke Sentra Pelayanan Kepolisian Terpadu (SPKT) / CS Bank</p>
        <hr>
        <p><strong>DATA PELAPOR (KORBAN):</strong></p>
        <p>Nama Lengkap: __________________________________________________</p>
        <p>Nomor NIK/KTP: __________________________________________________</p>
        <p>Nomor Ponsel: __________________________________________________</p>
        <p>Bank Pelapor &amp; Rekening: _________________________________________</p>
        <hr>
        <p><strong>DATA TERDUGA PELAKU:</strong></p>
        <p>Bank &amp; Rekening Tujuan: ________________________________________</p>
        <p>Nama Pemilik Rekening Pelaku: ___________________________________</p>
        <p>Nominal Kerugian: Rp ___________________________________________</p>
        <p>Waktu Kejadian: _____ / _____ / 2026  Pukul: ____:____ WIB</p>
        <hr>
        <p><strong>CHECKLIST BUKTI YANG WAJIB DILAMPIRKAN:</strong></p>
        <p>[ ] Tangkapan layar mutasi rekening koran asli yang memuat kode transaksi.</p>
        <p>[ ] Tangkapan layar nomor kontak / profil WhatsApp / Telegram / SMS pelaku.</p>
        <p>[ ] Riwayat percakapan digital utuh sebelum nomor diblokir.</p>
        <p>[ ] Nomor Laporan Insiden CS Bank (Nomor Tiket Aduan Pelanggan).</p>
    </div>

    <div class="actions">
        <a class="btn btn--primary" href="/"><?= icon('check', 16) ?> Periksa pesan</a>
        <a class="btn btn--secondary" href="/asisten"><?= icon('message', 16) ?> Asisten Darurat Interaktif</a>
        <button type="button" class="btn btn--secondary" data-print><?= icon('download', 16) ?> Cetak panduan</button>
    </div>
</section>
