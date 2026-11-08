import "jsr:@supabase/functions-js/edge-runtime.d.ts";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, x-client-info, apikey, content-type",
  "Access-Control-Allow-Methods": "POST, OPTIONS",
};

interface AssistantRequest {
  message?: string;
  node_id?: string;
  bank?: string;
  session_id?: string;
}

interface ActionStep {
  step: number;
  title: string;
  detail: string;
}

interface ContactItem {
  entity: string;
  channel: string;
  contact: string;
  notes: string;
}

const BANK_DIRECTORIES: Record<string, ContactItem> = {
  bca: { entity: "Bank BCA", channel: "Halo BCA", contact: "1500888", notes: "Telepon resmi 24 jam atau via aplikasi haloBCA (bebas pulsa VoIP)." },
  mandiri: { entity: "Bank Mandiri", channel: "Mandiri Call", contact: "14000", notes: "Telepon 24 jam untuk blokir kartu debit/kredit dan akses Livin'." },
  bri: { entity: "Bank BRI", channel: "Contact BRI", contact: "14017 / 1500017", notes: "Layanan 24 jam blokir rekening dan akun BRImo." },
  bni: { entity: "Bank BNI", channel: "BNI Call", contact: "1500046", notes: "Layanan blokir cepat akun BNI Mobile dan kartu debit." },
  bsi: { entity: "Bank Syariah Indonesia", channel: "BSI Call", contact: "14040", notes: "Blokir darurat BSI Mobile dan kartu Hasanah." },
  dana: { entity: "DANA Indonesia", channel: "Customer Care", contact: "1500445 / help@dana.id", notes: "Freeze akun DANA dan laporkan transaksi mencurigakan." }
};

const OFFICIAL_REGULATORS: ContactItem[] = [
  {
    entity: "Satgas Pasti OJK & IASC",
    channel: "Telepon Konsumen OJK",
    contact: "157",
    notes: "Layanan pengaduan konsumen jasa keuangan resmi OJK (Senin-Jumat 08:00-17:00)."
  },
  {
    entity: "WhatsApp Resmi OJK",
    channel: "Chat WhatsApp Otomatis",
    contact: "081-157-157-157",
    notes: "PENTING: Hanya menerima pesan teks/chat, TIDAK DAPAT menerima panggilan suara/telepon."
  },
  {
    entity: "Portal IASC (Anti-Scam Center OJK)",
    channel: "Website Laporan Rekening",
    contact: "https://iasc.ojk.go.id",
    notes: "Portal resmi koordinasi OJK dan perbankan untuk pemblokiran cepat rekening penipu."
  },
  {
    entity: "Kepolisian RI",
    channel: "Call Center Darurat",
    contact: "110 / patrolisiber.id",
    notes: "Buat Laporan Polisi (LP) di Polsek/Polres terdekat untuk syarat mediasi perbankan."
  }
];

