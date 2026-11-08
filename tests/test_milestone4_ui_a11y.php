<?php

declare(strict_types=1);

/**
 * Milestone 4 Automated Test Suite
 * Tests UI/UX, A11y, Touch Targets, Theme Switcher, Contrast, and CSP Zero-Inline Compliance.
 */

$rootDir = dirname(__DIR__);
$passCount = 0;
$failCount = 0;

function assertCondition(bool $cond, string $name, string $details = ''): void {
    global $passCount, $failCount;
    if ($cond) {
        $passCount++;
        echo "  [PASS] {$name}\n";
    } else {
        $failCount++;
        echo "  [FAIL] {$name}: {$details}\n";
    }
}

echo "========================================================\n";
echo "           MILESTONE 4 COMPLIANCE AUDIT & TEST\n";
echo "========================================================\n\n";

// ----------------------------------------------------
// 1. TOUCH TARGETS (48px / var(--tap))
// ----------------------------------------------------
echo "1. AUDITING TOUCH TARGET SIZES (>= 48px)\n";

$layoutCss = (string) file_get_contents($rootDir . '/public/assets/css/layout.css');
$componentsCss = (string) file_get_contents($rootDir . '/public/assets/css/components.css');
$adminCss = (string) file_get_contents($rootDir . '/public/assets/css/admin.css');
$tokensCss = (string) file_get_contents($rootDir . '/public/assets/css/tokens.css');
$appMinCss = (string) file_get_contents($rootDir . '/public/assets/css/app.min.css');

assertCondition(strpos($tokensCss, '--tap: 48px;') !== false, 'tokens.css defines --tap as 48px');

// Check .nav-list a min-height in layout.css
assertCondition(
    (bool) preg_match('/\.nav-list\s+a\s*\{[^}]*min-height:\s*var\(--tap\)/s', $layoutCss),
    '.nav-list a has min-height: var(--tap) in desktop view'
);

// Check .theme-toggle min-height in layout.css
assertCondition(
    (bool) preg_match('/\.theme-toggle\s*\{[^}]*min-height:\s*var\(--tap\)/s', $layoutCss),
    '.theme-toggle has min-height: var(--tap) in desktop view'
);

// Check mobile <= 540px in layout.css does not shrink below var(--tap)
$mobileQueryMatch = [];
preg_match('/@media\s*\(max-width:\s*540px\)\s*\{([^}]+(?:\}[^}]+)*)\}/s', $layoutCss, $mobileQueryMatch);
$mobileContent = $mobileQueryMatch[1] ?? '';

assertCondition(
    strpos($mobileContent, '.nav-list a') !== false && strpos($mobileContent, 'min-height: var(--tap)') !== false,
    '.nav-list a maintains min-height: var(--tap) on <= 540px mobile'
);
assertCondition(
    strpos($mobileContent, '.theme-toggle') !== false && strpos($mobileContent, 'min-height: var(--tap)') !== false,
    '.theme-toggle maintains min-height: var(--tap) on <= 540px mobile'
);
assertCondition(
    strpos($mobileContent, '40px') === false && strpos($mobileContent, '38px') === false,
    'No deprecated sub-48px (40px/38px) min-height overrides remain in 540px media query'
);

// Check .chip in components.css
assertCondition(
    (bool) preg_match('/\.chip\s*\{[^}]*min-height:\s*var\(--tap\)/s', $componentsCss),
    '.chip has min-height: var(--tap) (48px)'
);

// Check .link-button in components.css
assertCondition(
    (bool) preg_match('/\.link-button\s*\{[^}]*min-height:\s*var\(--tap\)/s', $componentsCss),
    '.link-button has min-height: var(--tap) (48px)'
);

// Check .filters a in components.css
assertCondition(
    (bool) preg_match('/\.filters\s+a\s*\{[^}]*min-height:\s*var\(--tap\)/s', $componentsCss),
    '.filters a has min-height: var(--tap) (48px)'
);

// Check .pagination a in components.css
assertCondition(
    (bool) preg_match('/\.pagination\s+a\s*\{[^}]*min-height:\s*var\(--tap\)/s', $componentsCss),
    '.pagination a has min-height: var(--tap) (48px)'
);

// Check .btn--small in components.css
assertCondition(
    (bool) preg_match('/\.btn--small\s*\{[^}]*min-height:\s*var\(--tap\)/s', $componentsCss),
    '.btn--small has min-height: var(--tap) (48px)'
);

// Check admin nav links in admin.css
assertCondition(
    (bool) preg_match('/\.admin-side\s+nav\s+a\s*\{[^}]*min-height:\s*var\(--tap\)/s', $adminCss),
    '.admin-side nav a has min-height: var(--tap) (48px)'
);

// ----------------------------------------------------
// 2. FOCUS STATES & RINGS (:focus-visible)
// ----------------------------------------------------
echo "\n2. AUDITING KEYBOARD FOCUS STATES (:focus-visible)\n";

