---
name: native-php-mvc-craft
description: Use when writing, refactoring, or auditing native PHP 8.5 MVC applications with strict Content-Security-Policy, zero external dependencies, progressive enhancement, and tight CSS/render budgets.
---

# Native PHP 8.5 MVC Craft

## Overview

Build and maintain **deep modules** in zero-dependency, 100% native PHP 8.5 MVC applications (`declare(strict_types=1);`) that enforce strict Content-Security-Policy (CSP), full No-JS progressive enhancement, domain safety invariants, and sub-25 KB compiled CSS budgets.

**Core principle:** Every architectural layer (`App\Helpers\*`, `App\Controllers\*`, `app/Views/*`, `public/assets/*`) exposes a minimal, predictable **interface** at a clean **seam**, hiding validation, security, and state synchronization inside its **implementation**.

---

## 1. Deep-Module Architecture & Procedural Facades

Organize domain logic into focused classes under `App\Helpers\*` and `App\Controllers\*`, paired with thin procedural facades (e.g., `app/Helpers/assistant.php`, `app/Helpers/sanitize.php`, `app/Helpers/csrf.php`) when views or controllers benefit from concise, stateless helper calls.

| Layer / Module | Seam & Interface | Deep Implementation Responsibilities |
|---|---|---|
| `App\Helpers\Scoring` | `analyze(string $text): array` | Multi-layer red-flag regex evaluation, Naive Bayes probability blending, modus clustering, and risk threshold classification. |
| `App\Helpers\EntityExtractor` | `extract(string $text): array` | Regex extraction, normalization, and deduplication of Indonesian bank accounts, phone numbers, and URLs. |
| `app/Helpers/assistant.php` | `assistant_resolve_node(string $nodeId): array`<br>`assistant_process_user_message(string $rawText, string $currentNode = 'root'): array` | 16-node decision tree validation, 55 navigation transitions, hybrid NLU intent routing, entity extraction, and consistent node schema normalization. |
| `App\Controllers\AssistantController` | `index(): void`<br>`submit(): void` | CSRF verification, rate limiting (`LoginThrottle`), multi-turn session history (`$_SESSION['assistant_history']`), and dual No-JS (PRG 303) / AJAX JSON content negotiation. |

### Schema Consistency Across Seams

When `AssistantController::submit()` returns a JSON payload (`{ success: true, node: $node, turn: $turn }`), `$node` must satisfy the exact same structural contract whether produced by `assistant_resolve_node()` (button click) or `assistant_process_user_message()` (free-text chat):

```php
// REQUIRED keys in every returned $node array:
return [
    'id'           => $targetNodeId, // Required by app.js for hiddenNodeInput & history.pushState
    'node_id'      => $targetNodeId, // Required by AssistantController & session turn tracking
    'title'        => $title,
    'badge'        => $badge,
    'badge_tone'   => $badgeTone,    // 'danger' | 'warning' | 'info' | 'neutral'
    'user_text'    => $cleaned,
    'bot_messages' => $botMessages,  // list<string> with **bold** markers only
    'action_card'  => $actionCard,   // ?array{title: string, contacts: list<array>, note?: string}
    'steps'        => $steps,        // ?list<string>
    'entities'     => $entities,     // ?array{accounts: list<string>, phones: list<string>, urls: list<string>}
    'options'      => $options,      // list<array{id: string, label: string, desc: string, icon: string, next: string}>
];
```

---

## 2. Strict Content-Security-Policy (CSP) Compliance

The application sends a strict `Content-Security-Policy` header (`style-src 'self'; script-src 'self'`). Any inline style or script is blocked by the browser and fails automated security audits (`tests/test_assistant_view.php`, `tests/test_all_pages_imk.php`).

### Required Rules in `app/Views/**/*.php` and `public/assets/js/*.js`
1. **Zero Inline Styles**: Never output `style="..."` in PHP views or set `.style.*` properties in JS if avoidable. Use semantic CSS classes (`is-hidden`, `badge--danger`, `chat-bubble--user`) and `[hidden]` attributes.
2. **Zero Inline Event Handlers**: Never use `onclick="..."`, `onsubmit="..."`, or `onchange="..."`. Bind events in `public/assets/js/app.js` using `addEventListener` and `data-*` attributes (`data-copy-target`, `data-assistant-option`, `data-theme-toggle`).
3. **Zero Inline `<script>` Tags**: All client-side logic must reside in external `.js` files under `public/assets/js/`.
4. **Safe HTML Rendering in JS**: Always escape dynamic strings with `escapeHtml(str)` before inserting into DOM templates. Convert `**bold**` markers only *after* HTML escaping (`escapeHtml(str).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')`).

