<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Ringkasan untuk dasbor admin. */
final class Stats
{
    /**
     * Ringkasan metrik publik yang ringan untuk kartu telemetri beranda.
     *
     * @return array{checks_total:int, dataset_total:int, rules_active:int, sus_count:int}
     */
    public static function publicSummary(): array
    {
        $fallback = [
            'checks_total'  => 0,
            'dataset_total' => 1343,
            'rules_active'  => 20,
            'sus_count'     => 0,
        ];

        if (!config('app')['db_enabled']) {
            return $fallback;
        }

        $cacheFile = function_exists('storage_dir') ? storage_dir('public_stats.json') : null;
        if ($cacheFile !== null && is_file($cacheFile)) {
            $mtime = @filemtime($cacheFile);
            if ($mtime !== false && (time() - $mtime) < 300) {
                $cached = json_decode((string) @file_get_contents($cacheFile), true);
                if (is_array($cached) && isset($cached['dataset_total'], $cached['rules_active'])) {
                    return [
                        'checks_total'  => (int) ($cached['checks_total'] ?? 0),
                        'dataset_total' => (int) ($cached['dataset_total'] ?? $fallback['dataset_total']),
                        'rules_active'  => (int) ($cached['rules_active'] ?? $fallback['rules_active']),
                        'sus_count'     => (int) ($cached['sus_count'] ?? 0),
                    ];
                }
            }
        }

        try {
            $pdo = Database::connection();
            $row = $pdo->query(
                'SELECT
                    (SELECT COUNT(*) FROM checks) AS checks_total,
                    (SELECT COUNT(*) FROM dataset_samples) AS dataset_total,
                    (SELECT COUNT(*) FROM red_flags WHERE is_active = 1) AS rules_active,
                    (SELECT COUNT(*) FROM sus_responses) AS sus_count'
            )->fetch() ?: [];

            $result = [
                'checks_total'  => (int) ($row['checks_total'] ?? 0),
                'dataset_total' => ($d = (int) ($row['dataset_total'] ?? 0)) > 0 ? $d : $fallback['dataset_total'],
                'rules_active'  => ($r = (int) ($row['rules_active'] ?? 0)) > 0 ? $r : $fallback['rules_active'],
                'sus_count'     => (int) ($row['sus_count'] ?? 0),
            ];

            if ($cacheFile !== null) {
                @file_put_contents($cacheFile, json_encode($result));
            }

            return $result;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /** @return array<string, mixed> */
    public static function overview(): array
    {
        $pdo = Database::connection();
        $isPg = Database::isPgsql();

        $curDateExpr = $isPg ? 'CURRENT_DATE' : 'CURDATE()';
        $intervalExpr = $isPg ? "(CURRENT_TIMESTAMP - INTERVAL '7 DAY')" : "(NOW() - INTERVAL 7 DAY)";

        $checkRow = $pdo->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN created_at >= {$curDateExpr} THEN 1 ELSE 0 END), 0) AS today,
                COALESCE(SUM(CASE WHEN created_at >= {$intervalExpr} THEN 1 ELSE 0 END), 0) AS d7,
                COALESCE(SUM(CASE WHEN level = 'low' THEN 1 ELSE 0 END), 0) AS lv_low,
                COALESCE(SUM(CASE WHEN level = 'medium' THEN 1 ELSE 0 END), 0) AS lv_medium,
                COALESCE(SUM(CASE WHEN level = 'high' THEN 1 ELSE 0 END), 0) AS lv_high
             FROM checks"
        )->fetch() ?: [];

        $levels = [
            'low'    => (int) ($checkRow['lv_low'] ?? 0),
            'medium' => (int) ($checkRow['lv_medium'] ?? 0),
            'high'   => (int) ($checkRow['lv_high'] ?? 0),
        ];

        $dataset = ['scam' => 0, 'bukan_scam' => 0];
        foreach ($pdo->query('SELECT label, COUNT(*) AS n FROM dataset_samples GROUP BY label')->fetchAll() as $r) {
            $dataset[$r['label']] = (int) $r['n'];
        }

        $rfRow = $pdo->query('SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active FROM red_flags')->fetch() ?: [];
        $fbRow = $pdo->query('SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN helpful = 1 THEN 1 ELSE 0 END), 0) AS yes_cnt FROM feedback')->fetch() ?: [];
        $susRow = $pdo->query('SELECT COUNT(*) AS n, AVG(sus_score) AS mean_score FROM sus_responses')->fetch()
            ?: ['n' => 0, 'mean_score' => null];
        $usersCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

        return [
            'checks_total'  => (int) ($checkRow['total'] ?? 0),
            'checks_today'  => (int) ($checkRow['today'] ?? 0),
            'checks_7d'     => (int) ($checkRow['d7'] ?? 0),
            'users'         => $usersCount,
            'rules_active'  => (int) ($rfRow['active'] ?? 0),
            'rules_total'   => (int) ($rfRow['total'] ?? 0),
            'feedback_yes'  => (int) ($fbRow['yes_cnt'] ?? 0),
            'feedback_all'  => (int) ($fbRow['total'] ?? 0),
            'sus_count'     => (int) $susRow['n'],
            'sus_mean'      => $susRow['mean_score'] !== null ? round((float) $susRow['mean_score'], 2) : null,
            'levels'        => $levels,
            'dataset'       => $dataset,
            'top_flags'     => $pdo->query(
                'SELECT rf.label, COUNT(*) AS hits FROM check_flags cf
                 JOIN red_flags rf ON rf.id = cf.red_flag_id GROUP BY rf.id ORDER BY hits DESC LIMIT 8'
            )->fetchAll(),
        ];
    }
}
