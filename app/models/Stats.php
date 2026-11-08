<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Ringkasan untuk dasbor admin. */
final class Stats
{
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
