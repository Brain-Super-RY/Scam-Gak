<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\LoginThrottle;

final class AssistantController
{
    /**
     * Menampilkan antarmuka asisten panduan darurat atau mengembalikan payload JSON.
     */
    public function index(): void
    {
        $isJson = (isset($_GET['format']) && $_GET['format'] === 'json')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        $hasExplicitNode = isset($_GET['node']) && is_string($_GET['node']) && trim($_GET['node']) !== '';

        if ($hasExplicitNode) {
            $requestedNode = trim((string) $_GET['node']);
            $node = assistant_resolve_node($requestedNode);
            $_SESSION['assistant_current_node'] = (string) ($node['id'] ?? $requestedNode);
            $_SESSION['assistant_current_node_data'] = $node;

            // Jika riwayat percakapan sudah ada dan pengguna beralih ke simpul baru via parameter URL
            if (!empty($_SESSION['assistant_history']) && is_array($_SESSION['assistant_history']) && $requestedNode !== 'root') {
                $lastTurn = end($_SESSION['assistant_history']);
                $lastNodeId = (string) ($lastTurn['to_node'] ?? $lastTurn['node_id'] ?? '');
                if ($lastNodeId !== $requestedNode) {
                    $label = assistant_option_label($lastNodeId, $requestedNode);
                    $_SESSION['assistant_history'][] = [
                        'user_choice'  => $label,
                        'user_text'    => $label,
                        'node_id'      => $requestedNode,
                        'from_node'    => $lastNodeId,
                        'to_node'      => $requestedNode,
                        'bot_messages' => $node['bot_messages'] ?? [],
                        'action_card'  => $node['action_card'] ?? null,
                        'steps'        => $node['steps'] ?? null,
                        'entities'     => null,
                        'created_at'   => time(),
                    ];
                }
            }
        } else {
            // Navigasi umum (mis. klik menu navbar Pusat Darurat /asisten tanpa ?node=).
            // Pertahankan riwayat percakapan dan posisi simpul aktif selama pengguna belum keluar dari website/menutup sesi.
            $hasHistory = !empty($_SESSION['assistant_history']) && is_array($_SESSION['assistant_history']);
            if ($hasHistory) {
                if (!empty($_SESSION['assistant_current_node_data']) && is_array($_SESSION['assistant_current_node_data'])) {
                    $node = $_SESSION['assistant_current_node_data'];
                } elseif (!empty($_SESSION['assistant_current_node']) && is_string($_SESSION['assistant_current_node'])) {
                    $node = assistant_resolve_node($_SESSION['assistant_current_node']);
                } else {
                    $lastTurn = end($_SESSION['assistant_history']);
                    $lastNodeId = (string) ($lastTurn['to_node'] ?? $lastTurn['node_id'] ?? 'root');
                    $node = assistant_resolve_node($lastNodeId);
                }
                $_SESSION['assistant_current_node'] = (string) ($node['id'] ?? $node['node_id'] ?? 'root');
            } else {
                $node = assistant_resolve_node('root');
                $_SESSION['assistant_current_node'] = 'root';
                $_SESSION['assistant_current_node_data'] = $node;
            }
        }

        if ($isJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => true,
                'node'    => $node,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $history = isset($_SESSION['assistant_history']) && is_array($_SESSION['assistant_history'])
            ? $_SESSION['assistant_history']
            : [];

        View::render('assistant', [
            'title'   => 'Asisten Panduan Darurat',
            'node'    => $node,
            'history' => $history,
        ]);
    }

    /**
     * Memproses transisi langkah atau pesan teks bebas pada panduan darurat.
     * Mendukung submission form No-JS (PRG 303 Redirect) dan AJAX/Fetch JSON content negotiation.
     */
    public function submit(): void
    {
        $isJson = (isset($_GET['format']) && $_GET['format'] === 'json')
            || (isset($_POST['format']) && $_POST['format'] === 'json')
            || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if (!verify_csrf()) {
            if ($isJson) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => 'Token CSRF tidak valid atau sesi telah kedaluwarsa.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
            flash_set('error', 'Sesi telah kedaluwarsa atau token tidak valid.');
            View::redirect('/asisten?error=csrf');
        }

        if (LoginThrottle::checkRateLimit('assistant', 40)) {
            if ($isJson) {
                http_response_code(429);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error'   => 'Terlalu banyak permintaan dalam satu menit. Silakan tunggu sebentar.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
            flash_set('error', 'Terlalu banyak permintaan dalam satu menit. Silakan tunggu sebentar.');
            View::redirect('/asisten?error=rate_limit');
        }

        if (isset($_POST['action']) && $_POST['action'] === 'reset') {
            unset($_SESSION['assistant_history'], $_SESSION['assistant_current_node'], $_SESSION['assistant_current_node_data']);
            if ($isJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'message' => 'Riwayat percakapan berhasil dibersihkan.',
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }
            View::redirect('/asisten');
        }

        $currentNode = isset($_POST['current_node']) && is_string($_POST['current_node']) && trim($_POST['current_node']) !== ''
            ? trim($_POST['current_node'])
            : (isset($_SESSION['assistant_current_node']) && is_string($_SESSION['assistant_current_node'])
                ? $_SESSION['assistant_current_node']
                : 'root');

        $rawUserMessage = isset($_POST['user_message']) && is_string($_POST['user_message'])
            ? trim($_POST['user_message'])
            : '';

        // 1. Penanganan Input Pesan Teks Bebas (Hybrid Intent & Entity Routing)
        if ($rawUserMessage !== '') {
            $processed = assistant_process_user_message($rawUserMessage, $currentNode);
            $targetNodeId = (string) ($processed['node_id'] ?? $processed['id'] ?? $currentNode);
            $_SESSION['assistant_current_node'] = $targetNodeId;
            $_SESSION['assistant_current_node_data'] = $processed;

            if (!isset($_SESSION['assistant_history']) || !is_array($_SESSION['assistant_history'])) {
                $_SESSION['assistant_history'] = [];
            }

            $turn = [
                'user_choice'     => $rawUserMessage,
                'user_text'       => $rawUserMessage,
                'node_id'         => $targetNodeId,
                'from_node'       => $currentNode,
                'to_node'         => $targetNodeId,
                'bot_messages'    => $processed['bot_messages'] ?? [],
                'action_card'     => $processed['action_card'] ?? null,
                'steps'           => $processed['steps'] ?? null,
                'entities'        => $processed['entities'] ?? null,
                'ai_takeover'     => !empty($processed['ai_takeover']),
                'takeover_reason' => $processed['takeover_reason'] ?? null,
                'created_at'      => time(),
            ];

            $_SESSION['assistant_history'][] = $turn;

            if ($isJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'node'    => $processed,
                    'turn'    => $turn,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            View::redirect('/asisten?node=' . urlencode($targetNodeId));
        }

        // 2. Penanganan Navigasi Pilihan Cepat (Button-based Transition Fallback)
        $nextNode = isset($_POST['next_node']) && is_string($_POST['next_node'])
            ? trim($_POST['next_node'])
            : 'root';

        if (isset($_POST['next_node']) && assistant_validate_transition($currentNode, $nextNode)) {
            if (!isset($_SESSION['assistant_history']) || !is_array($_SESSION['assistant_history'])) {
                $_SESSION['assistant_history'] = [];
            }
            $label = assistant_option_label($currentNode, $nextNode);
            $targetNode = assistant_resolve_node($nextNode);
            $_SESSION['assistant_current_node'] = (string) ($targetNode['id'] ?? $nextNode);
            $_SESSION['assistant_current_node_data'] = $targetNode;

            $turn = [
                'user_choice'  => $label,
                'user_text'    => $label,
                'node_id'      => $nextNode,
                'from_node'    => $currentNode,
                'to_node'      => $nextNode,
                'bot_messages' => $targetNode['bot_messages'] ?? [],
                'action_card'  => $targetNode['action_card'] ?? null,
                'steps'        => $targetNode['steps'] ?? null,
                'entities'     => null,
                'created_at'   => time(),
            ];

            $_SESSION['assistant_history'][] = $turn;

            if ($isJson) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => true,
                    'node'    => $targetNode,
                    'turn'    => $turn,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                exit;
            }

            View::redirect('/asisten?node=' . urlencode($nextNode));
        }

        if ($isJson) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error'   => 'Permintaan tidak valid atau transisi tidak sah.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }

        View::redirect('/asisten?node=' . urlencode($currentNode));
    }
}
