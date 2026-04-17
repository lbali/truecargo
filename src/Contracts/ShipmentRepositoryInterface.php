<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

interface ShipmentRepositoryInterface
{
    public function persist(ShipmentResponse $response): void;

    public function findByTrackingNumber(string $trackingNumber): ?ShipmentResponse;

    public function updateStatus(string $trackingNumber, ShipmentStatus $status): void;

    /**
     * @return list<ShipmentResponse>
     */
    public function findByCarrier(Carrier $carrier, int $limit = 100): array;
}
