<?php

declare(strict_types=1);

namespace TrueCargo\Events;

use TrueCargo\DataTransferObjects\ShipmentResponse;

final readonly class ShipmentCancelled
{
    public function __construct(
        public ShipmentResponse $response,
    ) {}
}
