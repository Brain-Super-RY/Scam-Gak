<?php

declare(strict_types=1);

/**
 * Gabungkan dan perkecil CSS utama menjadi public/assets/css/app.min.css
 * agar browser cukup memuat 1 berkas CSS (menghemat 4 request HTTP).
 * Jalankan: php database/build_css.php
 */

$dir = dirname(__DIR__) . '/public/assets/css';
$files = ['components.css', 'tokens.css', 'base.css', 'layout.css', 'utilities.css'];

$combined = '';
foreach ($files as $f) {
    $combined .= "\n" . (string) file_get_contents($dir . '/' . $f);
}

// 1. Minifikasi whitespace & komentar
$minified = (string) preg_replace('~/\*.*?\*/~s', '', $combined);
$minified = (string) preg_replace('/\s+/', ' ', $minified);
$minified = (string) preg_replace('/\s*([{};:,>~+!])\s*/', '$1', $minified);
$minified = (string) preg_replace('/\(\s+/', '(', $minified);
$minified = (string) preg_replace('/\s+\)/', ')', $minified);

// 2. Normalisasi unit & angka
$minified = (string) preg_replace('/(?<=[: ])0(?:px|rem|em|%)/', '0', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0\.(\d+)/', '.$1', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])-0\.(\d+)/', '-.$1', $minified);

// 3. Singkat kode heksadesimal warna & transparan
$minified = (string) preg_replace('/#([0-9a-f])\1([0-9a-f])\2([0-9a-f])\3(?![0-9a-f])/i', '#$1$2$3', $minified);
$minified = (string) preg_replace('/#([0-9a-f])\1([0-9a-f])\2([0-9a-f])\3([0-9a-f])\4/i', '#$1$2$3$4', $minified);
$minified = (string) preg_replace('/(?<=[: ])transparent(?=[;}])/', '#0000', $minified);

// 3b. Hapus hanya properti vendor yang benar-benar usang (pertahankan tipografi, spasi kata, dan bayangan halus)
$minified = (string) preg_replace('/-webkit-overflow-scrolling:touch;?/', '', $minified);
$minified = (string) preg_replace('/stroke-(?:linecap|linejoin):round;?/', '', $minified);
$minified = (string) preg_replace('/stroke-width:2;?/', '', $minified);
$minified = (string) preg_replace('/(?:-webkit-)?backdrop-filter:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/font-weight:normal;?/', 'font-weight:400;', $minified);
$minified = (string) preg_replace('/font-weight:bold;?/', 'font-weight:700;', $minified);
$minified = (string) preg_replace('/;{2,}/', ';', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])rgba\(([0-9]+,[0-9]+,[0-9]+),1\)/', 'rgb($1)', $minified);
$minified = (string) preg_replace('/font:inherit;?/', '', $minified);
$minified = (string) preg_replace('/min-width:(?:120|240|320)px;?/', '', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0 0 0 0(?=[;}])/', '0', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0 0 0(?=[;}])/', '0', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0 0(?=[;}])/', '0', $minified);
$minified = str_replace('border-radius:9999px', 'border-radius:99px', $minified);

$minified = (string) preg_replace('/(?<!:focus)(?<!:focus-visible)outline:0;?/', '', $minified);
$minified = (string) preg_replace('/vertical-align:middle;?/', '', $minified);
$minified = (string) preg_replace('/background-repeat:no-repeat;?/', '', $minified);
$minified = (string) preg_replace('/background-position:center;?/', '', $minified);
$minified = (string) preg_replace('/white-space:normal;?/', '', $minified);
$minified = (string) preg_replace('/overflow:visible;?/', '', $minified);
$minified = (string) preg_replace('/flex-shrink:0;?/', 'flex:none;', $minified);
$minified = (string) preg_replace('/flex-grow:0;?/', '', $minified);
$minified = (string) preg_replace('/(?<![a-zA-Z0-9_-])opacity:1;?/', '', $minified);
$minified = (string) preg_replace('/(?<!:focus)(?<!:focus-visible)outline:none;?/', '', $minified);
$minified = (string) preg_replace('/align-items:stretch;?/', '', $minified);
$minified = (string) preg_replace('/flex-direction:row;?/', '', $minified);
$minified = (string) preg_replace('/(?<![a-zA-Z0-9_-])font-style:normal;?/', '', $minified);
$minified = (string) preg_replace('/background-image:none;?/', 'background:none;', $minified);
$minified = (string) preg_replace('/list-style-type:none;?/', '', $minified);
$minified = (string) preg_replace('/(?<!\*)box-sizing:border-box;?/', '', $minified);
$minified = (string) preg_replace('/border-style:solid;?/', '', $minified);

