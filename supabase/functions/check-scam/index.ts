import "jsr:@supabase/functions-js/edge-runtime.d.ts";

const RULES = [
  { code: 'otp_pin', category: 'data_rahasia', weight: 35, label: 'Meminta kode rahasia (OTP/PIN)', pattern: /(\b(otp|kode verifikasi|kode rahasia|kode sms)\b|(\bkirim|\bmasukkan|\bisi(?!\s*ulang)|\bsebutkan|\bberikan|\bkonfirmasi|\bverifikasi).{0,40}\b(pin|otp|kode(?!\s*(transaksi|voucher|agen|cek|undian|pemenang)))\b|\bpin\b.{0,30}(mobile banking|atm|akun|kartu|anda di)|format\s+po\.pin\s+kirim)/i },
  { code: 'data_pribadi', category: 'data_rahasia', weight: 30, label: 'Meminta data pribadi atau akses akun', pattern: /(foto (ktp|selfie)|copy (ktp|kartu kredit)|data diri|nomor ktp|\bnik\b|\bcvv\b|kartu kredit|password|kata sandi|nomor rekening|rekning tbungn anda error)/i },
  { code: 'desakan_waktu', category: 'tekanan', weight: 15, label: 'Mendesak harus cepat', pattern: /(segera|sekarang juga|sekarang\s+penting|secepatnya|hari ini (juga|terakhir)|dalam \d+ ?(jam|menit)|batas waktu|akun (anda|kamu) (akan )?(diblokir|ditutup|dibekukan)|penting (banget|bgt|sekali)|cepet saiki)/i },
  { code: 'ancaman', category: 'tekanan', weight: 20, label: 'Mengandung ancaman atau masalah darurat', pattern: /(diblokir permanen|kasus hukum|surat panggilan|akan dilaporkan|denda sebesar|ditangkap|kantor polisi|masuk rumah sakit|musibah mendadak|pembayaran anda sudah jatuh tempo silahkan melapor)/i },
  { code: 'hadiah_undian', category: 'iming_iming', weight: 35, label: 'Klaim hadiah atau undian mencurigakan', pattern: /((selamat|slmt|slmat).{0,55}(\bmenang\b|\bmemenangkan\b|\bterpilih\b|t[.,']?pilih|t[.']?dftar|\bpemenang\b|\bpmenang\b|(m[-’']?dpt(kan)?|mndpt(kan)?|mendpt(kan)?|mendapatkan|meraih)\s+(hadiah|cek|uang|mobil|\d+\s*unit|rp))|anda (\bmenang\b|\bmemenangkan\b|\bterpilih\b)|\bundian\b|\bgiveaway\b|klaim hadiah|(pin|kode)[\s_]*(pemenang|pmenan|undian|cek|triple|code)|cek\s*tunai|cektunai|dapat\s*cek\s*(rp|\d)|surat\s*keputusan.{0,45}(tri|3care|pin|hadiah|resmi)|simcard\s*anda.{0,30}(pemenang|hadiah|m-?dpt)|dana\s*bantuan\s*rp|total\s*hadiah\s*ratusan\s*juta)/i },
  { code: 'biaya_di_muka', category: 'transfer', weight: 35, label: 'Meminta bayar atau transfer di muka', pattern: /(biaya (administrasi|pendaftaran|admin|pengiriman|pajak|pembatalan)|transfer (dulu|terlebih dahulu)|uang muka|\bdeposit\s+(dulu|awal|asuransi)\b|bayar\s+deposit|bayar (dulu|di muka)|\bmaharnya\b)/i },
  { code: 'instruksi_transfer_rekening', category: 'transfer', weight: 35, label: 'Instruksi langsung transfer ke rekening pribadi', pattern: /((uangnya|uang'?nya|pembayaran'?nya|angsuran'?nya|uang\s*kontrakan).{0,45}(di\s*)?(transfer|trnsfer|kirim|dikirim|bayar|diteruskan|terusin)|transfer(nya)?\s+(saja|aja)?\s*(uangnya\s+)?ke\s+(rek|bank|bni|bri|bca|mandiri|danamon)|(kirim|krim)\s+ke\s+(bni|bri|bca|mandiri)\s+aja|ini[,\s]*(no\.?\s*)?rekeningnya[.\s]*(bank|bri|bni|bca|mandiri)|\ba\/?n[.:]?\s*[a-z].{0,35}(no\.?\s*rek|\[angka-panjang\])|(kalau|klo|bila)\s+(sudah|sdh|udah)\s+(di\s*)?(transfer|trnsfer|kirim|dikirim)\s+(sms|kbrin|kabarin)|kalau\s+mau\s+(di\s*)?(bayar|transfer|diteruskan)\s*(harap|,)\s*(hubungi|tlp|telpon|tipon|ke\s+bpk))/i },
  { code: 'catut_instansi', category: 'penyamaran', weight: 15, label: 'Mengatasnamakan bank, kurir, atau instansi', pattern: /(pihak (bank|ojk|polisi|kepolisian|kurir|bea cukai|toko resmi)|petugas (bank|ojk|pajak)|call center|paket (anda|kamu) (tertahan|ditahan|tidak bisa)|pt\.?\s*(tri\s*care|3\s*care|m-?kios|indofood)|diminta\s*(segera\s*)?(hubungi|menghub|hbngi))/i },
  { code: 'minta_pinjam_kenalan', category: 'penyamaran', weight: 35, label: 'Mengaku kenalan/keluarga minta pulsa atau uang', pattern: /(ini (nomor|no|nmr|wa) baru|nomor (saya|aku|mama|bapak|papa) (ganti|baru)|no(mor)?\s*baru(nya|ku|q)|(tolong|tlong|tlng)\s*(transfer|trnsfer|pinjam(i)?)\b|(tolong|tlong|tlng|minta)?\s*(belikan|bliin|isikan|isi['’]?in|kirimin|kirimkan|kirimi|tukokno|pangmeulikeun)\s*(dulu|dl|ndisek|heula|besok|ayah|mama|bapak|bpa|papa|aku)?\s*(mama|bapak|bpa|papa|ayah|aku)?\s*(pulsa|ulsa|uang)\b|pake\s*no\s*temen|jangan\s*dulu\s*(tlp|sms|telepon)|pesan\s*suara.{0,50}\*886\*)/i },
  { code: 'modus_survei_properti', category: 'penyamaran', weight: 35, label: 'Modus survei rumah, tanah, atau mobil', pattern: /(((mengenai|mngenai|meganai|soal)\s+(rumah|tanah|mobil|kontrakan)|(rumah|tanah|mobil)\s*(dan\s*tanah\s*|&\s*tanah\s*)?(yg|yang|bpk|ibu)).{0,120}(survei|survey|cocok|liat|lihat|berminat|nego|hub\b|hubungi|suami\s*saya|bapa\s*sy|saudara\s*sy|sodara\s*sy|jgn\s*ditawarkan\s*lg))/i },
  { code: 'tautan_pendek', category: 'tautan', weight: 20, label: 'Tautan pendek yang menyembunyikan alamat', pattern: /(bit\.ly|tinyurl|\bs\.id|\bt\.ly|cutt\.ly|shorturl|rebrand\.ly|is\.gd|fb\.com\/l\.)/i },
  { code: 'domain_mencurigakan', category: 'tautan', weight: 30, label: 'Alamat situs gratisan atau domain mencurigakan', pattern: /((https?:\/\/|www\.)[^\s]*\.(xyz|top|click|buzz|icu|vip|loan|work|live|tk|blogspot\.com|jimdo\.com|weebly\.com|webs\.com|wix\.com\/)|\b3care\d*\.com\b|\b[^\s]+\.(blogspot|jimdo|weebly|webs)\.com\b)/i },
  { code: 'apk_aplikasi', category: 'tautan', weight: 35, label: 'Meminta pasang aplikasi (file APK) dari luar', pattern: /(\.apk\b|file apk|pasang aplikasi|install aplikasi|unduh aplikasi)/i },
  { code: 'untung_tidak_wajar', category: 'iming_iming', weight: 30, label: 'Janji penghasilan atau diskon barang miring tidak wajar', pattern: /((\d+ ?(juta|jt|ribu|rb)|rp\.? ?[\d.,]{6,}).{0,25}(per ?hari|sehari|harian|per ?minggu|seminggu)|(big\s*sal[e]?|disc(ount|ond|n)?|discon|promo).{0,55}(blackberry|\bbb\b|dakota|onyx|torch|z10|iphone|gemini)|\b(blackberry|\bbb\b)\b.{0,45}(dakota|onyx|torch|z10|gemini))/i },
  { code: 'investasi_pasti', category: 'iming_iming', weight: 30, label: 'Janji untung pasti, judi/togel, atau investasi mencurigakan', pattern: /(pasti (untung|profit|cair)|tanpa (resiko|risiko)|jaminan (profit|untung)|modal kecil|tanpa modal|100% (aman|cair|untung|profit|tembus)|\btogel\b|angka\s*jitu|raja\s*shio|kalahkan\s*bandar|\b(casino|judi)\s*online\b|sportsbook|investasikan\s*uang\s*sy|profit\s*\d{2,3}%|\b(slot|slot\s*gacor|slot\s*online|situs\s*slot|link\s*slot|judol|taruhan\s*bola|sbobet|pragmatic(\s*play)?|maxwin|kakek\s*zeus|olympus|mahjong\s*ways|scatter(\s*hitam)?|pola\s*gacor|rtp\s*slot|bocoran\s*slot|depo\s*pulsa|depo\s*\d+k?|depo\s*receh|freebet|bonus\s*new\s*member|agen\s*slot|bandar\s*slot|situs\s*gacor|garansi\s*kekalahan|cashback\s*kekalahan|jackpot\s*(terbesar|slot)|menang\s*slot)\b)/i },
  { code: 'loker_mudah', category: 'lowongan', weight: 30, label: 'Lowongan instan, spam agen pulsa, atau tiket/ijazah kilat', pattern: /(kerja (santai|dari rumah)|tanpa (pengalaman|interview|wawancara|seleksi)|rekrutmen online|tugas (like|subscribe|follow)|like (dan|&) subscribe|(agen\s*pulsa|jual\s*pulsa|mkios|m-?kios|all\s*operator).{0,65}(v\.?5|p5|5=\d|daftar\s*ketik|harga\s*murah)|ijazah\s*(d3|s1|s2)\s*asli|(e-?tiket|tiket\s*(murah|pesawat)|tour[\s-]*travel).{0,65}(domestik|domestic|internasional|booking\s*online))/i },
  { code: 'pindah_chat', category: 'penyamaran', weight: 15, label: 'Mengajak pindah ke chat atau kontak pribadi', pattern: /(wa\.me|t\.me|hubungi (kami|wa)|chat (wa|pribadi)|\bjapri\b|via telegram|pin[\s:]*bb\b|invite\s*to\s*bbm)/i },
  { code: 'pinjol_instan', category: 'iming_iming', weight: 30, label: 'Pinjaman dana tunai / KTA / pelunasan kartu kredit', pattern: /((pinjaman|pinjol|dana\s*(cair|tunai)|kredit\s*tanpa\s*a[ng]?gunan|\bkta\b|modal\s*usaha|pembiayaan\s*usaha).{0,65}(tanpa\s*(bi\s*checking|jaminan|agunan|survey|survei)|cair\s*(cepat|\d+\s*(menit|hari))|bunga\s*(rendah|0|[\d,]+\s*%)|syarat\s*(mudah|ktp|copy\s*ktp|pemilik\s*kartu|kartu\s*kredit)|proses\s*(dijamin|\d+\s*hari))|(bermasalah\s*dgn|penutupan|pelunasan).{0,30}(cc\/kt|kartu\s*kredit)|\bapply\s*pinjaman\b)/i },
  { code: 'kenaikan_tarif_bank', category: 'penyamaran', weight: 35, label: 'Rekayasa kenaikan tarif transaksi atau autodebet bank', pattern: /((perubahan|kenaikan)\s*tarif\s*(transaksi|antar\s*bank|bulanan|transfer|bca|bri|bni|mandiri)|tarif\s*(baru|transaksi|bulanan|transfer)\s*(menjadi\s*)?rp\s*150|saldo\s*(akan\s*)?terdebet\s*otomatis|(konfirmasi|lakukan)\s*pembatalan\s*(di|melalui|link)|batal[\s-]*tarif|skema\s*(baru\s*)?tarif\s*rp|tetap\s*menggunakan\s*tarif\s*lama)/i },
  { code: 'lelang_sitaan_fiktif', category: 'iming_iming', weight: 35, label: 'Lelang barang sitaan atau cuci gudang fiktif', pattern: /(lelang\s*(sitaan|resmi|negara|online|bea\s*cukai|pegadaian)|sitaan\s*(bea\s*cukai|negara)|ex\s*bea\s*cukai|cuci\s*gudang\s*sitaan|bayar\s*uang\s*jaminan\s*dp|uang\s*jaminan\s*dp|stok\s*terbatas\s*hanya\s*\d+\s*unit\s*cuci\s*gudang)/i },
];

Deno.serve(async (req: Request) => {
  const corsHeaders = {
    'Access-Control-Allow-Origin': '*',
    'Access-Control-Allow-Headers': 'authorization, x-client-info, apikey, content-type',
    'Content-Type': 'application/json',
  };

  if (req.method === 'OPTIONS') {
    return new Response('ok', { headers: corsHeaders });
  }

  try {
    let text = '';
    if (req.method === 'POST') {
      const body = await req.json().catch(() => ({}));
      text = String(body.message || body.text || '');
    } else {
      const url = new URL(req.url);
      text = url.searchParams.get('message') || url.searchParams.get('text') || '';
    }

    if (!text.trim()) {
      return new Response(JSON.stringify({
        error: 'Pesan tidak boleh kosong',
        status: 400
      }), { status: 400, headers: corsHeaders });
    }

    // Heuristic Matching
    const matchedFlags: any[] = [];
    let score = 0;

    for (const rule of RULES) {
      if (rule.pattern.test(text)) {
        matchedFlags.push({
          code: rule.code,
          category: rule.category,
          label: rule.label,
          weight: rule.weight
        });
        score += rule.weight;
      }
    }

    // Clamping score 0-100
    score = Math.min(100, Math.max(0, score));

    // Determine risk level & label
    let level = 'low';
    let label = 'Belum ditemukan tanda scam';
    if (score >= 60) {
      level = 'high';
      label = 'Kemungkinan besar penipuan';
    } else if (score >= 30) {
      level = 'medium';
      label = 'Mencurigakan, waspada';
    }

    // Entity extraction (URLs, Phones, Accounts)
    const urls = text.match(/https?:\/\/[^\s]+|www\.[^\s]+/gi) || [];
    const phones = text.match(/(?:\+62|62|08)[0-9\s\-]{8,15}/g) || [];
    const accounts = text.match(/\b\d{10,16}\b/g) || [];

    const result = {
      success: true,
      score,
      level,
      label,
      flags_count: matchedFlags.length,
      flags: matchedFlags,
      entities: {
        urls,
        phones,
        accounts
      },
      verified_by: 'Scam Gak? Serverless Edge Backend on Supabase'
    };

    return new Response(JSON.stringify(result, null, 2), {
      status: 200,
      headers: corsHeaders
    });
  } catch (err: any) {
    return new Response(JSON.stringify({
      error: err.message || 'Internal server error',
      success: false
    }), { status: 500, headers: corsHeaders });
  }
});
