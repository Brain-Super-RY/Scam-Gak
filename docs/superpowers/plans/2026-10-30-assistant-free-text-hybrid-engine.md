# Assistant Free-Text Hybrid Engine Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement a full hybrid free-text input and intent-processing engine for the Scam Gak? emergency assistant (`/asisten`), enabling victims to freely describe their experiences or paste scam messages while retaining guided quick-reply chips, 100% native architecture, strict CSP, and full No-JS progressive enhancement.

**Architecture:** A dual-mode processing pipeline in `app/helpers/assistant.php` that pairs emergency intent extraction (categorizing victim narratives regarding bank transfers, APK malware, OTP leaks, and fake authorities) with the platform's core scam detection engines (`EntityExtractor`, `Scoring`, and `LinkScanner`). The controller accepts both free text and option chips, persisting rich multi-turn conversation payloads in `$_SESSION['assistant_history']` for seamless No-JS PRG (`303 See Other`) and async JSON rendering.

**Tech Stack:** Native PHP 8.5.12, Vanilla JavaScript (ES5/ES6 compatible), Vanilla CSS3 compiled into `< 25KB` `app.min.css`, MariaDB/MySQL. Zero external dependencies or CDNs.

**Spec:** `docs/superpowers/specs/2026-10-30-assistant-free-text-hybrid-engine-design.md`

## Global Constraints

- 100% Native: Zero Composer packages, zero backend/frontend frameworks (no Tailwind, Bootstrap, React), zero external CDNs.
- Strict Content-Security-Policy: Zero inline CSS (`style="..."`), zero inline JS (`onclick="..."`), zero `<script>` in view templates.
- Lowest Risk Rule Invariant: MUST strictly say "Belum ditemukan tanda scam" (NEVER use "Aman" or promise money return).
- CSS Performance Budget: `public/assets/css/app.min.css` must remain strictly between 15,000 and 25,000 bytes.
- Accessibility Floor (WCAG AA/AAA): Minimum contrast ratio 4.5:1 for text, touch targets $\ge 48$px, visible `:focus-visible` outlines, full screen reader support (`role="log"`, `aria-live="polite"`).
- Progressive Enhancement: 100% functionality and layout intact when JavaScript is disabled (native HTML form POST with PRG 303 redirect).

## Review Focus

1. **Empty / Whitespace-Only Text Input:** Submitting an empty or whitespace string in the input field must not crash, must not record a blank bubble in history, and must gracefully preserve the current state.
2. **Adversarial / Malicious Free Text (XSS & ReDoS):** Pasting strings with `<script>alert(1)</script>`, malicious HTML tags, or repeated regex patterns must be sanitized cleanly via `clean_text()` and HTML-escaped (`e()`) without execution or CPU hang.
3. **Multi-Turn Context Bleed in Session History:** Multiple consecutive free-text entries must not corrupt `$_SESSION['assistant_history']` or create memory leaks, and the reset action (`action=reset`) must completely clear both static and dynamic history items.
4. **Network Timeout / Fetch Failure Graceful Fallback:** If client-side `fetch()` fails (offline, bad connection), `public/assets/js/assistant.js` must fall back to standard HTML form submit so user input is never lost.
5. **Conversational Sapaan / Off-Topic Phrases:** Inputting casual Indonesian greetings like "Halo", "Pagi", or "Saya bingung" must not trigger a false positive scam score (0 / 100), but must yield an empathetic and instructional guide message.

---

### Task 1: Core Hybrid Intent & Message Processing Engine

**Files:**
- Modify: `app/helpers/assistant.php`
- Create: `tests/unit/test_assistant_processor.php`

**Step-by-step instructions:**
- [ ] **Step 1.1:** Write unit test suite `tests/unit/test_assistant_processor.php` asserting behavior for `assistant_process_user_message()`:
  - Bank transfer intent: "Saya sudah transfer ke rekening penipu BCA" -> routes to `trf_bca`, includes empathy message and official Halo BCA hotline.
  - Other banks: Mandiri, BRI, BNI, BSI, and general bank transfer.
  - APK malware intent: "Saya baru saja klik file undangan nikah apk" -> routes to `apk_emergency`, includes 3 emergency steps (Airplane mode, uninstall, call bank).
  - OTP leak intent: "Saya terlanjur kasih kode otp dana" -> routes to `otp_emergency`, includes session termination and account freezing steps.
  - Freelance / Job commission intent: "Saya ketipu kerja freelance like video youtube" -> routes to `modus_like`.
  - Fake lottery intent: "Dapat SMS menang undian 50 juta" -> routes to `modus_undian`.
  - Pasted scam message / entities: pasting a text with bank account number and suspicious bit.ly link -> extracts entities via `EntityExtractor`, provides warning and CekRekening.id link.
  - Casual greetings / ambiguous queries: "Halo", "Saya bingung mau ngapain" -> returns friendly guidance, retains current node, provides quick-action chips.
  - Empty or whitespace input -> returns null or safe default.
