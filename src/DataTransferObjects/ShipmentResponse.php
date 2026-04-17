<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\ValueObjects\Money;

final readonly class ShipmentResponse
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public bool $success,
        public Carrier $carrier,
        public ShipmentStatus $status,
        public ?string $trackingNumber = null,
        public ?string $carrierReferenceId = null,
        public ?string $barcode = null,
        public ?string $labelUrl = null,
        public ?Money $shippingCost = null,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
        public array $rawResponse = [],
    ) {
    }

    public function isSuccessful(): bool
    {
        return $this->success;
    }

    public function isFailed(): bool
    {
        return ! $this->success;
    }
}
