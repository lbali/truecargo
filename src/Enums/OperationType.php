<?php

declare(strict_types=1);

namespace TrueCargo\Enums;

enum OperationType: string
{
    case CreateShipment = 'create_shipment';
    case CancelShipment = 'cancel_shipment';
    case Track = 'track';
    case Rate = 'rate';

    public function isIdempotent(): bool
    {
        return match ($this) {
            self::Track, self::Rate => true,
            self::CreateShipment, self::CancelShipment => false,
        };
    }
}
