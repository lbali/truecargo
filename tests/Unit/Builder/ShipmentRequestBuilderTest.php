<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Builder;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Builder\ShipmentRequestBuilder;
use TrueCargo\Enums\PaymentType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Exceptions\ValidationException;
use TrueCargo\ValueObjects\Address;
use TrueCargo\ValueObjects\Package;
use TrueCargo\ValueObjects\Recipient;
use TrueCargo\ValueObjects\Sender;

final class ShipmentRequestBuilderTest extends TestCase
{
    #[Test]
    public function builder_immutable_çalışır_her_method_clone_döner(): void
    {
        $base = ShipmentRequestBuilder::create();
        $withSender = $base->sender($this->sender());

        $this->assertNotSame($base, $withSender);
    }

    #[Test]
    public function tam_istek_oluşturulabilir(): void
    {
        $request = ShipmentRequestBuilder::create()
            ->sender($this->sender())
            ->recipient($this->recipient())
            ->package(new Package(weight: 2.5, width: 30, height: 20, depth: 15))
            ->serviceType(ServiceType::Express)
            ->paymentType(PaymentType::SenderPays)
            ->build();

        $this->assertSame(ServiceType::Express, $request->serviceType);
        $this->assertSame(PaymentType::SenderPays, $request->paymentType);
        $this->assertCount(1, $request->packages);
        $this->assertNotEmpty($request->referenceNumber);
    }

    #[Test]
    public function referans_numarası_yoksa_otomatik_üretilir(): void
    {
        $request = ShipmentRequestBuilder::create()
            ->sender($this->sender())
            ->recipient($this->recipient())
            ->package(new Package(weight: 1, width: 10, height: 10, depth: 10))
            ->build();

        $this->assertStringStartsWith('TC', (string) $request->referenceNumber);
        $this->assertGreaterThan(10, strlen((string) $request->referenceNumber));
    }

    #[Test]
    public function gönderici_yoksa_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        ShipmentRequestBuilder::create()
            ->recipient($this->recipient())
            ->package(new Package(weight: 1, width: 10, height: 10, depth: 10))
            ->build();
    }

    #[Test]
    public function paket_eklendiğinde_listeye_eklenir(): void
    {
        $request = ShipmentRequestBuilder::create()
            ->sender($this->sender())
            ->recipient($this->recipient())
            ->package(new Package(weight: 1, width: 10, height: 10, depth: 10))
            ->package(new Package(weight: 2, width: 20, height: 20, depth: 20))
            ->build();

        $this->assertCount(2, $request->packages);
        $this->assertSame(3.0, $request->totalWeight());
    }

    #[Test]
    public function cod_amount_çağrısı_ödeme_türünü_kapıda_ödemeye_çevirir(): void
    {
        $request = ShipmentRequestBuilder::create()
            ->sender($this->sender())
            ->recipient($this->recipient())
            ->package(new Package(weight: 1, width: 10, height: 10, depth: 10))
            ->codAmount(150.00)
            ->build();

        $this->assertSame(PaymentType::CashOnDelivery, $request->paymentType);
        $this->assertSame(15000, $request->codAmount?->toMinor());
    }

    private function sender(): Sender
    {
        return new Sender(
            name: 'Levent Bali',
            phone: '5551234567',
            address: new Address(
                line1: 'Maslak Mah. Büyükdere Cad. No:255',
                city: 'İstanbul',
                district: 'Sarıyer',
                postalCode: '34485',
            ),
        );
    }

    private function recipient(): Recipient
    {
        return new Recipient(
            name: 'Ahmet Yılmaz',
            phone: '5559876543',
            address: new Address(
                line1: 'Kızılay Mah. Atatürk Bulvarı No:12',
                city: 'Ankara',
                district: 'Çankaya',
                postalCode: '06420',
            ),
        );
    }
}
