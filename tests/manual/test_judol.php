<?php
require __DIR__ . '/app/bootstrap.php';
use App\Helpers\Scoring;
use App\Models\RedFlag;

$cfg = config('app');
$rules = RedFlag::active() ?: config('rules');
$scoring = new Scoring($rules, $cfg['threshold_warn'], $cfg['threshold_danger']);

$samples = [
    'https://slotgacor88.vip',
    'Daftar situs slot gacor hari ini maxwin modal receh jp paus https://zeus88.com',
    'Link alternatif judol deposit dana tanpa potongan bonus new member 100%',
    'Bocoran RTP slot pragmatic play hari ini kakek zeus olympus mahjong ways scatter hitam pasti wd',
    'Situs judi online resmi slot88 agen taruhan bola sbobet terpercaya',
    'https://gacor-slot777.xyz/register',
    'Menang judi slot online langsung cair ke rekening dana gopay',
    'situs slot online terpercaya depo 10k',
];

foreach ($samples as $s) {
    $res = $scoring->analyze($s);
    echo "Sample: $s\n";
    echo "  Score: {$res['score']}/100, Level: {$res['level']}, Flags: " . count($res['flags']) . "\n";
    foreach ($res['flags'] as $f) {
        echo "    - [{$f['code']}] {$f['label']} (+{$f['weight']})\n";
    }
}
