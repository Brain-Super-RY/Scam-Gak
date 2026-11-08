---
name: indonesian-scam-nlu-triage
description: Use when building, training, or auditing Indonesian cyber-fraud NLU, emergency triage chatbots, scam intent classification, or victim follow-up dialogue flows.
---

# Indonesian Scam NLU & Emergency Crisis Triage

## Overview

Design **deep modules** for Indonesian cyber-fraud Natural Language Understanding (NLU) and emergency crisis triage. Behind a small, predictable **interface** (`assistant_process_user_message(string $rawText, string $currentNode = 'root'): array`), hide the complex **implementation** of distinguishing **1st-person victim crisis / follow-up obstacles** from **3rd-person pasted scam broadcasts**, extracting entities, preserving stateful multi-turn context (`current_node`), and routing to verified Indonesian regulatory and banking emergency channels.

**Core principle:** Victim follow-up questions and procedural obstacles must **NEVER** fall through to the generic broadcast scam scorer and be labeled `"Belum ditemukan tanda scam (Skor Risiko: 0/100)"`. Doing so invalidates a panicked victim's crisis and breaks multi-turn dialogue state.

---

## 1. Architectural Seam: 1st-Person Victim Crisis vs. 3rd-Person Pasted Broadcast

A hybrid scam assistant handles two fundamentally different input modes across the same **seam**:

| Dimension | Mode A: 1st-Person Victim Crisis & Follow-Up | Mode B: 3rd-Person Pasted Scam Broadcast |
|---|---|---|
| **Speaker Role** | Victim narrating an event, obstacle, or follow-up question (`"nomor nya tidak bisa dihubungi"`, `"diblokir penipu"`, `"uang bisa balik ga"`). | Scammer addressing a target (`"Selamat Anda mendapatkan hadiah..."`, `"Akun Anda diblokir, klik link..."`). |
| **Red-Flag Score** | Often **0/100** on lexical broadcast rules because the victim uses everyday conversational Indonesian without scammer keywords. | Typically **> 0/100** or contains suspicious URLs, bank accounts, or phone numbers (`$hasEntities === true`). |
| **State Transition** | Preserves `$currentNode` (`trf_bca`, `apk_emergency`, `otp_emergency`, etc.) when answering follow-up obstacles, or transitions to the specific emergency triage node. | Transitions to `modus_menu` (or specific modus node) and renders an in-chat risk score breakdown. |
| **Required Output** | Empathetic validation, concrete step-by-step remediation, and official emergency contact cards (`action_card`). | Risk verdict (`Tinggi` / `Sedang` / `Belum ditemukan tanda scam`), detected red flags, extracted entities, and reporting links. |

### Why Victim Follow-Ups Must Never Hit the 0/100 Scorer

When a user on node `trf_bca` asks `"nomor nya tidak bisa dihubungi"` or `"terus gimana"`, running `Scoring::analyze()` produces `score = 0`. If the NLU pipeline lacks a dedicated **Victim Crisis & Follow-Up Triage Layer** *before* the broadcast scorer:
1. The bot replies `"Belum ditemukan tanda scam pada teks ini (Skor Risiko: 0/100)"`, confusing the victim into thinking their crisis isn't real.
2. Or worse, if `node_id` or `id` is reset or mismatched, the client UI loses its active emergency context (`trf_bca`).

**Positive Recipe (Evaluation Order):**
1. Sanitize and normalize text (`mb_substr` to 2,000 chars, lowercase, strip zero-width chars).
2. Extract entities (`EntityExtractor::extract()`).
3. Evaluate **Conversational Greetings / Pure Confusion** (only if no crisis or scam intent is present).
4. Evaluate **Primary Emergency Triage Intents** (Financial Transfer + Bank Detection, Malware `.APK`, OTP/PIN Compromise).
5. Evaluate **Built-In Automatic AI Takeover (`App\Helpers\AssistantTakeoverEngine` in `app/helpers/AssistantTakeoverEngine.php`)** for compound multi-intent victim narratives (e.g., OTP compromised + BCA Rp 5M drained + OJK WhatsApp unreachable, or parent installed APK + WhatsApp hijacked) and context-shift obstacles inside active emergency nodes, synthesizing a unified multi-facet emergency response (`ai_takeover = true`).
6. Evaluate **1st-Person Victim Crisis & Procedural Follow-Up Intents** (24+ categories below via deterministic regex + `App\Helpers\AssistantCorpusClassifier` over the 3,164-scenario corpus in `config/assistant_corpus.php`) while **preserving `$currentNode`** (or routing to the appropriate emergency node if currently at `root`).
7. Evaluate **Educational Modus Intents** (Freelance/Task Scam, Lottery/Prize Scam, etc.).
8. Execute **In-Chat Broadcast Scoring (`Scoring::analyze()`)** only for remaining pasted texts.
9. Fallback to `"Belum ditemukan tanda scam"` **only** when none of steps 3–8 match.
10. Optionally enrich empathetic framing on the client via **Browser Built-in Gemini Nano AI** (`window.ScamGakBrowserAI` using `window.LanguageModel` / `window.ai.languageModel` in `public/assets/js/assistant.js`), which runs 100% on-device under Strict CSP and falls back gracefully to server-provided bubbles.

