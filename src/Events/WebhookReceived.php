<?php

declare(strict_types=1);

namespace TrueCargo\Events;

use TrueCargo\DataTransferObjects\WebhookPayload;

final readonly class WebhookReceived
{
    public function __construct(
        public WebhookPayload $payload,
    ) {}
}