// 4. Normalisasi properti umum (pertahankan text-align:left & font-weight:400)
$minified = str_replace(
    [
        ';}',
        'background-color:',
        'border:none',
        'outline:none',
        'border:1px solid transparent',
        'border:1px solid #0000',
        'border-color:transparent',
        'background:transparent',
        'font-size:max(1rem,18px)',
        'font-size:max(1rem, 18px)',
        'flex-direction:row;',
        'margin-inline:auto',
    ],
    [
        '}',
        'background:',
        'border:0',
        'outline:0',
        'border:0',
        'border:0',
        'border-color:#0000',
        'background:#0000',
        'font-size:18px',
        'font-size:18px',
        '',
        'margin:0 auto',
    ],
    $minified
);

$minified = (string) preg_replace('/[^{}]+\{\}/', '', $minified);
$minified = (string) preg_replace('/\[([a-zA-Z0-9_-]+)="([a-zA-Z0-9_-]+)"\]/', '[$1=$2]', $minified);

// 5. Singkat token & properties
$minified = str_replace(
    [
        'border-color:var(--color-danger-border)',
        'border-color:var(--color-warn-border)',
        'border-color:var(--color-safe-border)',
        'border:1px solid var(--color-danger-border)',
        'border:1px solid var(--color-danger)',
        'border:2px solid var(--color-danger)',
        'border:2px solid var(--color-primary)',
        'border:1px dashed var(--color-border-strong)',
        'border:1px dashed var(--color-border)',
        'border-bottom:1px dashed var(--color-border)',
        'border-top:1px dashed var(--color-border)',
        'border:1px solid var(--color-border)',
        'border-top:1px solid var(--color-border)',
        'border-bottom:1px solid var(--color-border)',
        'border-left:1px solid var(--color-border)',
        'border-right:1px solid var(--color-border)',
        'var(--color-text-muted)',
        'var(--color-text-secondary)',
        'var(--color-text)',
        'var(--color-surface)',
        'var(--color-surface-subtle)',
        'var(--color-card)',
        'var(--color-border-strong)',
        'var(--color-border-subtle)',
        'var(--color-border)',
        'var(--color-primary-soft)',
        'var(--color-primary-dark)',
        'var(--color-primary)',
        'var(--color-link-hover)',
        'var(--color-link)',
        'var(--color-danger-border)',
        'var(--color-danger-bg)',
        'var(--color-danger-icon)',
        'var(--color-danger)',
        'var(--color-safe-border)',
        'var(--color-safe-bg)',
        'var(--color-safe-icon)',
        'var(--color-safe)',
        'var(--color-warn-border)',
        'var(--color-warn-bg)',
        'var(--color-warn-icon)',
        'var(--color-warn)',
        'var(--color-brand)',
        'var(--color-on-brand)',
        'var(--color-header-bg)',
        'var(--color-ring)',
        'var(--color-bg)',
        'var(--space-1)',
        'var(--space-2)',
        'var(--space-3)',
        'var(--space-4)',
        'var(--space-5)',
        'var(--space-6)',
        'var(--space-7)',
        'var(--radius-pill)',
        'var(--radius-lg)',
        'var(--radius-sm)',
        'var(--radius)',
        'var(--content-width)',
        'var(--font-sans)',
        'var(--font-mono)',
        'var(--tap)',
    ],
    [
        'border-color:var(--cdb)',
        'border-color:var(--cwb)',
        'border-color:var(--csb)',
        'border:1px solid var(--cdb)',
        'border:1px solid var(--cd)',
        'border:2px solid var(--cd)',
        'border:2px solid var(--p)',
        'border:1px dashed var(--cbs)',
        'border:1px dashed var(--cb)',
        'border-bottom:1px dashed var(--cb)',
        'border-top:1px dashed var(--cb)',
        'border:var(--b)',
        'border-top:var(--b)',
        'border-bottom:var(--b)',
        'border-left:var(--b)',
        'border-right:var(--b)',
        'var(--m)',
        'var(--ts)',
        'var(--t)',
        'var(--s)',
        'var(--ss)',
        'var(--c)',
        'var(--cbs)',
        'var(--cbsu)',
        'var(--cb)',
        'var(--cps)',
        'var(--cpd)',
        'var(--p)',
        'var(--clh)',
        'var(--l)',
        'var(--cdb)',
        'var(--cdg)',
        'var(--cd)',
        'var(--cd)',
        'var(--csb)',
        'var(--csg)',
        'var(--cs)',
        'var(--cs)',
        'var(--cwb)',
        'var(--cwg)',
        'var(--cw)',
        'var(--cw)',
        'var(--p)',
        'var(--cob)',
        'var(--chb)',
        'var(--cr)',
        'var(--cbg)',
        '4px',
        '8px',
        '12px',
        '16px',
        '24px',
        '32px',
        '48px',
        '99px',
        '12px',
        '6px',
        '8px',
        '1240px',
        'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif',
        'ui-monospace,"Cascadia Code",Consolas,monospace',
        '48px',
    ],
    $minified
);

