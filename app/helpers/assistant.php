<?php

declare(strict_types=1);

/**
 * Helper Pohon Keputusan & Orkestrasi Asisten Panduan Darurat Scam Gak?
 *
 * Menyediakan fungsi resolusi node, validasi transisi antar-langkah,
 * akses data pohon keputusan statis, serta wrapper prosedural menuju
 * mesin NLU hibrida \App\Helpers\AssistantEngine.
 */

require_once __DIR__ . '/AssistantTakeoverEngine.php';
require_once __DIR__ . '/AssistantEngine.php';

if (!function_exists('assistant_tree')) {
    /**
     * Mengembalikan seluruh struktur pohon keputusan asisten darurat.
     * Konfigurasi di-cache secara statis dalam memori saat pemanggilan pertama.
     *
     * @return array<string, array{
     *     id: string,
     *     title: string,
     *     badge?: string,
     *     bot_messages: list<string>,
     *     action_card?: array{
     *         title: string,
     *         contacts: list<array{label: string, value: string, href: string, type: string}>,
     *         note?: string
     *     },
     *     steps?: list<string>,
     *     options: list<array{id: string, label: string, desc?: string, icon: string, next: string}>
     * }>
     */
    function assistant_tree(): array
    {
        static $tree = null;
        if ($tree === null) {
            $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
            $configFile = $basePath . '/config/assistant_tree.php';
            if (!is_file($configFile)) {
                throw new RuntimeException("Berkas konfigurasi pohon keputusan asisten tidak ditemukan: {$configFile}");
            }
            /** @var array<string, array> $loaded */
            $loaded = require $configFile;
            $tree = $loaded;
        }
        return $tree;
    }
}

if (!function_exists('assistant_node')) {
    /**
     * Mengambil node keputusan tertentu berdasarkan ID.
     * Mengembalikan null jika node tidak ditemukan.
     *
     * @param string $id
     * @return array<string, mixed>|null
     */
    function assistant_node(string $id): ?array
    {
        $id = trim($id);
        if ($id === '') {
            return null;
        }
        $tree = assistant_tree();
        if (!isset($tree[$id])) {
            return null;
        }
        $node = $tree[$id];
        $canonicalId = (string) ($node['id'] ?? $id);
        $node['id'] = $canonicalId;
        $node['node_id'] = $canonicalId;
        return $node;
    }
}

if (!function_exists('assistant_validate_transition')) {
    /**
     * Memvalidasi apakah transisi dari node asal ($fromId) menuju node tujuan ($toId) sah.
     *
     * Aturan transisi:
     * 1. Transisi kembali ke node 'root' (menu utama) SELALU sah dari node mana pun.
     * 2. Transisi ke node lain hanya sah jika $toId tercantum dalam daftar 'options' node $fromId.
     * 3. Jika $fromId tidak ditemukan atau kosong, transisi dinyatakan tidak sah (kecuali menuju 'root').
     *
     * @param string $fromId ID node saat ini
     * @param string $toId   ID node tujuan yang diminta
     * @return bool
     */
    function assistant_validate_transition(string $fromId, string $toId): bool
    {
        $fromId = trim($fromId);
        $toId = trim($toId);

        if ($toId === '') {
            return false;
        }

        // Kembali ke menu utama selalu diizinkan
        if ($toId === 'root') {
            return true;
        }

        if ($fromId === '') {
            return false;
        }

        $sourceNode = assistant_node($fromId);
        if ($sourceNode === null || !isset($sourceNode['options']) || !is_array($sourceNode['options'])) {
            return false;
        }

        foreach ($sourceNode['options'] as $option) {
            if (isset($option['next']) && $option['next'] === $toId) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('assistant_resolve_node')) {
    /**
     * Mengembalikan node keputusan yang diminta, atau fallback aman ke node 'root'
     * jika ID yang diminta tidak valid atau tidak terdaftar.
     * Menyertakan kunci 'id' sekaligus 'node_id' agar skema data 100% seragam.
     *
     * @param string $requestedId
     * @return array<string, mixed>
     */
    function assistant_resolve_node(string $requestedId): array
    {
        $node = assistant_node($requestedId);
        if ($node !== null) {
            return $node;
        }

        $root = assistant_node('root');
        if ($root !== null) {
            return $root;
        }

        throw new RuntimeException('Node utama (root) pohon asisten tidak terkonfigurasi.');
    }
}

if (!function_exists('assistant_option_label')) {
    /**
     * Mendapatkan label tombol opsi untuk transisi dari $fromId ke $toId.
     * Berguna untuk pencatatan riwayat percakapan pengguna.
     *
     * @param string $fromId
     * @param string $toId
     * @return string
     */
    function assistant_option_label(string $fromId, string $toId): string
    {
        $node = assistant_node($fromId);
        if ($node !== null && isset($node['options']) && is_array($node['options'])) {
            foreach ($node['options'] as $option) {
                if (isset($option['next']) && $option['next'] === $toId) {
                    return (string) ($option['label'] ?? $toId);
                }
            }
        }

        if ($toId === 'root') {
            return 'Kembali ke Menu Utama';
        }

        return $toId;
    }
}

if (!function_exists('assistant_format_message')) {
    /**
     * Memformat teks pesan asisten secara aman (XSS-safe).
     * Melakukan HTML escaping (e()) terlebih dahulu, lalu mengganti format markdown **teks** menjadi <strong>teks</strong>.
     *
     * @param string $msg
     * @return string
     */
    function assistant_format_message(string $msg): string
    {
        $escaped = e($msg);
        return (string) preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $escaped);
    }
}

if (!function_exists('assistant_process_user_message')) {
    /**
     * Memproses pesan teks bebas dari pengguna di antarmuka Asisten Darurat (Hybrid Engine).
     * Mendelegasikan pemrosesan ke \App\Helpers\AssistantEngine::processUserMessage().
     *
     * @param string $rawText
     * @param string $currentNode
     * @return array<string, mixed>
     */
    function assistant_process_user_message(string $rawText, string $currentNode = 'root'): array
    {
        return \App\Helpers\AssistantEngine::processUserMessage($rawText, $currentNode);
    }
}
