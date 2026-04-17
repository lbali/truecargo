<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\RateRequest;
use TrueCargo\DataTransferObjects\RateResponse;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ServiceType;

interface CarrierInterface
{
    public function carrier(): Carrier;

    public function createShipment(ShipmentRequest $request): ShipmentResponse;

    public function cancelShipment(CancelRequest $request): ShipmentResponse;

    public function track(string $trackingNumber): TrackingResult;

    public function getRate(RateRequest $request): RateResponse;

    public function supportsServiceType(ServiceType $type): bool;
}