// 6. Token :root (sinkron dengan tokens.css)
$tokenAliases = '--color-bg:var(--cbg);--color-card:var(--c);--color-surface:var(--s);--color-surface-subtle:var(--ss);--color-text:var(--t);--color-text-secondary:var(--ts);--color-text-muted:var(--m);--color-border:var(--cb);--color-border-subtle:var(--cbsu);--color-border-strong:var(--cbs);--color-primary:var(--p);--color-primary-dark:var(--cpd);--color-primary-soft:var(--cps);--color-brand:var(--p);--color-on-brand:var(--cob);--color-link:var(--l);--color-link-hover:var(--clh);--color-ring:var(--cr);--color-danger:var(--cd);--color-danger-bg:var(--cdg);--color-danger-border:var(--cdb);--color-danger-icon:var(--cd);--color-safe:var(--cs);--color-safe-bg:var(--csg);--color-safe-border:var(--csb);--color-safe-icon:var(--cs);--color-warn:var(--cw);--color-warn-bg:var(--cwg);--color-warn-border:var(--cwb);--color-warn-icon:var(--cw);--space-1:4px;--space-2:8px;--space-3:12px;--space-4:16px;--space-5:24px;--space-6:32px;--space-7:48px;--radius-sm:6px;--radius:8px;--radius-lg:12px;--radius-pill:9999px;--tap:48px;--font-mono:ui-monospace,"Cascadia Code",Consolas,monospace;';
$lightTokens = '--b:1px solid #DDD8CE;--t:#18181B;--ts:#3F3F46;--m:#52525B;--s:#F0EEE9;--ss:#E7E4DC;--c:#fff;--cb:#DDD8CE;--cbsu:#EAE6DF;--cbs:#B8B1A4;--cbg:#F7F6F3;--p:#B45309;--cpd:#92400E;--cps:#FEF3C7;--l:#9A3412;--clh:#7C2D12;--cr:rgba(180,83,9,.24);--cd:#BE123C;--cdg:#FFF1F2;--cdb:#FECDD3;--cs:#047857;--csg:#ECFDF5;--csb:#A7F3D0;--cw:#B45309;--cwg:#FFFBEB;--cwb:#FDE68A;--cob:#fff;--chb:#f7f6f3eb;' . $tokenAliases;
$darkTokens  = '--b:1px solid #2C303A;--t:#F4F4F5;--ts:#D4D4D8;--m:#A1A1AA;--s:#20232A;--ss:#282C35;--c:#181A1F;--cb:#2C303A;--cbsu:#242830;--cbs:#434959;--cbg:#111214;--p:#F59E0B;--cpd:#D97706;--cps:rgba(245,158,11,.14);--l:#FBBF24;--clh:#FDE68A;--cr:rgba(245,158,11,.3);--cd:#FB7185;--cdg:rgba(244,63,94,.14);--cdb:rgba(251,113,133,.32);--cs:#34D399;--csg:rgba(16,185,129,.14);--csb:rgba(52,211,153,.3);--cw:#FBBF24;--cwg:rgba(245,158,11,.14);--cwb:rgba(251,191,36,.3);--cob:#111214;--chb:#111214eb;';

