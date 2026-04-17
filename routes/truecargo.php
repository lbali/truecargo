<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use TrueCargo\Http\Controllers\WebhookController;

$prefix = (string) config('truecargo.webhook.prefix', 'truecargo/webhook');
$middleware = (array) config('truecargo.webhook.middleware', ['api']);

Route::middleware($middleware)
    ->prefix($prefix)
    ->group(function () {
        Route::match(['POST', 'PUT'], '/{carrier}', WebhookController::class)
            ->name('truecargo.webhook');
    });
