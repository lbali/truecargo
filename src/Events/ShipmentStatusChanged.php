<?php

declare(strict_types=1);

namespace TrueCargo\Events;

use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final readonly class ShipmentStatusChanged
{
    public function __construct(
        public Carrier $carrier,
        public string $trackingNumber,
        public ShipmentStatus $previousStatus,
        public ShipmentStatus $newStatus,
        public \DateTimeImmutable $changedAt,
    ) {}
}