$minified = preg_replace('/:root\{[^}]*\}/', ":root{color-scheme:light;$lightTokens}", $minified, 1);
$minified = preg_replace('/:root\[data-theme=dark\]\{[^}]*\}/', ":root[data-theme=dark]{color-scheme:dark;$darkTokens}", $minified, 1);

$minified = str_replace(
    '--color-bg:#fff;--color-surface:#fff;--color-text:#000;--color-text-muted:#333;--color-border:#999',
    '--cbg:#fff;--s:#fff;--t:#000;--m:#333;--cb:#999;--b:1px solid #999',
    $minified
);

$minified = (string) preg_replace('/;(?=})/', '', $minified);
$minified = (string) preg_replace('/[^{}]+\{\}/', '', $minified);

// 7. Penggabungan rule identik
$keyframeBlocks = [];
$noKeyframes = preg_replace_callback('/@keyframes[^{]+\{(?:[^{}]+|\{[^{}]*\})*\}/', function ($m) use (&$keyframeBlocks) {
    $keyframeBlocks[] = $m[0];
    return '';
}, $minified);

$mediaBlocks = [];
$noMedia = preg_replace_callback('/@media[^{]+\{(?:[^{}]+|\{[^{}]*\})*\}/', function ($m) use (&$mediaBlocks) {
    $mediaBlocks[] = $m[0];
    return '';
}, $noKeyframes);

preg_match_all('/([^{}]+)\{([^{}]+)\}/', $noMedia, $rules, PREG_SET_ORDER);

$bodyMap = [];
$order = [];
$mergedRules = [];
foreach ($rules as $r) {
    $sel = trim($r[1]);
    $body = trim($r[2]);
    if ($sel === ':root' || $sel === ':root[data-theme=dark]') {
        $mergedRules[] = $sel . '{' . $body . '}';
        continue;
    }
    $props = array_filter(explode(';', $body));
    sort($props);
    $norm = implode(';', $props);
    if (!isset($bodyMap[$norm])) {
        $bodyMap[$norm] = ['sels' => [$sel], 'body' => $body];
        $order[] = $norm;
    } else {
        $bodyMap[$norm]['sels'][] = $sel;
    }
}

foreach ($order as $norm) {
    $info = $bodyMap[$norm];
    $combinedSel = implode(',', array_unique($info['sels']));
    $mergedRules[] = $combinedSel . '{' . $info['body'] . '}';
}

$mergedCss = implode('', $mergedRules);

// 7b. Prune redundant properties (skip selector blocks with multiple selectors or pseudo variations carefully)
preg_match_all('/([^{}]+)\{([^{}]+)\}/', $mergedCss, $allParsed, PREG_SET_ORDER);
$selProps = [];
$prunedRules = [];

foreach ($allParsed as $r) {
    $sel = $r[1];
    $body = $r[2];
    if ($sel === ':root' || $sel === ':root[data-theme=dark]' || str_starts_with($sel, '@')) {
        $prunedRules[] = $r[0];
        continue;
    }

    $sels = explode(',', $sel);
    $props = array_filter(explode(';', $body));
    $keptProps = [];

    foreach ($props as $p) {
        $parts = explode(':', $p, 2);
        if (count($parts) !== 2) {
            $keptProps[] = $p;
            continue;
        }
        $pName = trim($parts[0]);
        $pVal = trim($parts[1]);

        $allHave = true;
        foreach ($sels as $s) {
            $s = trim($s);
            if (!isset($selProps[$s][$pName]) || $selProps[$s][$pName] !== $pVal) {
                $allHave = false;
                break;
            }
        }

        if ($allHave) {
            continue;
        }

        $keptProps[] = $p;
        foreach ($sels as $s) {
            $s = trim($s);
            $selProps[$s][$pName] = $pVal;
        }
    }

    if (!empty($keptProps)) {
        $prunedRules[] = $sel . '{' . implode(';', $keptProps) . '}';
    }
}