---

## 2. Taxonomy of 24+ Indonesian Scam & Victim Consultation Intents (3,164-Scenario Corpus)

All regex patterns must obey **ReDoS-Safe Design Rules**:
- **Never** nest unbounded quantifiers (`(a+)+`, `(.*)*`).
- **Always** use bounded whitespace/character bridges (`\s{1,4}`, `.{0,30}?`) instead of unbounded `.*` when connecting two keyword groups.
- **Always** use non-capturing groups `(?:...)` and `/iu` flags (case-insensitive, UTF-8).
- **Normalize colloquial Indonesian variations** explicitly:
  - Negation: `(?:tidak|tak|tdk|ga|gak|nggak|enggak|kagak|blm|belum)`
  - Contact/Call: `(?:hubungi|dihubungi|telpon|telepon|tlp|nelpon|wa|whatsapp|chat|kontak|nyambung)`
  - Return/Recover: `(?:balik|kembali|utuh|refund|direfund|pulih|diambil)`
  - Withdraw: `(?:wd|withdraw|tarik\s+saldo|pencairan|cair|dicairkan)`

### Comprehensive Intent Reference Table

| # | Intent ID | User Utterance Examples (Colloquial ID) | Target / State Rule | Core Remediation Summary |
|---|---|---|---|---|
| 1 | `victim_transfer` | `"saya terlanjur transfer ke bca penipu"`, `"udah tf 5 juta ke mandiri"` | `trf_bca` / `trf_mandiri` / `trf_bri` / `trf_bni` / `trf_bsi` / `trf_emergency` | Immediate bank hotline call to freeze recipient account, save mutation proof, file IASC OJK & STPL Polri. |
| 2 | `victim_apk` | `"terlanjur klik undangan.apk"`, `"habis pasang aplikasi kurir paket"` | `apk_emergency` | 1. Airplane Mode immediately, 2. Uninstall suspicious APK & revoke Accessibility/SMS permissions, 3. Call bank from another phone. |
| 3 | `victim_otp` | `"kasih kode otp ke penipu"`, `"sebutkan pin m-banking"` | `otp_emergency` | Change PIN/password immediately, log out all active sessions, call bank/e-wallet CS to freeze account. |
| 4 | `obstacle_uncontactable` | `"nomor nya tidak bisa dihubungi"`, `"diblokir penipu"`, `"no wa penipu gak aktif"` | Preserve `$currentNode` (or `trf_emergency`) | Do not try contacting the scammer; if it's the bank CS that is hard to reach, use official WhatsApp/email/branch or call OJK 157. |
| 5 | `obstacle_cs_busy` | `"call center sibuk"`, `"halo bca antri lama"`, `"ga punya pulsa buat nelpon cs"` | Preserve `$currentNode` | Block card/account directly via official m-banking app menu, use official bank WhatsApp/Halo BCA app (free over Wi-Fi/data), or visit nearest branch. |
| 6 | `question_money_back` | `"uang bisa balik ga"`, `"apakah dana saya bisa kembali"`, `"peluang uang kembali"` | Preserve `$currentNode` | Realistic expectation: funds can only be salvaged if frozen before the scammer withdraws/moves them (`rekening penampung`). Speed of bank + IASC OJK report is critical. |
| 7 | `question_police_stpl` | `"cara buat STPL"`, `"lapor polisi syaratnya apa"`, `"surat tanda penerimaan laporan"` | Preserve `$currentNode` | Print bank mutation, chat screenshots, scammer account/phone details, bring KTP to nearest Polres/Polda SPKT to request STPL for bank freeze follow-up. |
| 8 | `question_next_step` | `"terus gimana"`, `"langkah selanjutnya apa"`, `"habis ini ngapain"` | Preserve `$currentNode` | Summarize the 3 critical post-incident actions for the active node (Bank freeze -> IASC OJK 157 / CekRekening -> Police STPL). |
| 9 | `crisis_ktp_selfie` | `"foto KTP tersebar"`, `"terlanjur kirim selfie KTP"`, `"data nik ktp diambil"` | Preserve `$currentNode` (or `otp_emergency`) | Check SLIK OJK (`idebku.ojk.go.id`) periodically for unauthorized loans, never share OTP, report misuse to OJK 157 & Dukcapil. |
| 10 | `crisis_wa_hijacked` | `"WA dibajak"`, `"whatsapp saya diambil alih"`, `"akun wa keluar sendiri"` | `otp_emergency` | Log back in with SMS verification, enable Two-Step Verification (PIN 6 digit), alert contacts not to lend money, email `support@whatsapp.com`. |
| 11 | `crisis_pinjol_terror` | `"diteror DC pinjol"`, `"pinjol ilegal sebar data"`, `"ditagih pinjol padahal gak pinjam"` | Preserve `$currentNode` | Do not pay illegal pinjol transfers ("dana salah transfer"), save terror evidence, block numbers, report to Satgas PASTI OJK (`157` / `iasc.ojk.go.id`) & Patroli Siber. |
| 12 | `crisis_withdraw_tax` | `"gak bisa withdraw disuruh bayar pajak"`, `"komisi tertahan harus top up deposit"` | `modus_like` | Stop all transfers immediately! "Unlock taxes", "admin fees", or "credit score top-ups" are 100% advance-fee traps (`sunk cost trap`). |
| 13 | `crisis_ewallet` | `"saldo dana hilang"`, `"terlanjur transfer ke ovo/gopay/shopeepay penipu"` | Preserve `$currentNode` (or `trf_emergency`) | Report via official in-app Help Center of DANA/OVO/GoPay/ShopeePay, attach transaction ID & police report, and submit to IASC OJK. |
| 14 | `crisis_qris_fake` | `"salah scan qris palsu"`, `"bayar qris ternyata penipu"`, `"disuruh scan qris malah ketarik"` | Preserve `$currentNode` (or `trf_emergency`) | Note that scanning QRIS is **sending** money, never receiving. Contact issuer bank/e-wallet immediately with RRN (Reference Number) to report merchant fraud. |
| 15 | `crisis_card_cvv` | `"terlanjur isi nomor kartu kredit dan cvv"`, `"kartu debit fisik tertelan / disadap"` | `otp_emergency` | Block credit/debit card immediately via m-banking app, request card replacement, and dispute unauthorized transactions (`sanggahan transaksi`). |
| 16 | `crisis_remote_access` | `"disuruh install anydesk"`, `"teamviewer dipakai penipu"`, `"hp gerak sendiri"` | `apk_emergency` | Turn on Airplane Mode immediately, force-stop and uninstall AnyDesk/TeamViewer/rustdesk, reboot device, and change banking credentials from another device. |
| 17 | `crisis_love_scam` | `"diancam sebar video call"`, `"sextortion"`, `"kenalan di dating app minta uang"` | Preserve `$currentNode` | Never pay the blackmailer (paying leads to endless demands). Lock/deactivate social media accounts, save evidence, report to `aduankonten.id` & Polri. |
| 18 | `crisis_customs_courier` | `"paket ditahan bea cukai suruh bayar"`, `"kurir minta tebusan paket luar negeri"` | Preserve `$currentNode` | Official Bea Cukai duties use a billing code (`Kode Billing DJBC`), never a personal bank account. Verify at `beacukai.go.id` or Bravo Bea Cukai `1500225`. |
| 19 | `crisis_factory_reset` | `"apakah hp harus di reset pabrik"`, `"sudah hapus apk tapi masih takut disadap"` | `apk_emergency` | If SMS permissions or Accessibility Services were granted to a hidden dropper APK, back up photos only and perform a Factory Reset (`Reset Pabrik`). |
| 20 | `crisis_scammer_threat` | `"diancam mau dilaporkan polisi kalau gak bayar"`, `"penipu ngaku polisi/jaksa"` | Preserve `$currentNode` | Law enforcement never conducts case settlements or demands bail/fines via personal WhatsApp video calls or personal bank transfers. Ignore and block. |
| 21 | `modus_job_task` | `"ditawari kerja freelance like youtube"`, `"tugas komisi tiktok telegram"` | `modus_like` | Explain the Prepaid Task Scam mechanics: small initial payouts are bait for larger deposit traps. |
| 22 | `modus_lottery` | `"pesan menang undian gebyar bank"`, `"disuruh bayar pajak pemenang hadiah"` | `modus_undian` | Explain Prize/Tax Scam mechanics: legitimate lottery taxes are deducted from prizes, never paid upfront to personal accounts. |
| 23 | `intent_ojk_regulator_contact` | `"nomer wa satgas ojk tidak dapat dihubungi"`, `"wa ojk 081157157157 ga bisa ditelpon"`, `"link iasc ojk error"` | Preserve `$currentNode` | Explain that Official OJK WhatsApp (`081-157-157-157`) only accepts text chat (not voice/WA calls), voice calls go to `157` during business hours, and 24/7 emergency reporting is via `https://iasc.ojk.go.id`. |
| 24 | `intent_ewallet_dispute` | `"saldo dana saya tiba tiba hilang"`, `"gopay berkurang sendiri klaim jaminan saldo kembali"` | Preserve `$currentNode` (or `trf_emergency`) | Direct to official e-wallet hotlines (DANA DIANA / `1500445`, GoPay `1500729`, OVO `1500696`, ShopeePay `1500702`), warn against fake social media CS accounts, and file at IASC OJK. |
| 25 | `intent_family_victim` | `"ibu saya baru saja ketipu transfer"`, `"orang tua saya klik undangan apk"` | Preserve `$currentNode` (or `trf_emergency` / `apk_emergency`) | Guide family helper to call the bank on speakerphone alongside the account holder, isolate the parent's phone if an APK was installed, and submit an IASC OJK report. |
| 26 | `intent_check_account_number` | `"gimana cara cek nomor rekening penipu"`, `"website resmi cek nomor hp penipu"` | Preserve `$currentNode` | Direct to Komdigi's `https://cekrekening.id` and OJK's `https://iasc.ojk.go.id`, reminding users that a clean record does not guarantee safety if the account is a newly opened mule account (`rekening penampung baru`). |

