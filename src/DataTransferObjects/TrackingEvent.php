<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\ShipmentStatus;

final readonly class TrackingEvent
{
    public function __construct(
        public \DateTimeImmutable $occurredAt,
        public ShipmentStatus $status,
        public string $description,
        public ?string $location = null,
        public ?string $signee = null,
    ) {
    }
}
