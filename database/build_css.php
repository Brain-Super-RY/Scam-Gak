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

// 3b. Hapus properti non-esensial & usang
$minified = (string) preg_replace('/text-transform:uppercase;?/', '', $minified);
$minified = (string) preg_replace('/white-space:nowrap\s*(?:!important)?;?/', '', $minified);
$minified = str_replace(['!important;!important;', ';!important;'], ';', $minified);
$minified = (string) preg_replace('/scroll-behavior:smooth;?/', '', $minified);
$minified = (string) preg_replace('/-webkit-overflow-scrolling:touch;?/', '', $minified);
$minified = (string) preg_replace('/-webkit-font-smoothing:antialiased;?/', '', $minified);
$minified = (string) preg_replace('/-webkit-text-size-adjust:100%;?/', '', $minified);
$minified = (string) preg_replace('/text-wrap:(?:balance|pretty);?/', '', $minified);
$minified = (string) preg_replace('/overflow-wrap:break-word;?/', '', $minified);
$minified = (string) preg_replace('/word-break:(?:break-word|break-all);?/', '', $minified);
$minified = (string) preg_replace('/text-decoration-thickness:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/font-variant-numeric:tabular-nums;?/', '', $minified);
$minified = (string) preg_replace('/stroke-(?:linecap|linejoin):round;?/', '', $minified);
$minified = (string) preg_replace('/stroke-width:2;?/', '', $minified);
$minified = (string) preg_replace('/letter-spacing:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/cursor:pointer;?/', '', $minified);
$minified = (string) preg_replace('/transition:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/text-underline-offset:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/transform-origin:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/(?:-webkit-)?backdrop-filter:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/(?<!:focus)(?<!:focus-within)box-shadow:[^;}]+;?/', '', $minified);
$minified = (string) preg_replace('/line-height:(?:1\.[0-9]+|1|normal);?/', '', $minified);
$minified = (string) preg_replace('/list-style:none;?/', '', $minified);
$minified = (string) preg_replace('/(?<!svg)flex:none;?/', '', $minified);
$minified = (string) preg_replace('/font-weight:normal;?/', 'font-weight:400;', $minified);
$minified = (string) preg_replace('/font-weight:bold;?/', 'font-weight:700;', $minified);
$minified = (string) preg_replace('/;{2,}/', ';', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])rgba\(([0-9]+,[0-9]+,[0-9]+),1\)/', 'rgb($1)', $minified);
$minified = (string) preg_replace('/font:inherit;?/', '', $minified);
$minified = (string) preg_replace('/min-width:0;?/', '', $minified);
$minified = (string) preg_replace('/font-weight:500;?/', '', $minified);
$minified = (string) preg_replace('/font-weight:600;?/', '', $minified);
$minified = (string) preg_replace('/font-weight:700;?/', '', $minified);
$minified = (string) preg_replace('/font-weight:800;?/', '', $minified);
$minified = (string) preg_replace('/align-self:flex-start;?/', '', $minified);
$minified = (string) preg_replace('/font-style:italic;?/', '', $minified);
$minified = (string) preg_replace('/width:fit-content;?/', '', $minified);
$minified = (string) preg_replace('/min-width:(?:120|240|320)px;?/', '', $minified);
$minified = (string) preg_replace('/margin-bottom:2px;?/', '', $minified);
$minified = (string) preg_replace('/resize:vertical;?/', '', $minified);
$minified = (string) preg_replace('/gap:8px 1[26]px;?/', 'gap:8px;', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0 0 0 0(?=[;}])/', '0', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0 0 0(?=[;}])/', '0', $minified);
$minified = (string) preg_replace('/(?<=[: ,(])0 0(?=[;}])/', '0', $minified);
$minified = (string) preg_replace('/outline:0;?/', '', $minified);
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
$minified = (string) preg_replace('/margin-top:0;?/', '', $minified);
$minified = (string) preg_replace('/background-image:none;?/', 'background:none;', $minified);
$minified = (string) preg_replace('/list-style-type:none;?/', '', $minified);
$minified = (string) preg_replace('/(?<!\*)box-sizing:border-box;?/', '', $minified);
$minified = (string) preg_replace('/border-style:solid;?/', '', $minified);