---

## 3. Official Indonesian Emergency & Reporting Channels Directory

Always use verified, official contact points in `action_card` payloads and bot guidance. Never invent phone numbers or URLs.

### A. Banking Emergency Hotlines (24/7 Account & Card Blocking)
- **BCA (`trf_bca`)**: Halo BCA **`1500888`** (`tel:1500888`), aplikasi **Halo BCA** (bebas pulsa via internet), WhatsApp resmi **`0811-1500-998`**, email `halobca@bca.co.id`.
- **Bank Mandiri (`trf_mandiri`)**: Mandiri Call **`14000`** (`tel:14000`), menu blokir di aplikasi **Livin' by Mandiri**, email `mandiricare@bankmandiri.co.id`.
- **BRI (`trf_bri`)**: Contact BRI **`1500017`** (`tel:1500017`), Sabrina WhatsApp **`0812-1214-017`**, menu blokir di aplikasi **BRImo**.
- **BNI (`trf_bni`)**: BNI Call **`1500046`** (`tel:1500046`), menu blokir di **BNI Mobile Banking / wondr by BNI**, email `bnicall@bni.co.id`.
- **BSI (`trf_bsi`)**: BSI Call **`14040`** (`tel:14040`), menu blokir di **BSI Mobile / BYOND by BSI**.

