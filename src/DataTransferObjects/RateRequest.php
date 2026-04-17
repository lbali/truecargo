<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\PaymentType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\ValueObjects\Address;
use TrueCargo\ValueObjects\Package;

final readonly class RateRequest
{
    /**
     * @param  list<Package>  $packages
     */
    public function __construct(
        public Address $originAddress,
        public Address $destinationAddress,
        public array $packages,
        public ServiceType $serviceType = ServiceType::Standard,
        public PaymentType $paymentType = PaymentType::SenderPays,
    ) {
        if ($this->packages === []) {
            throw new \InvalidArgumentException('En az bir paket gereklidir.');
        }

        foreach ($this->packages as $package) {
            if (! $package instanceof Package) {
                throw new \InvalidArgumentException('Paketler Package örneği olmalıdır.');
            }
        }
    }
}