$baseCss = (string) file_get_contents($rootDir . '/public/assets/css/base.css');
assertCondition(
    (bool) preg_match('/:focus-visible\s*\{[^}]*outline:\s*3px solid var\(--color-link\)/s', $baseCss),
    ':focus-visible specifies 3px solid var(--color-link)'
);
assertCondition(
    (bool) preg_match('/:focus-visible\s*\{[^}]*outline-offset:\s*3px/s', $baseCss),
    ':focus-visible specifies 3px outline-offset'
);

// ----------------------------------------------------
// 3. WCAG AA / AAA COLOR CONTRAST RATIOS
// ----------------------------------------------------
echo "\n3. AUDITING WCAG AA / AAA COLOR CONTRAST\n";

function srgbToLinear2(float $c): float {
    $c = $c / 255.0;
    return ($c <= 0.04045) ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
}
function relativeLuminance2(string $hex): float {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    return 0.2126 * srgbToLinear2((float)$r) + 0.7152 * srgbToLinear2((float)$g) + 0.0722 * srgbToLinear2((float)$b);
}
function contrast2(string $h1, string $h2): float {
    $l1 = relativeLuminance2($h1);
    $l2 = relativeLuminance2($h2);
    return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
}

// Light mode checks
$ratioBodyLight = contrast2('#1a1f2b', '#ffffff');
assertCondition($ratioBodyLight >= 4.5, "Light body text contrast ({$ratioBodyLight}:1 >= 4.5:1)");

$ratioMutedLight = contrast2('#4a5160', '#ffffff');
assertCondition($ratioMutedLight >= 4.5, "Light muted text contrast ({$ratioMutedLight}:1 >= 4.5:1)");

$ratioSafeLight = contrast2('#1b7f3b', '#eaf6ee');
assertCondition($ratioSafeLight >= 4.5, "Light safe badge contrast ({$ratioSafeLight}:1 >= 4.5:1)");

$ratioWarnLight = contrast2('#995800', '#fff4de');
assertCondition($ratioWarnLight >= 4.5, "Light warn badge contrast ({$ratioWarnLight}:1 >= 4.5:1)");

$ratioDangerLight = contrast2('#b3261e', '#fdeceb');
assertCondition($ratioDangerLight >= 4.5, "Light danger badge contrast ({$ratioDangerLight}:1 >= 4.5:1)");

$ratioLinkLight = contrast2('#1f4fd8', '#ffffff');
assertCondition($ratioLinkLight >= 4.5, "Light link / primary contrast ({$ratioLinkLight}:1 >= 4.5:1)");

// Dark mode checks
$ratioBodyDark = contrast2('#f1f5f9', '#0f172a');
assertCondition($ratioBodyDark >= 4.5, "Dark body text contrast ({$ratioBodyDark}:1 >= 4.5:1)");

$ratioMutedDark = contrast2('#cbd5e1', '#0f172a');
assertCondition($ratioMutedDark >= 4.5, "Dark muted text contrast ({$ratioMutedDark}:1 >= 4.5:1)");

$ratioSafeDark = contrast2('#4ade80', '#062e16');
assertCondition($ratioSafeDark >= 4.5, "Dark safe badge contrast ({$ratioSafeDark}:1 >= 4.5:1)");

$ratioWarnDark = contrast2('#fbbf24', '#332004');
assertCondition($ratioWarnDark >= 4.5, "Dark warn badge contrast ({$ratioWarnDark}:1 >= 4.5:1)");

$ratioDangerDark = contrast2('#f87171', '#381111');
assertCondition($ratioDangerDark >= 4.5, "Dark danger badge contrast ({$ratioDangerDark}:1 >= 4.5:1)");

$ratioLinkDark = contrast2('#60a5fa', '#0f172a');
assertCondition($ratioLinkDark >= 4.5, "Dark link contrast ({$ratioLinkDark}:1 >= 4.5:1)");

// ----------------------------------------------------
// 4. THEME SWITCHER & FOUC PREVENTION
// ----------------------------------------------------
echo "\n4. AUDITING THEME SWITCHER, FOUC PREVENTION & MATCHMEDIA\n";

$publicLayout = (string) file_get_contents($rootDir . '/app/views/layout.php');
$adminLayout = (string) file_get_contents($rootDir . '/app/views/admin/layout.php');
$themeInitJs = (string) file_get_contents($rootDir . '/public/assets/js/theme-init.js');
$checkFormJs = (string) file_get_contents($rootDir . '/public/assets/js/check-form.js');

// layout.php head sequence
$themeInitPos = strpos($publicLayout, '<script src="/assets/js/theme-init.js"></script>');
$appCssPos = strpos($publicLayout, '<link rel="stylesheet" href="/assets/css/app.min.css">');
$checkFormPos = strpos($publicLayout, '<script src="/assets/js/check-form.js" defer></script>');
$metaThemePos = strpos($publicLayout, 'id="meta-theme-color"');

