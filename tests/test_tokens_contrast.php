<?php

declare(strict_types=1);

/**
 * Script untuk memverifikasi rasio kontras WCAG 2.1 AA/AAA dari tokens.css
 */

function hexToRgb(string $hex): array {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    return [
        hexdec(substr($hex, 0, 2)),
        hexdec(substr($hex, 2, 2)),
        hexdec(substr($hex, 4, 2)),
    ];
}

function srgbToLinear(float $channel): float {
    $c = $channel / 255.0;
    return ($c <= 0.04045) ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
}

function relativeLuminance(string $hex): float {
    [$r, $g, $b] = hexToRgb($hex);
    $rL = srgbToLinear((float)$r);
    $gL = srgbToLinear((float)$g);
    $bL = srgbToLinear((float)$b);
    return 0.2126 * $rL + 0.7152 * $gL + 0.0722 * $bL;
}

function contrastRatio(string $hex1, string $hex2): float {
    $l1 = relativeLuminance($hex1);
    $l2 = relativeLuminance($hex2);
    $lighter = max($l1, $l2);
    $darker = min($l1, $l2);
    return ($lighter + 0.05) / ($darker + 0.05);
}

$lightTokens = [
    '--color-bg' => '#ffffff',
    '--color-surface' => '#f5f7fb',
    '--color-text' => '#1a1f2b',
    '--color-text-muted' => '#4a5160',
    '--color-primary' => '#1f4fd8',
    '--color-primary-dark' => '#173a9e',
    '--color-primary-text' => '#173a9e',
    '--color-primary-soft' => '#e8effc',
    '--color-link' => '#1f4fd8',
    '--color-brand' => '#ffc933',
    '--color-on-brand' => '#1a1f2b',
    '--color-safe' => '#1b7f3b',
    '--color-safe-bg' => '#eaf6ee',
    '--color-warn' => '#995800',
    '--color-warn-bg' => '#fff4de',
    '--color-danger' => '#b3261e',
    '--color-danger-bg' => '#fdeceb',
];

$darkTokens = [
    '--color-bg' => '#0f172a',
    '--color-surface' => '#1e293b',
    '--color-text' => '#f1f5f9',
    '--color-text-muted' => '#cbd5e1',
    '--color-primary' => '#3b82f6',
    '--color-primary-dark' => '#2563eb',
    '--color-primary-text' => '#93c5fd',
    '--color-link' => '#60a5fa',
    '--color-brand' => '#ffd147',
    '--color-on-brand' => '#0f172a',
    '--color-safe' => '#4ade80',
    '--color-safe-bg' => '#062e16',
    '--color-warn' => '#fbbf24',
    '--color-warn-bg' => '#332004',
    '--color-danger' => '#f87171',
    '--color-danger-bg' => '#381111',
];

echo "=== LIGHT MODE CONTRAST AUDIT ===\n";
$pairsLight = [
    ['Body text on BG', $lightTokens['--color-text'], $lightTokens['--color-bg'], 4.5, 7.0],
    ['Body text on Surface', $lightTokens['--color-text'], $lightTokens['--color-surface'], 4.5, 7.0],
    ['Muted text on BG', $lightTokens['--color-text-muted'], $lightTokens['--color-bg'], 4.5, 7.0],
    ['Muted text on Surface', $lightTokens['--color-text-muted'], $lightTokens['--color-surface'], 4.5, 7.0],
    ['Link on BG', $lightTokens['--color-link'], $lightTokens['--color-bg'], 4.5, 7.0],
    ['Primary btn (white on primary)', '#ffffff', $lightTokens['--color-primary'], 4.5, 4.5],
    ['Primary text on soft BG', $lightTokens['--color-primary-text'], $lightTokens['--color-primary-soft'], 4.5, 7.0],
    ['Text on brand yellow', $lightTokens['--color-on-brand'], $lightTokens['--color-brand'], 4.5, 7.0],
    ['Safe text on safe BG', $lightTokens['--color-safe'], $lightTokens['--color-safe-bg'], 4.5, 4.5],
    ['Warn text on warn BG', $lightTokens['--color-warn'], $lightTokens['--color-warn-bg'], 4.5, 4.5],
    ['Danger text on danger BG', $lightTokens['--color-danger'], $lightTokens['--color-danger-bg'], 4.5, 4.5],
];

$allPass = true;
foreach ($pairsLight as [$desc, $fg, $bg, $minAA, $minAAA]) {
    $ratio = contrastRatio($fg, $bg);
    $passAA = $ratio >= $minAA;
    $passAAA = $ratio >= $minAAA;
    printf("%-35s: %5.2f:1 | AA (%3.1f): %s | AAA (%3.1f): %s (%s on %s)\n",
        $desc, $ratio, $minAA, $passAA ? 'PASS' : 'FAIL', $minAAA, $passAAA ? 'PASS' : 'FAIL', $fg, $bg);
    if (!$passAA) $allPass = false;
}

echo "\n=== DARK MODE CONTRAST AUDIT ===\n";
$pairsDark = [
    ['Body text on Dark BG', $darkTokens['--color-text'], $darkTokens['--color-bg'], 4.5, 7.0],
    ['Body text on Dark Surface', $darkTokens['--color-text'], $darkTokens['--color-surface'], 4.5, 7.0],
    ['Muted text on Dark BG', $darkTokens['--color-text-muted'], $darkTokens['--color-bg'], 4.5, 7.0],
    ['Muted text on Dark Surface', $darkTokens['--color-text-muted'], $darkTokens['--color-surface'], 4.5, 7.0],
    ['Link on Dark BG', $darkTokens['--color-link'], $darkTokens['--color-bg'], 4.5, 7.0],
    ['Primary text on Dark BG', $darkTokens['--color-primary-text'], $darkTokens['--color-bg'], 4.5, 7.0],
    ['Text on Dark brand yellow', $darkTokens['--color-on-brand'], $darkTokens['--color-brand'], 4.5, 7.0],
    ['Safe text on dark safe BG', $darkTokens['--color-safe'], $darkTokens['--color-safe-bg'], 4.5, 4.5],
    ['Warn text on dark warn BG', $darkTokens['--color-warn'], $darkTokens['--color-warn-bg'], 4.5, 4.5],
    ['Danger text on dark danger BG', $darkTokens['--color-danger'], $darkTokens['--color-danger-bg'], 4.5, 4.5],
];

foreach ($pairsDark as [$desc, $fg, $bg, $minAA, $minAAA]) {
    $ratio = contrastRatio($fg, $bg);
    $passAA = $ratio >= $minAA;
    $passAAA = $ratio >= $minAAA;
    printf("%-35s: %5.2f:1 | AA (%3.1f): %s | AAA (%3.1f): %s (%s on %s)\n",
        $desc, $ratio, $minAA, $passAA ? 'PASS' : 'FAIL', $minAAA, $passAAA ? 'PASS' : 'FAIL', $fg, $bg);
    if (!$passAA) $allPass = false;
}

echo "\nRESULT: " . ($allPass ? "ALL TOKENS PASS WCAG AA!" : "SOME TOKENS FAILED WCAG AA!") . "\n";
exit($allPass ? 0 : 1);
