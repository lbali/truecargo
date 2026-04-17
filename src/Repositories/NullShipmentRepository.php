<?php

declare(strict_types=1);

namespace TrueCargo\Repositories;

use TrueCargo\Contracts\ShipmentRepositoryInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

/**
 * Null Object kalıbı.
 *
 * Eloquent / veritabanı mevcut olmadığında veya gönderi kalıcılığı kapalıyken
 * koşulsuz çalışır. Hiçbir istisna fırlatmaz, hiçbir şey yazmaz.
 */
final class NullShipmentRepository implements ShipmentRepositoryInterface
{
    public function persist(ShipmentResponse $response): void
    {
        // intentionally empty
    }

    public function findByTrackingNumber(string $trackingNumber): ?ShipmentResponse
    {
        return null;
    }

    public function updateStatus(string $trackingNumber, ShipmentStatus $status): void
    {
        // intentionally empty
    }

    public function findByCarrier(Carrier $carrier, int $limit = 100): array
    {
        return [];
    }
}