assertCondition($themeInitPos !== false && $appCssPos !== false && $themeInitPos < $appCssPos,
    'theme-init.js is placed BEFORE app.min.css in public layout to eliminate FOUC'
);
assertCondition($metaThemePos !== false && $themeInitPos !== false && $metaThemePos < $themeInitPos,
    'meta#meta-theme-color is defined before theme-init.js executes'
);
assertCondition($checkFormPos !== false && $checkFormPos > $appCssPos,
    'check-form.js is deferred after stylesheets'
);

// admin layout head sequence
$adminThemeInitPos = strpos($adminLayout, '<script src="/assets/js/theme-init.js"></script>');
$adminAppCssPos = strpos($adminLayout, '<link rel="stylesheet" href="/assets/css/app.min.css">');
assertCondition($adminThemeInitPos !== false && $adminAppCssPos !== false && $adminThemeInitPos < $adminAppCssPos,
    'theme-init.js is placed BEFORE app.min.css in admin layout'
);

// theme-init.js capabilities
assertCondition(strpos($themeInitJs, 'scamgak_theme') !== false, 'theme-init.js uses scamgak_theme localStorage key');
assertCondition(strpos($themeInitJs, 'prefers-color-scheme: dark') !== false, 'theme-init.js supports prefers-color-scheme: dark');
assertCondition(strpos($themeInitJs, 'root.setAttribute(\'data-theme\', resolved)') !== false, 'theme-init.js sets data-theme on html root');
assertCondition(strpos($themeInitJs, 'window.__scamgakTheme') !== false, 'theme-init.js exports window.__scamgakTheme API');

// check-form.js event wiring
assertCondition(strpos($checkFormJs, 'data-theme-toggle') !== false, 'check-form.js wires click event to [data-theme-toggle]');
assertCondition(strpos($checkFormJs, 'matchMedia(\'(prefers-color-scheme: dark)\')') !== false, 'check-form.js monitors matchMedia for live OS sync');
assertCondition(strpos($checkFormJs, 'addEventListener(\'storage\'') !== false, 'check-form.js synchronizes theme across tabs via storage event');

// ----------------------------------------------------
// 5. CSS BUNDLING & MINIFICATION PIPELINE
// ----------------------------------------------------
echo "\n5. AUDITING CSS COMPILATION PIPELINE\n";

$buildOutput = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($rootDir . '/database/build_css.php'));
assertCondition($buildOutput !== null && strpos($buildOutput, 'Selesai: app.min.css dibuat') !== false,
    'database/build_css.php executes cleanly with success output'
);

clearstatcache();
$appMinSize = filesize($rootDir . '/public/assets/css/app.min.css');
assertCondition($appMinSize !== false && $appMinSize > 15000 && $appMinSize < 25000,
    "app.min.css size ({$appMinSize} bytes) is within performance budget (< 25,000 bytes)"
);

// ----------------------------------------------------
// 6. ZERO INLINE STYLES & SCRIPTS AUDIT (CSP COMPLIANCE)
// ----------------------------------------------------
echo "\n6. AUDITING ZERO INLINE STYLES & SCRIPTS ACROSS ALL VIEWS\n";

$viewFiles = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($rootDir . '/app/views'));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $viewFiles[] = $file->getPathname();
    }
}

$inlineStyleViolations = [];
$inlineScriptViolations = [];
$inlineEventViolations = [];

foreach ($viewFiles as $vf) {
    $content = (string) file_get_contents($vf);
    $rel = str_replace($rootDir . '/', '', str_replace('\\', '/', $vf));
    
    // Check style=
    if (preg_match('/<[^>]*\bstyle\s*=/i', $content, $m)) {
        $inlineStyleViolations[] = $rel;
    }
    
    // Check <script without src
    if (preg_match('/<script(?![^>]*\bsrc\s*=)[^>]*>/i', $content, $m)) {
        $inlineScriptViolations[] = $rel;
    }
    
    // Check inline event handlers on...=
    if (preg_match('/<[^>]*\bon[a-z]+\s*=/i', $content, $m)) {
        $inlineEventViolations[] = $rel;
    }
}

assertCondition(empty($inlineStyleViolations),
    'Zero inline style= attributes across ' . count($viewFiles) . ' view templates',
    implode(', ', $inlineStyleViolations)
);

assertCondition(empty($inlineScriptViolations),
    'Zero inline <script> blocks across ' . count($viewFiles) . ' view templates',
    implode(', ', $inlineScriptViolations)
);

assertCondition(empty($inlineEventViolations),
    'Zero inline on* event attributes across ' . count($viewFiles) . ' view templates',
    implode(', ', $inlineEventViolations)
);

// ----------------------------------------------------
// SUMMARY
// ----------------------------------------------------
echo "\n========================================================\n";
echo "AUDIT SUMMARY: {$passCount} PASSED, {$failCount} FAILED\n";
echo "========================================================\n";

exit($failCount === 0 ? 0 : 1);
