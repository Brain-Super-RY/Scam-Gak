<?php

declare(strict_types=1);

/**
 * Tautan paginasi (HTML sudah di-escape). Parameter ?hal= dipakai; query lain dipertahankan.
 * @param array<string, string> $query
 */
function pagination(int $page, int $pages, string $base, array $query = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = static function (int $p, string $label, bool $current = false) use ($base, $query): string {
        $qs = http_build_query(array_filter($query + ['hal' => $p], static fn ($v) => $v !== '' && $v !== null));
        $attr = $current ? ' aria-current="page" class="is-current"' : '';
        return '<li><a href="' . e($base . '?' . $qs) . '"' . $attr . '>' . e($label) . '</a></li>';
    };

    $out = '<nav aria-label="Halaman" class="pagination"><ul>';
    if ($page > 1) {
        $out .= $link($page - 1, '‹ Sebelumnya');
    }
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    for ($i = $start; $i <= $end; $i++) {
        $out .= $link($i, (string) $i, $i === $page);
    }
    if ($page < $pages) {
        $out .= $link($page + 1, 'Berikutnya ›');
    }
    return $out . '</ul></nav>';
}
