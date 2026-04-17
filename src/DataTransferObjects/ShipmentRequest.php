<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\PaymentType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\ValueObjects\Money;
use TrueCargo\ValueObjects\Package;
use TrueCargo\ValueObjects\Recipient;
use TrueCargo\ValueObjects\Sender;

final readonly class ShipmentRequest
{
    /**
     * @param  list<Package>  $packages
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public Sender $sender,
        public Recipient $recipient,
        public array $packages,
        public ServiceType $serviceType = ServiceType::Standard,
        public PaymentType $paymentType = PaymentType::SenderPays,
        public ?string $referenceNumber = null,
        public ?string $description = null,
        public ?Money $codAmount = null,
        public ?Money $insuranceAmount = null,
        public ?string $preferredDeliveryDate = null,
        public array $metadata = [],
    ) {
        if ($this->packages === []) {
            throw new \InvalidArgumentException('En az bir paket gereklidir.');
        }

        foreach ($this->packages as $package) {
            if (! $package instanceof Package) {
                throw new \InvalidArgumentException('Paketler Package örneği olmalıdır.');
            }
        }

        if ($this->paymentType === PaymentType::CashOnDelivery && $this->codAmount === null) {
            throw new \InvalidArgumentException('Kapıda ödeme için codAmount gereklidir.');
        }
    }

    public function totalWeight(): float
    {
        return array_sum(array_map(
            static fn (Package $p): float => $p->weight * $p->quantity,
            $this->packages,
        ));
    }

    public function totalDesi(): float
    {
        return round(array_sum(array_map(
            static fn (Package $p): float => $p->desi() * $p->quantity,
            $this->packages,
        )), 2);
    }

    public function totalBillableWeight(): float
    {
        return max($this->totalWeight(), $this->totalDesi());
    }

    public function totalPackageCount(): int
    {
        return array_sum(array_map(
            static fn (Package $p): int => $p->quantity,
            $this->packages,
        ));
    }
}
