<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TrueCargo\Http\Controllers\WebhookController;
use TrueCargo\Http\Middleware\IpAllowlistMiddleware;

$prefix = (string) config('truecargo.webhook.prefix', 'truecargo/webhook');
/** @var array<int, string> $middleware */
$middleware = (array) config('truecargo.webhook.middleware', ['api']);

// IP allowlist otomatik eklenir — config boşsa middleware pass-through davranır.
$middleware[] = IpAllowlistMiddleware::class;

Route::middleware($middleware)
    ->prefix($prefix)
    ->group(function () {
        Route::match(['POST', 'PUT'], '/{carrier}', WebhookController::class)
            ->name('truecargo.webhook');
    });