- [ ] **Step 1.2:** Run `php tests/unit/test_assistant_processor.php` and verify it fails (Red phase).
- [ ] **Step 1.3:** Implement `assistant_process_user_message(string $rawText, string $currentNode)` in `app/helpers/assistant.php`:
  - Sanitize input with `clean_text($rawText, 1000)`.
  - Normalize text to lowercase for intent keyword matching.
  - Extract entities via `App\Helpers\EntityExtractor::extract($cleaned)`.
  - Evaluate emergency intents: `is_victim_transfer` (bank keywords), `is_victim_apk` (apk/file keywords), `is_victim_otp` (otp/pin keywords), `is_victim_job`, `is_victim_lottery`.
  - If victim emergency detected: prioritize rapid countermeasures, attach appropriate `action_card` and `steps`, and if bank accounts/links were found in the message, attach them as reporting data.
  - If no victim emergency but entities or scam patterns detected: analyze with `App\Helpers\Scoring` and return an in-chat diagnostic report.
  - If casual/ambiguous greeting: return a warm, guiding response with core options.
  - Formulate output contract:
    ```php
    [
        'node_id'      => string,
        'user_text'    => string,
        'bot_messages' => list<string>,
        'action_card'  => array|null,
        'steps'        => list<string>|null,
        'entities'     => array|null,
        'options'      => list<array>,
    ]
    ```
- [ ] **Step 1.4:** Run `php tests/unit/test_assistant_processor.php` and verify all tests pass (Green phase).
- [ ] **Step 1.5:** Run existing `php tests/unit/test_assistant_tree.php` to ensure zero regressions on the static tree.

---

### Task 2: Controller & Session State Integration

**Files:**
- Modify: `app/controllers/AssistantController.php`
- Modify: `tests/test_assistant_controller.php`

**Step-by-step instructions:**
- [ ] **Step 2.1:** Expand `tests/test_assistant_controller.php` to add assertions:
  - Submitting `POST /asisten` with `user_message="Saya transfer ke BCA"` and valid CSRF token redirects via HTTP 303 to `/asisten?node=trf_bca`.
  - Submitting `POST /asisten` with `user_message` and `format=json` (or `Accept: application/json`) returns HTTP 200 JSON with dynamic `bot_messages`, `action_card`, and `options`.
  - `$_SESSION['assistant_history']` retains both `user_text` and dynamic bot payload.
  - Reset action (`action=reset`) completely clears `$_SESSION['assistant_history']`.
  - Submitting empty `user_message` without `next_node` redirects safely back to `current_node` without creating dummy history entries.
- [ ] **Step 2.2:** Run `php tests/test_assistant_controller.php` and observe failure for the new free-text test cases.
- [ ] **Step 2.3:** Update `AssistantController::submit()` and `AssistantController::index()`:
  - In `submit()`: Check if `user_message` is posted. If present and non-empty, call `assistant_process_user_message($userMessage, $currentNode)`.
  - Append the resulting turn to `$_SESSION['assistant_history']`.
  - If JSON requested, return JSON response immediately. Otherwise redirect via PRG `303 See Other` to `/asisten?node=` with resolved node ID.
  - If `user_message` is not provided, maintain existing `next_node` transition logic with `assistant_validate_transition()`.
  - In `index()`: Pass rich history to view; if JSON requested via `GET`, return node data.
- [ ] **Step 2.4:** Run `php tests/test_assistant_controller.php` and verify all tests pass (100% PASS).

---

### Task 3: Semantic View & Accessible Client Dock

**Files:**
- Modify: `app/views/assistant.php`
- Modify: `public/assets/js/assistant.js`
- Modify: `tests/test_assistant_view.php`

**Step-by-step instructions:**
- [ ] **Step 3.1:** Update `tests/test_assistant_view.php` with assertions:
  - Main container contains `.chat-input-bar` and `<input id="user-message-input" name="user_message"`.
  - Submit button exists with `.chat-send-btn` and label "Kirim".
  - History rendering handles both static turns and dynamic free-text turns with `user_text`, `bot_messages`, `action_card`, and `entities`.
  - Zero inline styles, zero inline scripts, zero forbidden "Aman" guarantees.