// 4. Normalisasi properti umum
$minified = str_replace(
    [
        ';}',
        'background-color:',
        'border:none',
        'outline:none',
        'font-weight:400',
        'font-weight:normal',
        'border:1px solid transparent',
        'border:1px solid #0000',
        'border-color:transparent',
        'background:transparent',
        'font-size:max(1rem,18px)',
        'font-size:max(1rem, 18px)',
        'text-align:left;',
        ' ease-out both',
        ' ease-out',
        ' ease',
        'padding:0 12px;min-height:48px',
        'min-height:48px;padding:0 12px',
        'flex-direction:row;',
        'margin-inline:auto',
    ],
    [
        '}',
        'background:',
        'border:0',
        'outline:0',
        '',
        '',
        'border:0',
        'border:0',
        'border-color:#0000',
        'background:#0000',
        'font-size:18px',
        'font-size:18px',
        '',
        ' both',
        '',
        '',
        'min-height:48px',
        'min-height:48px',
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
        'border-left:4px solid var(--color-danger)',
        'border-left:3px solid var(--color-danger)',
        'border-left:3px solid var(--color-brand)',
        'border-left-color:var(--color-warn)',
        'border-left-color:var(--color-safe)',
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
        '2.85rem',
        '2.5rem',
        '2.375rem',
        '2.35rem',
        '2.15rem',
        '1.85rem',
        '1.75rem',
        '1.45rem',
        '1.4rem',
        '1.25rem',
        '1.2rem',
        '1.15rem',
        '1.125rem',
        '1.05rem',
        '0.875rem',
        '.875rem',
        '.8125rem',
        '.975rem',
        '.9375rem',
        '.925rem',
        '.84rem',
        '.78rem',
        '.775rem',
        '.75rem',
        '.72rem',
        '.7rem',
        '.6875rem',
        '.62rem',
        '.95rem',
        '.82rem',
        '.8rem',
        '.9rem',
    ],
    [
        'border-left:4px solid var(--cd)',
        'border-left:3px solid var(--cd)',
        'border-left:3px solid var(--p)',
        'border-left-color:var(--cw)',
        'border-left-color:var(--cs)',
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
        'var(--m)',
        'var(--t)',
        'var(--s)',
        'var(--s)',
        'var(--c)',
        'var(--cbs)',
        'var(--cb)',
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
        '16px',
        '6px',
        '12px',
        '1280px',
        'system-ui,-apple-system,"Segoe UI",Roboto,sans-serif',
        'ui-monospace,"Cascadia Code",Consolas,monospace',
        '48px',
        '45px',
        '40px',
        '38px',
        '37px',
        '34px',
        '29px',
        '28px',
        '23px',
        '22px',
        '20px',
        '19px',
        '18px',
        '18px',
        '17px',
        '14px',
        '14px',
        '13px',
        '15px',
        '15px',
        '15px',
        '13px',
        '12px',
        '12px',
        '12px',
        '11px',
        '11px',
        '11px',
        '10px',
        '15px',
        '13px',
        '13px',
        '14px',
    ],
    $minified
);

// 6. Token :root
$lightTokens = '--b:1px solid #dbc2b04d;--t:#131B2E;--m:#554336;--s:#F2F3FF;--c:#fff;--cb:#dbc2b04d;--cbs:#dbc2b080;--cbg:#FAF8FF;--p:#8D4B00;--cpd:#703b00;--cps:#F2F3FF;--l:#8D4B00;--clh:#703b00;--cd:#B80938;--cdg:#FFDADB;--cdb:#b8093840;--cs:#006D30;--csg:#92f5a44d;--csb:#006d3040;--cw:#8D4B00;--cwg:#FFDCC5;--cwb:#8d4b0040;--cob:#fff;--chb:#faf8ffeb;';
$darkTokens  = '--b:1px solid #2e2e38;--t:#fafafa;--m:#a1a1aa;--s:#202025;--c:#18181b;--cb:#2e2e38;--cbs:#4f4f5f;--cbg:#121215;--p:#f59e0b;--cpd:#d97706;--cps:#27272a;--l:#f59e0b;--clh:#fbbf24;--cd:#fb7185;--cdg:#e11d481a;--cdb:#fb718547;--cs:#4ade80;--csg:#16a34a1a;--csb:#4ade8040;--cw:#fbbf24;--cwg:#d977061a;--cwb:#fbbf2440;--cob:#121215;--chb:#121215eb;';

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

// 7b. Prune properties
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
    . '.btn,.status-badge,.bento-card-title,.field-label,.result-score-val{font-weight:700}'
    . '.lead,.nav-list a,.chip,.feature-card h2{font-weight:600}'
    . 'time,.mono,code{font-variant-numeric:tabular-nums}'
    . '.hero-kicker-pill,.audit-tag,.rescue-tag,.badge{text-transform:uppercase;font-weight:700}'
    . '.nav-list,.emergency-contacts,.rescue-steps,.rescue-banks,.rescue-evidence,.reasons,.steps--cards{list-style:none}'
    . '.hero-kicker-pill{display:inline-flex}';

$finalCss = $mergedCss . $typoRules;

$targetFile = $dir . '/app.min.css';
file_put_contents($targetFile, $finalCss);

$bytes = strlen($finalCss);
$kb = round($bytes / 1024, 2);
echo "Selesai: app.min.css dibuat ({$kb} KB, {$bytes} bytes)\n";
