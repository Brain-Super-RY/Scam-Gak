# Implementation Plan: Chatbot & Global UI/UX Rework

Transform the interactive emergency assistant (`/asisten`) into an authentic, modern messenger-style chatbot application, and elevate the UI/UX across all pages of **Scam Gak?** into a cohesive, high-craft, accessible digital platform for all Indonesian user demographics.

---

## Global Constraints & Project Invariants

1. **100% Native**: Zero Composer, zero CSS/JS frameworks (no Tailwind, Bootstrap, React), zero external CDNs.
2. **Strict Content-Security-Policy**: Zero inline CSS (`style="..."`), zero inline JS (`onclick="..."`), zero `<script>` in view templates.
3. **Lowest Risk Rule Invariant**: MUST strictly say **"Belum ditemukan tanda scam"** (NEVER use "Aman").
4. **CSS Performance Budget**: `public/assets/css/app.min.css` must remain strictly between 15,000 and 25,000 bytes.
5. **Accessibility Floor (WCAG AA/AAA)**: Minimum contrast ratio 4.5:1 for text, 3:1 for UI elements; touch targets $\ge 48$px; visible `:focus-visible` outlines; full screen reader support (`role="log"`, `aria-live="polite"`).
6. **Progressive Enhancement**: 100% functionality and layout intact when JavaScript is disabled.
7. **All Test Suites Passing**: 100% pass across IMK audit, No-JS audit, UI A11y, Unit tests, and Controller tests.

---

## Tasks Breakdown

### Task 1: Chatbot Interface Rework (`app/views/assistant.php` & `public/assets/js/assistant.js`)
- **Implementer**: `Chatbot UI/UX Specialist`
- **Scope**:
  - Restructure `/asisten` into a dedicated messenger app frame (`.chat-window`).
  - Add sticky chat header (`.chat-header`) with bot avatar, active status indicator ("Online • Siaga Membantu"), and quick header reset button.
  - Implement chat feed (`.chat-feed`) with distinct bubble geometry:
    - Bot bubbles: left-aligned, avatar, speech tail, micro-timestamp ("Asisten • Baru saja").
    - User bubbles: right-aligned, brand accent, speech tail, micro-timestamp ("Anda").
    - Rich interactive cards inside bot messages (emergency hotlines with `tel:`, official check links, step-by-step checklist).
  - Add bottom chat dock (`.chat-dock`) with interactive quick-reply suggestion chips (`.chat-chips`) with $\ge 48$px touch target, icons, and keyboard focus.
  - Update `public/assets/js/assistant.js` to manage typing indicator, async DOM bubble append, auto-scroll to bottom, focus management, and error recovery.
  - Maintain 100% No-JS `<form method="post" action="/asisten">` fallback.

### Task 2: Global UI/UX Modernization Across Public Views
- **Implementer**: `Design & Frontend Architect`
- **Scope**:
  - `app/views/layout.php`: Modern navbar with crisp branding, clear active nav indicator, clean dark/light theme toggle, unified accessible footer.
  - `app/views/home.php`: Elevated hero section with cleaner typography, modern input box with paste button & live counter, beautifully styled sample pills (Kurir APK, Freelance, Undian, OTP), clear benefit badges.
  - `app/views/result.php`: Polished result risk badge, structured entity cards (bank accounts with copy button, suspicious domain warnings, APK danger steps), clear primary action buttons.
  - `app/views/guide.php`: Smooth anchor pills navigation, visual modus cards with category tags (Klasik vs AI Modern), clean emergency directory.
  - `app/views/about.php`: Structured typography, readable measure (< 80 chars), clear research & privacy commitments.

### Task 3: CSS System Refactoring, Component Styling & Budget Optimization
- **Implementer**: `CSS Systems & Performance Engineer`
- **Scope**:
  - Define modern chat classes in `public/assets/css/components.css`: `.chat-window`, `.chat-header`, `.chat-feed`, `.chat-bubble`, `.chat-chips`, `.chat-chip`, `.chat-typing-indicator`.
  - Refine global components: buttons, pills, cards, badges, inputs, dialogs.
  - Ensure dark mode and light mode color tokens maintain WCAG AAA/AA contrast.
  - Update `database/build_css.php` if needed to optimize minification rules.
  - Compile CSS via `php build_css.php` and guarantee size is strictly within 15,000–25,000 bytes.

### Task 4: Comprehensive Audit, Verification & Test Suite Gatekeeping
- **Implementer**: `QA & Compliance Gatekeeper`
- **Scope**:
  - Run `tests/test_milestone4_ui_a11y.php` (verify 42/42 PASS).
  - Run `tests/test_all_pages_imk.php` (verify 143/143 PASS).
  - Run `tests/test_nojs_fallback.php` (verify 40/40 PASS).
  - Run `tests/test_assistant_controller.php` & `tests/test_assistant_view.php` (verify 100% PASS).
  - Run `tests/unit/run_unit_tests.php` & `tests/test_runtime_integrity.php`.
  - Verify zero console errors, zero CSP violations, and flawless mobile/desktop rendering.
