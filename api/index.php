<?php

declare(strict_types=1);

/**
 * Vercel Serverless PHP Entrypoint (vercel-php@0.8.0 / PHP 8.4).
 * Meneruskan seluruh permintaan web dinamis ke front controller asli `public/index.php`.
 */

$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/public/index.php';
require dirname(__DIR__) . '/public/index.php';