### B. National Regulators, Law Enforcement & Verification Portals
- **Indonesia Anti-Scam Centre (IASC) / Satgas PASTI OJK**:
  - Portal Pelaporan Darurat Transaksi Keuangan: **`https://iasc.ojk.go.id`**
  - Kontak OJK: **`157`** (`tel:157`)
  - WhatsApp Resmi OJK: **`081-157-157-157`** (`tel:081157157157`)
  - Email: `konsumen@ojk.go.id` / `waspadainvestasi@ojk.go.id`
- **Kementerian Komunikasi dan Digital (Komdigi)**:
  - Cek & Lapor Rekening Penipu: **`https://cekrekening.id`**
  - Aduan Konten & Nomor WhatsApp/Sosmed Penipu: **`https://aduankonten.id`**
- **Kepolisian Negara Republik Indonesia (Polri)**:
  - Hotline Darurat Kepolisian: **`110`** (`tel:110`)
  - Patroli Siber Dittipidsiber Bareskrim Polri: **`https://patrolisiber.id`**
  - Dokumen Fisik: **STPL (Surat Tanda Penerimaan Laporan)** melalui SPKT Polres/Polda terdekat.
- **Pemerintah RI & Pengecekan Kredit**:
  - Portal Pengaduan Nasional: **`https://www.lapor.go.id`**
  - Pengecekan Pinjaman / SLIK OJK (KTP Tersebar): **`https://idebku.ojk.go.id`**