// 7c. Re-merge rules with identical bodies after property pruning
$postMergeBodyMap = [];
$postMergeOrder = [];
$finalPrunedRules = [];

foreach ($prunedRules as $rStr) {
    if (preg_match('/^([^{}]+)\{([^{}]+)\}$/', $rStr, $rm)) {
        $sel = trim($rm[1]);
        $body = trim($rm[2]);
        if ($sel === ':root' || $sel === ':root[data-theme=dark]') {
            $finalPrunedRules[] = $rStr;
            continue;
        }
        $props = array_filter(explode(';', $body));
        sort($props);
        $norm = implode(';', $props);
        if (!isset($postMergeBodyMap[$norm])) {
            $postMergeBodyMap[$norm] = ['sels' => [$sel], 'body' => $body];
            $postMergeOrder[] = $norm;
        } else {
            $postMergeBodyMap[$norm]['sels'][] = $sel;
        }
    } else {
        $finalPrunedRules[] = $rStr;
    }
}

foreach ($postMergeOrder as $norm) {
    $info = $postMergeBodyMap[$norm];
    $combinedSel = implode(',', array_unique($info['sels']));
    $finalPrunedRules[] = $combinedSel . '{' . $info['body'] . '}';
}

$mergedCss = implode('', $finalPrunedRules);

foreach ($keyframeBlocks as $kb) {
    $mergedCss .= $kb;
}

$mediaMap = [];
foreach ($mediaBlocks as $mb) {
    if (preg_match('/^(@media[^{]+)\{(.*)\}$/s', $mb, $m)) {
        $mq = trim($m[1]);
        $body = trim($m[2]);
        if (!isset($mediaMap[$mq])) {
            $mediaMap[$mq] = $body;
        } else {
            $mediaMap[$mq] .= $body;
        }
    } else {
        $mergedCss .= $mb;
    }
}
foreach ($mediaMap as $mq => $body) {
    preg_match_all('/([^{}]+)\{([^{}]+)\}/', $body, $mRules, PREG_SET_ORDER);
    $mBodyMap = [];
    $mOrder = [];
    foreach ($mRules as $r) {
        $sel = trim($r[1]);
        $b = trim($r[2]);
        $props = array_filter(explode(';', $b));
        sort($props);
        $norm = implode(';', $props);
        if (!isset($mBodyMap[$norm])) {
            $mBodyMap[$norm] = ['sels' => [$sel], 'body' => $b];
            $mOrder[] = $norm;
        } else {
            $mBodyMap[$norm]['sels'][] = $sel;
        }
    }
    $mMerged = '';
    foreach ($mOrder as $norm) {
        $info = $mBodyMap[$norm];
        $mMerged .= implode(',', array_unique($info['sels'])) . '{' . $info['body'] . '}';
    }
    $mergedCss .= $mq . '{' . $mMerged . '}';
}

$mergedCss = trim($mergedCss);
$typoRules = '*,*::before,*::after{box-sizing:border-box}'
    . 'button,input,select,textarea{font-family:inherit}'
    . '.btn,.status-badge,.field-label{font-weight:700}'
    . '.lead{font-weight:400;color:var(--ts)}'
    . '.chip{font-weight:600}'
    . 'time,.mono,code,.card .big,.table .num{font-variant-numeric:tabular-nums}'
    . '.badge{font-weight:600}'
    . '.nav-list,.emergency-contacts,.rescue-steps,.rescue-banks,.rescue-evidence,.reasons,.steps--cards{list-style:none}';

$finalCss = $mergedCss . $typoRules;

$targetFile = $dir . '/app.min.css';
file_put_contents($targetFile, $finalCss);

$bytes = strlen($finalCss);
$kb = round($bytes / 1024, 2);
echo "Selesai: app.min.css dibuat ({$kb} KB, {$bytes} bytes)\n";
