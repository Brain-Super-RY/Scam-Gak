<?php

declare(strict_types=1);

use App\Controllers\AssistantController;

if (!function_exists('assistant_index')) {
    function assistant_index(): void
    {
        (new AssistantController())->index();
    }
}

if (!function_exists('assistant_submit')) {
    function assistant_submit(): void
    {
        (new AssistantController())->submit();
    }
}
