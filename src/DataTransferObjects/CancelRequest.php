<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

final readonly class CancelRequest
{
    public function __construct(
        public string $trackingNumber,
        public ?string $reason = null,
        public ?string $carrierReferenceId = null,
    ) {
        if (trim($this->trackingNumber) === '') {
            throw new \InvalidArgumentException('İptal için takip numarası gereklidir.');
        }
    }
}
