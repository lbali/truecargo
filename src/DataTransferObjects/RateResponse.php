<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ServiceType;
use TrueCargo\ValueObjects\Money;

final readonly class RateResponse
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public bool $success,
        public Carrier $carrier,
        public ServiceType $serviceType,
        public ?Money $price = null,
        public ?int $estimatedTransitDays = null,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
        public array $rawResponse = [],
    ) {
    }

    public function isSuccessful(): bool
    {
        return $this->success;
    }
}
