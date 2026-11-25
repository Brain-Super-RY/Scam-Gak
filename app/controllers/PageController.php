<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;

final class PageController
{
    public function guide(): void
    {
        View::render('guide', ['title' => 'Saya sudah tertipu, harus apa?']);
    }

    public function about(): void
    {
        View::render('about', [
            'title'     => 'Tentang',
            'dbEnabled' => config('app')['db_enabled'],
        ]);
    }

    /** Unduh Formulir BAP & Lembar STPL Penipuan Siber dalam format PDF A4 asli (100% Native). */
    public function downloadBapPdf(): void
    {
        $lines = [
            ['LEMBAR BERITA ACARA DARURAT PENIPUAN SIBER (BAP / STPL)', 14, true],
            ['Lampiran Pelaporan Resmi Korban ke CS Bank, IASC OJK (157) & Patroli Siber Polri', 9.5, false],
            ['--------------------------------------------------------------------------------', 9.5, false],
            ['A. DATA PELAPOR (KORBAN)', 11.5, true],
            ['1. Nama Lengkap          : __________________________________________________', 10, false],
            ['2. Nomor NIK / KTP       : __________________________________________________', 10, false],
            ['3. Nomor Ponsel / WA     : __________________________________________________', 10, false],
            ['4. Bank & Rek. Pelapor   : __________________________________________________', 10, false],
            ['', 6, false],
            ['B. DATA TERDUGA PELAKU & TRANSAKSI', 11.5, true],
            ['1. Bank / E-Wallet Tujuan: __________________________________________________', 10, false],
            ['2. Nomor Rekening Pelaku : __________________________________________________', 10, false],
            ['3. Nama Pemilik Rekening : __________________________________________________', 10, false],
            ['4. Nominal Kerugian (Rp) : Rp _______________________________________________', 10, false],
            ['5. Waktu Kejadian        : ____ / ____ / 2026    Pukul: ____ : ____ WIB', 10, false],
            ['6. Media / Modus         : [ ] WhatsApp  [ ] SMS  [ ] File .APK  [ ] Tautan Web', 10, false],
            ['7. Tautan / Nama APK     : __________________________________________________', 10, false],
            ['', 6, false],
            ['C. RINGKASAN KRONOLOGI SINGKAT', 11.5, true],
            ['________________________________________________________________________________', 10, false],
            ['________________________________________________________________________________', 10, false],
            ['________________________________________________________________________________', 10, false],
            ['', 6, false],
            ['D. CHECKLIST BUKTI YANG WAJIB DILAMPIRKAN', 11.5, true],
            ['[ ] Tangkapan layar mutasi / resi transfer bank asli yang memuat kode referensi.', 10, false],
            ['[ ] Tangkapan layar profil WhatsApp/Telegram/SMS & nomor telepon pelaku.', 10, false],
            ['[ ] Riwayat percakapan digital utuh (sebelum akun pelaku diblokir).', 10, false],
            ['[ ] Nomor Tiket Pengaduan CS Bank (minta blokir rekening & penahanan dana).', 10, false],
            ['', 6, false],
            ['E. KANAL PELAPORAN RESMI NASIONAL (SIMPAN & HUBUNGI SEGERA)', 11.5, true],
            ['* Bank Resmi: BCA 1500888 | Mandiri 14000 | BRI 1500017 | BNI 1500046 | BSI 14040', 9.5, false],
            ['* OJK / Satgas IASC (Anti-Scam Center): Hotline 157 | Portal: https://iasc.ojk.go.id', 9.5, false],
            ['* Komdigi RI: https://cekrekening.id | https://aduannomor.id | https://aduankonten.id', 9.5, false],
            ['* Kepolisian RI (SPKT / Patroli Siber): Call Center 110 | https://patrolisiber.id', 9.5, false],
            ['--------------------------------------------------------------------------------', 9.5, false],
            ['Diterbitkan oleh Scam Gak? (https://scam-gak.vercel.app) - Formulir Panduan Publik A4', 8.5, false],
        ];

        $stream = "BT\n";
        $y = 785.0;
        foreach ($lines as [$text, $size, $bold]) {
            $font = $bold ? 'F2' : 'F1';
            if ($text !== '') {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
                $stream .= sprintf("/%s %.1F Tf\n1 0 0 1 48 %.1F Tm\n(%s) Tj\n", $font, $size, $y, $escaped);
            }
            $y -= ($size >= 13 ? 22 : ($size >= 11 ? 18 : ($size <= 7 ? 10 : 16)));
        }
        $stream .= "ET\n";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
            6 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Formulir-BAP-STPL-ScamGak.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store');
        echo $pdf;
    }
}
