<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final readonly class WebhookPayload
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public Carrier $carrier,
        public string $trackingNumber,
        public ShipmentStatus $status,
        public \DateTimeImmutable $receivedAt,
        public bool $signatureValid,
        public array $rawPayload = [],
        public ?string $rawSignature = null,
        public ?string $eventType = null,
    ) {
    }
}
