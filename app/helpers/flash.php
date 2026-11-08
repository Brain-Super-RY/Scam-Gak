<?php

declare(strict_types=1);

/** Pesan sekali tampil. Tipe: error | ok | info */
function flash_set(string $type, string $message): void
{
    $_SESSION['flashes'][] = [$type, $message];
}

/** @return array<int, array{0:string,1:string}> */
function flash_pull(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}