---

## 4. Reference Implementation Pattern

Ensure every returned payload from `assistant_process_user_message()` includes both `'id'` and `'node_id'` set to `$targetNodeId` so that both server-side sessions and client-side AJAX (`app.js`) keep `current_node` synchronized across multi-turn follow-up questions:

```php
// Example: Handling 1st-person victim follow-up obstacles BEFORE broadcast scoring
$isUncontactable = (bool) preg_match(
    '/(?:(?:nomor|no|penipu|orang|cs|bank)(?:nya)?\s+(?:tidak|tak|tdk|ga|gak|nggak|enggak|blm|belum)\s+(?:bisa|bs|dapat)\s+(?:dihubungi|hubungi|ditelpon|ditelepon|di\s*wa|nyambung|aktif)|diblokir(?:\s+sama)?(?:\s+penipu)?|(?:tidak|ga|gak|nggak)\s+(?:bisa|bs)\s+(?:dihubungi|ditelpon|ditelepon|nyambung))/iu',
    $lower
);

if ($isUncontactable) {
    $stayNodeId = ($currentNode !== '' && $currentNode !== 'root') ? $currentNode : 'trf_emergency';
    $targetNode = assistant_resolve_node($stayNodeId);

    return [
        'id'           => $stayNodeId,
        'node_id'      => $stayNodeId,
        'title'        => $targetNode['title'] ?? 'Langkah Lanjutan Saat Nomor Tidak Bisa Dihubungi',
        'badge'        => $targetNode['badge'] ?? 'Panduan Lanjutan',
        'badge_tone'   => $targetNode['badge_tone'] ?? 'warning',
        'user_text'    => $cleaned,
        'bot_messages' => [
            'Jika **nomor penipu sudah tidak bisa dihubungi atau memblokir Anda**, jangan buang waktu mencoba menghubunginya lagi. Fokuskan waktu Anda untuk memblokir aliran dana melalui jalur resmi:',
            'Jika yang sulit dihubungi adalah **Call Center Bank**, gunakan aplikasi m-banking untuk blokir mandiri, hubungi layanan bebas pulsa via aplikasi resmi (seperti aplikasi Halo BCA), atau lapor langsung ke portal **IASC OJK (`https://iasc.ojk.go.id`)**.',
        ],
        'action_card'  => $targetNode['action_card'] ?? null,
        'steps'        => [
            '1. Jangan mencoba mengontak penipu lagi atau percaya pihak ketiga di media sosial yang mengaku "jasa balik dana / hacker" (itu penipuan lapis kedua).',
            '2. Segera laporkan kronologi dan nomor rekening tujuan ke Indonesia Anti-Scam Centre (IASC OJK) di https://iasc.ojk.go.id atau telepon 157.',
            '3. Kumpulkan bukti transfer dan tangkapan layar chat, lalu buat STPL di kantor polisi (Polres/Polda) terdekat untuk pengajuan pemblokiran rekening penampung.',
        ],
        'entities'     => $hasEntities ? $entities : null,
        'options'      => $targetNode['options'] ?? [],
    ];
}
```

## Red Flags & Common Mistakes

| Mistake / Rationalization | Reality & Fix |
|---|---|
| *"If no scam keywords match, returning 0/100 is technically accurate."* | **Wrong.** A victim asking `"uang bisa balik ga"` or `"nomor nya tidak bisa dihubungi"` is not pasting a message for scam scoring; they are asking for crisis help. Intercept victim follow-ups before `Scoring::analyze()`. |
| *"Returning `'node_id'` without `'id'` in `assistant_process_user_message()` is fine."* | **Wrong.** `public/assets/js/app.js` reads `node.id || node.node_id` to update `hiddenNodeInput.value` and `history.pushState`. Always include both `'id' => $targetNodeId` and `'node_id' => $targetNodeId`. |
| *"Using `.*` in regexes is convenient for matching Indonesian sentence variations."* | **Wrong.** Unbounded `.*` risks catastrophic backtracking (ReDoS) on 2,000-character inputs and causes false-positive cross-sentence matches. Use bounded quantifiers (`\s{1,4}`, `.{0,30}?`). |