- [ ] **Step 3.2:** Update `app/views/assistant.php`:
  - In `.chat-dock`: Add `.chat-input-bar` above or integrated with `.chat-options`:
    ```html
    <div class="chat-input-bar">
        <label for="user-message-input" class="visually-hidden">Ketik kronologi atau pesan</label>
        <input type="text" id="user-message-input" name="user_message" class="chat-input"
               placeholder="Ceritakan apa yang terjadi atau tempel pesan scam di sini..."
               maxlength="1000" autocomplete="off">
        <button type="submit" class="btn btn--primary chat-send-btn" id="chat-send-btn" aria-label="Kirim pesan">
            <?= icon('arrow-right', 18) ?> <span>Kirim</span>
        </button>
    </div>
    ```
  - In `#chat-thread`: Render history items, checking for dynamic `user_text` and `bot_messages`. If dynamic entities are present, render a compact `.entity-badge` card.
- [ ] **Step 3.3:** Update `public/assets/js/assistant.js`:
  - Intercept form submit when triggered by Enter key in `#user-message-input` or clicking `#chat-send-btn`.
  - Read input value, validate it's not empty.
  - Immediately render user bubble with the typed text and `.chat-meta` ("Anda").
  - Clear `#user-message-input` and show `.chat-typing-indicator`.
  - Post payload to `/asisten?format=json` with CSRF token and `user_message`.
  - On response: remove typing indicator, render bot bubbles, action cards, steps, and update quick-reply option chips.
  - Auto-scroll smoothly to bottom of `#chat-thread`.
  - Refocus `#user-message-input` for desktop keyboard efficiency.
  - Fallback: if fetch fails, invoke `fallbackSubmit()` to submit the standard form.
- [ ] **Step 3.4:** Run `php tests/test_assistant_view.php` and verify 100% PASS.

---

### Task 4: CSS System Styling & Performance Budget Optimization

**Files:**
- Modify: `public/assets/css/components.css`
- Modify: `database/build_css.php` (if needed for minification)
- Output: `public/assets/css/app.min.css`

**Step-by-step instructions:**
- [ ] **Step 4.1:** Add styling in `public/assets/css/components.css`:
  - `.chat-input-bar`: Flex container with gap, full width, rounded borders matching design tokens.
  - `.chat-input`: Text input with `min-height: var(--tap)` ($\ge 48$px), clean border, visible focus ring.
  - `.chat-send-btn`: Touch target $\ge 48$px, aligned with input.
  - Mobile responsiveness (`@media (max-width: 600px)`): stack or adjust button padding so layout never overflows horizontally.
- [ ] **Step 4.2:** Run `php build_css.php` to compile `public/assets/css/app.min.css`.
- [ ] **Step 4.3:** Verify the compiled CSS size is strictly between 15,000 and 25,000 bytes.
- [ ] **Step 4.4:** Run `php tests/test_milestone4_ui_a11y.php` to verify 42/42 PASS (touch targets, contrast, focus rings, zero inline styles).

---

### Task 5: Comprehensive Full-System Verification & Quality Gates

**Files:**
- Full test suite runners and compliance scripts

**Step-by-step instructions:**
- [ ] **Step 5.1:** Run runtime integrity check: `php tests/test_runtime_integrity.php` (must be 6/6 PASS).
- [ ] **Step 5.2:** Run unit tests: `php tests/unit/run_unit_tests.php` and `php tests/unit/test_assistant_processor.php`.
- [ ] **Step 5.3:** Run controller & view suites: `php tests/test_assistant_controller.php` and `php tests/test_assistant_view.php`.
- [ ] **Step 5.4:** Run IMK and No-JS progressive enhancement audits: `php tests/test_all_pages_imk.php` (143/143 PASS) and `php tests/test_nojs_fallback.php` (40/40 PASS).
- [ ] **Step 5.5:** Run adversarial and challenger suites: `php tests/test_challenger_m4_m5_adversarial.php` (75/75 PASS).
- [ ] **Step 5.6:** Run end-to-end integration tests: `php tests/e2e/runner.php` (136/136 PASS).
- [ ] **Step 5.7:** Run Impeccable design quality check: `.agents\skills\impeccable\scripts\impeccable.cmd detect http://localhost:8000/asisten` (must report 0 anti-patterns).
- [ ] **Step 5.8:** Verify strict invariants: zero inline CSS/JS across all templates, zero occurrences of the word "Aman" as a guarantee.
