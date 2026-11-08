<?php

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">' . \App\Helpers\BotShield::field();
}

function bot_field(): string
{
    return \App\Helpers\BotShield::field();
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function verify_csrf(?string $token = null): bool
{
    $tokenToCheck = $token ?? (isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : null);
    return csrf_valid($tokenToCheck);
}
