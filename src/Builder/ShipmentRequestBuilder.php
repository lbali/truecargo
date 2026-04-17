<?php

declare(strict_types=1);

namespace TrueCargo\Builder;

use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\Enums\Currency;
use TrueCargo\Enums\PaymentType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Exceptions\ValidationException;
use TrueCargo\Validation\ValidationPipeline;
use TrueCargo\ValueObjects\Money;
use TrueCargo\ValueObjects\Package;
use TrueCargo\ValueObjects\Recipient;
use TrueCargo\ValueObjects\Sender;

final class ShipmentRequestBuilder
{
    private ?Sender $sender = null;

    private ?Recipient $recipient = null;

    /** @var list<Package> */
    private array $packages = [];

    private ServiceType $serviceType = ServiceType::Standard;

    private PaymentType $paymentType = PaymentType::SenderPays;

    private ?string $referenceNumber = null;

    private ?string $description = null;

    private ?Money $codAmount = null;

    private ?Money $insuranceAmount = null;

    private ?string $preferredDeliveryDate = null;

    /** @var array<string, mixed> */
    private array $metadata = [];

    private function __construct() {}

    public static function create(): self
    {
        return new self();
    }

    public function sender(Sender $sender): self
    {
        $clone = clone $this;
        $clone->sender = $sender;

        return $clone;
    }

    public function recipient(Recipient $recipient): self
    {
        $clone = clone $this;
        $clone->recipient = $recipient;

        return $clone;
    }

    public function package(Package $package): self
    {
        $clone = clone $this;
        $clone->packages = [...$this->packages, $package];

        return $clone;
    }

    /**
     * @param  list<Package>  $packages
     */
    public function packages(array $packages): self
    {
        $clone = clone $this;
        $clone->packages = array_values($packages);

        return $clone;
    }

    public function serviceType(ServiceType $type): self
    {
        $clone = clone $this;
        $clone->serviceType = $type;

        return $clone;
    }

    public function paymentType(PaymentType $type): self
    {
        $clone = clone $this;
        $clone->paymentType = $type;

        return $clone;
    }

    public function referenceNumber(string $referenceNumber): self
    {
        $clone = clone $this;
        $clone->referenceNumber = $referenceNumber;

        return $clone;
    }

    public function description(string $description): self
    {
        $clone = clone $this;
        $clone->description = $description;

        return $clone;
    }

    public function codAmount(Money|float|int $amount, Currency $currency = Currency::TRY): self
    {
        $clone = clone $this;
        $clone->codAmount = $amount instanceof Money
            ? $amount
            : Money::fromDecimal((float) $amount, $currency);
        $clone->paymentType = PaymentType::CashOnDelivery;

        return $clone;
    }

    public function insurance(Money|float|int $amount, Currency $currency = Currency::TRY): self
    {
        $clone = clone $this;
        $clone->insuranceAmount = $amount instanceof Money
            ? $amount
            : Money::fromDecimal((float) $amount, $currency);

        return $clone;
    }

    public function preferredDeliveryDate(string $date): self
    {
        $clone = clone $this;
        $clone->preferredDeliveryDate = $date;

        return $clone;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function metadata(array $data): self
    {
        $clone = clone $this;
        $clone->metadata = $data;

        return $clone;
    }

    public function build(): ShipmentRequest
    {
        ValidationPipeline::default()->validate([
            'sender' => $this->sender,
            'recipient' => $this->recipient,
            'packages' => $this->packages,
            'serviceType' => $this->serviceType,
        ]);

        if ($this->sender === null) {
            throw ValidationException::withErrors(['sender' => ['Gönderici gereklidir.']]);
        }

        if ($this->recipient === null) {
            throw ValidationException::withErrors(['recipient' => ['Alıcı gereklidir.']]);
        }

        $referenceNumber = $this->referenceNumber ?? self::generateReferenceNumber();

        return new ShipmentRequest(
            sender: $this->sender,
            recipient: $this->recipient,
            packages: $this->packages,
            serviceType: $this->serviceType,
            paymentType: $this->paymentType,
            referenceNumber: $referenceNumber,
            description: $this->description,
            codAmount: $this->codAmount,
            insuranceAmount: $this->insuranceAmount,
            preferredDeliveryDate: $this->preferredDeliveryDate,
            metadata: $this->metadata,
        );
    }

    private static function generateReferenceNumber(): string
    {
        return 'TC'.date('Ymd').strtoupper(bin2hex(random_bytes(6)));
    }
}