---

## 3. Domain Language Safety Invariant

In fraud detection, false negatives carry severe financial risk. Calling a message `"Aman"` (Safe) creates a false sense of security if a scammer uses a novel social engineering pretext.

- **PROHIBITED**: Never use the word **`"Aman"`** as a risk verdict, badge label, or reassurance for low-score messages.
- **REQUIRED**: Always use **`"Belum ditemukan tanda scam"`** for the lowest risk tier (`score === 0`).

---

## 4. Progressive Enhancement (Dual No-JS PRG 303 & AJAX JSON)

Every interactive workflow must work 100% without JavaScript while providing a fast, modern experience when JavaScript is enabled:

```php
// Content Negotiation Pattern in Controllers
$isJson = (isset($_GET['format']) && $_GET['format'] === 'json')
    || (isset($_POST['format']) && $_POST['format'] === 'json')
    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

if ($isJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'node'    => $processed,
        'turn'    => $turn,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// No-JS Fallback: Post/Redirect/Get (HTTP 303 See Other via View::redirect)
View::redirect('/asisten?node=' . urlencode($targetNodeId));
```

### Client-Side State Synchronization (`public/assets/js/app.js`)
When handling the JSON response in `app.js`:
1. Resolve the node identifier safely: `var resolvedId = node.id || node.node_id || 'root';`
2. Update the form's hidden input: `hiddenNodeInput.value = resolvedId;`
3. Update the browser URL state: `window.history.pushState({ node: resolvedId }, '', '/asisten?node=' + encodeURIComponent(resolvedId));`
4. Render multi-bubble bot responses sequentially with typing indicators (`"Sedang mengetik pesan..."`) and maintain `role="log"` accessibility semantics.

---

## 5. CSS Budget & Compilation Discipline

The project uses 100% native CSS modularized in `public/assets/css/` (`tokens.css`, `base.css`, `layout.css`, `components.css`, `pages.css`, `utilities.css`) and compiled into `public/assets/css/app.min.css`.

- **Mandatory Build Step**: Whenever any file in `public/assets/css/*.css` is modified, immediately run:
  ```bash
  php build_css.php
  ```
- **Hard Size Cap**: `public/assets/css/app.min.css` must remain strictly **under 25,000 bytes (25 KB)** (verified by `tests/test_milestone4_ui_a11y.php`).
- **WCAG 2.2 AA/AAA & Ergonomics**:
  - Minimum touch target size: `48px × 48px` (`min-height: 48px`).
  - Maintain high-contrast semantic tokens across both Light and Dark themes (`[data-theme="dark"]`).
  - Render speed across all 18 routes must remain under `35ms` (`tests/test_all_pages_imk.php`).

---

## 6. Verification Checklist Before Completion

Never claim a change is complete without running the verification suite:

```bash
php tests/test_runtime_integrity.php            # Syntax & deprecation check across all PHP files
php tests/unit/run_unit_tests.php               # Core unit tests (Scoring, NaiveBayes, EntityExtractor)
php tests/unit/test_assistant_processor.php     # Free-text NLU, triage & victim follow-up tests
php tests/unit/test_assistant_tree.php          # Decision tree nodes & transitions
php tests/test_assistant_controller.php         # Controller PRG 303, JSON, CSRF, multi-turn session
php tests/test_assistant_view.php               # Semantic HTML, role="log", CSP compliance
php tests/test_milestone4_ui_a11y.php           # WCAG contrast, 48px touch targets, CSS < 25KB
php tests/test_all_pages_imk.php                # 18-route IMK & render speed audit
php tests/test_nojs_fallback.php                # Full No-JS progressive enhancement flow
php tests/test_challenger_m4_m5_adversarial.php # ReDoS, XSS escaping, adversarial edge cases
```