Deno.serve(async (req: Request) => {
  if (req.method === "OPTIONS") {
    return new Response("ok", { headers: corsHeaders });
  }

  if (req.method !== "POST") {
    return new Response(JSON.stringify({ success: false, error: "Method not allowed. Use POST." }), {
      status: 405,
      headers: { ...corsHeaders, "Content-Type": "application/json" }
    });
  }

  try {
    const payload: AssistantRequest = await req.json().catch(() => ({}));
    const message = (payload.message ?? "").toLowerCase().trim();
    const currentNode = payload.node_id || "root";
    const specifiedBank = payload.bank?.toLowerCase() || "";

    // NLU Intent Classification
    let detectedIntent = "general_consultation";
    let urgency = "medium";
    let aiTakeover = false;
    let calmMessage = "Saya di sini untuk membantu Anda menavigasi situasi ini langkah demi langkah dengan tenang.";
    const immediateActions: ActionStep[] = [];
    const contacts: ContactItem[] = [];

    // Bank detection in message
    let bankKey = "";
    if (message.includes("bca") || specifiedBank === "bca") bankKey = "bca";
    else if (message.includes("mandiri") || specifiedBank === "mandiri") bankKey = "mandiri";
    else if (message.includes("bri") || specifiedBank === "bri") bankKey = "bri";
    else if (message.includes("bni") || specifiedBank === "bni") bankKey = "bni";
    else if (message.includes("bsi") || specifiedBank === "bsi") bankKey = "bsi";
    else if (message.includes("dana") || specifiedBank === "dana") bankKey = "dana";

    const hasOtp = message.includes("otp") || message.includes("pin") || message.includes("kode verifikasi");
    const hasTransfer = message.includes("transfer") || message.includes("kirim uang") || message.includes("saldo hilang") || message.includes("terkuras") || message.includes("kepotong");
    const hasApk = message.includes("apk") || message.includes("undangan") || message.includes("paket") || message.includes("surat tilang") || message.includes("install") || message.includes("instal");
    const hasOjk = message.includes("ojk") || message.includes("satgas") || message.includes("iasc") || message.includes("tidak bisa dihubungi");

    if (hasOtp && (hasTransfer || bankKey)) {
      detectedIntent = "intent_otp_bank_compromise";
      urgency = "critical";
      aiTakeover = true;
      calmMessage = "Tarik napas dalam-dalam. Yang terpenting saat ini adalah menghentikan akses pelaku sekarang juga. Jangan lakukan transfer apa pun lagi.";
      immediateActions.push({
        step: 1,
        title: "Hubungi Bank Sekarang untuk Blokir Akun",
        detail: bankKey ? `Segera hubungi ${BANK_DIRECTORIES[bankKey].entity} di ${BANK_DIRECTORIES[bankKey].contact}. Minta pemblokiran darurat rekening dan akses mobile banking.` : "Segera hubungi Call Center resmi bank Anda sekarang dan minta blokir rekening sementara."
      });
      immediateActions.push({
        step: 2,
        title: "Jangan Berikan Kode Tambahan",
        detail: "Pelaku mungkin akan menelepon mengaku sebagai pihak keamanan atau bank. Tolak panggilan tersebut dan jangan berikan kode apa pun."
      });
      immediateActions.push({
        step: 3,
        title: "Simpan Semua Bukti Percakapan",
        detail: "Ambil tangkapan layar (screenshot) nomor pengirim, mutasi rekening, dan bukti transfer. Jangan hapus chat."
      });
      if (bankKey && BANK_DIRECTORIES[bankKey]) contacts.push(BANK_DIRECTORIES[bankKey]);
      contacts.push(OFFICIAL_REGULATORS[2]); // Portal IASC
      contacts.push(OFFICIAL_REGULATORS[0]); // Telepon 157
    } else if (hasApk) {
      detectedIntent = "intent_apk_malware_incident";
      urgency = "critical";
      aiTakeover = true;
      calmMessage = "Tenang, jangan panik. HP Anda mungkin dipasangi aplikasi pencuri SMS oleh penipu. Lakukan isolasi perangkat berikut segera:";
      immediateActions.push({
        step: 1,
        title: "Nyalakan Mode Pesawat (Airplane Mode) SEGERA",
        detail: "Putuskan semua koneksi internet (WiFi & Data Seluler) agar aplikasi jahat tidak dapat mengirimkan SMS/OTP Anda ke server penipu."
      });
      immediateActions.push({
        step: 2,
        title: "Blokir Akses Mobile Banking dari HP Lain atau Call Center",
        detail: "Gunakan HP keluarga atau telepon umum untuk menghubungi call center bank Anda guna mengunci sementara akun m-banking."
      });
      immediateActions.push({
        step: 3,
        title: "Copot (Uninstall) Aplikasi Mencurigakan",
        detail: "Masuk ke Pengaturan HP > Aplikasi > Cari aplikasi yang baru diinstal (seringkali menyamar tanpa ikon atau bernama 'Surat Undangan' / 'Paket J&T') lalu Uninstall."
      });
      if (bankKey && BANK_DIRECTORIES[bankKey]) contacts.push(BANK_DIRECTORIES[bankKey]);
    } else if (hasOjk) {
      detectedIntent = "intent_ojk_regulator_contact";
      urgency = "high";
      calmMessage = "Berikut adalah panduan resmi menghubungi Satgas OJK dan Portal IASC (Indonesia Anti-Scam Center):";
      immediateActions.push({
        step: 1,
        title: "Nomor WhatsApp OJK (081-157-157-157) HANYA untuk Chat Teks",
        detail: "Banyak masyarakat gagal menghubungi karena mencoba menelepon. Nomor WA OJK adalah bot otomatis yang hanya melayani chat teks."
      });
      immediateActions.push({
        step: 2,
        title: "Gunakan Panggilan Suara ke Hotline 157",
        detail: "Jika ingin berbicara langsung dengan petugas OJK, telepon ke nomor 157 pada hari dan jam kerja (Senin-Jumat, 08:00 - 17:00 WIB)."
      });
      immediateActions.push({
        step: 3,
        title: "Laporkan Nomor Rekening Penipu ke Portal IASC",
        detail: "Buka portal https://iasc.ojk.go.id untuk memasukkan laporan nomor rekening pelaku agar dibekukan lintas perbankan nasional."
      });
      contacts.push(...OFFICIAL_REGULATORS);
    } else if (hasTransfer) {
      detectedIntent = "intent_bank_transfer_loss";
      urgency = "critical";
      aiTakeover = true;
      calmMessage = "Jika transfer baru saja terjadi (di bawah 24 jam), peluang pembekuan rekening penipu jauh lebih tinggi. Segera bertindak:";
      immediateActions.push({
        step: 1,
        title: "Telepon Call Center Bank Pengirim",
        detail: bankKey ? `Telepon ${BANK_DIRECTORIES[bankKey].entity} di ${BANK_DIRECTORIES[bankKey].contact}. Laporkan telah terjadi transfer penipuan dan minta nomor laporan/tiket investigasi.` : "Telepon call center bank pengirim Anda dan minta diterbitkan nomor tiket laporan penipuan."
      });
      immediateActions.push({
        step: 2,
        title: "Minta Surat Keterangan / Laporan Rekening Penipu",
        detail: "Bank pengirim akan meneruskan permohonan blokir ke bank penerima (bank penipu) sesuai protokol Anti-Scam Center OJK."
      });
      immediateActions.push({
        step: 3,
        title: "Buat Laporan Polisi (Surat Tanda Penerimaan Laporan)",
        detail: "Datangi Polsek atau Polres terdekat dengan membawa bukti transfer dan rekening koran. Bank membutuhkan LP resmi untuk pengembalian dana."
      });
      if (bankKey && BANK_DIRECTORIES[bankKey]) contacts.push(BANK_DIRECTORIES[bankKey]);
      contacts.push(OFFICIAL_REGULATORS[2]); // Portal IASC
    } else {
      detectedIntent = "intent_general_triage";
      urgency = "low";
      calmMessage = "Halo! Saya Asisten Tanggap Darurat Scam Gak?. Apa yang sedang Anda alami atau ingin Anda tanyakan?";
      immediateActions.push({
        step: 1,
        title: "Identifikasi Masalah Anda",
        detail: "Pilih salah satu kondisi darurat di bawah atau ceritakan secara singkat apa yang terjadi pada Anda atau keluarga Anda."
      });
      contacts.push(OFFICIAL_REGULATORS[0]);
    }

    const quickOptions = [
      { id: "opt_transfer", label: "Sudah terlanjur transfer uang", target_node: "trf_bca" },
      { id: "opt_otp", label: "Kode OTP / PIN saya bocor", target_node: "otp_emergency" },
      { id: "opt_apk", label: "Terlanjur install file APK", target_node: "apk_emergency" },
      { id: "opt_ojk", label: "Cara lapor rekening ke OJK / IASC", target_node: "ojk_info" }
    ];

    const responseData = {
      success: true,
      data: {
        node_id: currentNode,
        intent: detectedIntent,
        urgency,
        ai_takeover: aiTakeover,
        calm_message: calmMessage,
        immediate_actions: immediateActions,
        official_contacts: contacts,
        quick_options: quickOptions,
        server_timestamp: new Date().toISOString()
      },
      verified_by: "Scam Gak? Serverless Edge Assistant on Supabase"
    };

    return new Response(JSON.stringify(responseData), {
      headers: { ...corsHeaders, "Content-Type": "application/json" }
    });
  } catch (err: unknown) {
    const errorMsg = err instanceof Error ? err.message : String(err);
    return new Response(JSON.stringify({ success: false, error: errorMsg }), {
      status: 500,
      headers: { ...corsHeaders, "Content-Type": "application/json" }
    });
  }
});
