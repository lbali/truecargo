<?php

declare(strict_types=1);

namespace TrueCargo\Events;

use TrueCargo\DataTransferObjects\TrackingResult;

final readonly class ShipmentDelivered
{
    public function __construct(
        public TrackingResult $tracking,
    ) {}
}
