<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Decorators;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Builder\ShipmentRequestBuilder;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Decorators\RetryCarrier;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Exceptions\CarrierException;
use TrueCargo\ValueObjects\Address;
use TrueCargo\ValueObjects\Package;
use TrueCargo\ValueObjects\Recipient;
use TrueCargo\ValueObjects\Sender;

final class RetryCarrierTest extends TestCase
{
    #[Test]
    public function create_shipment_asla_retry_edilmez(): void
    {
        $inner = $this->createMock(CarrierInterface::class);
        $inner->expects($this->once())
            ->method('createShipment')
            ->willThrowException(new CarrierException('Ağ hatası'));

        $decorator = new RetryCarrier($inner, maxAttempts: 3, delayMs: 0);

        $this->expectException(CarrierException::class);
        $decorator->createShipment($this->buildShipmentRequest());
    }

    #[Test]
    public function cancel_shipment_asla_retry_edilmez(): void
    {
        $inner = $this->createMock(CarrierInterface::class);
        $inner->expects($this->once())
            ->method('cancelShipment')
            ->willThrowException(new CarrierException('Ağ hatası'));

        $decorator = new RetryCarrier($inner, maxAttempts: 3, delayMs: 0);

        $this->expectException(CarrierException::class);
        $decorator->cancelShipment(new CancelRequest('YK123456'));
    }

    #[Test]
    public function track_idempotent_olduğu_için_retry_edilir(): void
    {
        $inner = $this->createMock(CarrierInterface::class);
        $inner->expects($this->exactly(3))
            ->method('track')
            ->willThrowException(new CarrierException('Geçici hata'));

        $decorator = new RetryCarrier($inner, maxAttempts: 3, delayMs: 0);

        $this->expectException(CarrierException::class);
        $decorator->track('YK1234567890');
    }

    #[Test]
    public function dört_yüzlü_istemci_hatası_retry_edilmez(): void
    {
        $inner = $this->createMock(CarrierInterface::class);
        $inner->expects($this->once())
            ->method('track')
            ->willThrowException(CarrierException::httpError('Test', 401, 'Yetkisiz'));

        $decorator = new RetryCarrier($inner, maxAttempts: 3, delayMs: 0);

        $this->expectException(CarrierException::class);
        $this->expectExceptionCode(401);
        $decorator->track('YK1234567890');
    }

    #[Test]
    public function sunucu_hatası_ve_429_retry_edilir(): void
    {
        foreach ([503, 429, 408] as $status) {
            $inner = $this->createMock(CarrierInterface::class);
            $inner->expects($this->exactly(2))
                ->method('track')
                ->willThrowException(CarrierException::httpError('Test', $status, 'Geçici'));

            $decorator = new RetryCarrier($inner, maxAttempts: 2, delayMs: 0);

            try {
                $decorator->track('YK1234567890');
                $this->fail('Exception bekleniyordu.');
            } catch (CarrierException $e) {
                $this->assertSame($status, $e->getCode());
            }
        }
    }

    #[Test]
    public function track_başarılı_deneme_sonrası_değer_döner(): void
    {
        $expected = new TrackingResult(
            found: true,
            carrier: Carrier::Yurtici,
            trackingNumber: 'YK1234567890',
            currentStatus: ShipmentStatus::Delivered,
        );

        $inner = $this->createMock(CarrierInterface::class);
        $inner->expects($this->exactly(2))
            ->method('track')
            ->willReturnOnConsecutiveCalls(
                $this->throwException(new CarrierException('Geçici')),
                $expected,
            );

        $decorator = new RetryCarrier($inner, maxAttempts: 3, delayMs: 0);

        $result = $decorator->track('YK1234567890');

        $this->assertSame($expected, $result);
    }

    #[Test]
    public function max_attempts_1_den_az_olamaz(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RetryCarrier($this->createMock(CarrierInterface::class), maxAttempts: 0);
    }

    private function buildShipmentRequest(): ShipmentRequest
    {
        $senderAddress = new Address(
            line1: 'Maslak Mah. Büyükdere Cad. No:255',
            city: 'İstanbul',
            district: 'Sarıyer',
            postalCode: '34485',
        );

        $recipientAddress = new Address(
            line1: 'Kızılay Mah. Atatürk Bulvarı No:12',
            city: 'Ankara',
            district: 'Çankaya',
            postalCode: '06420',
        );

        return ShipmentRequestBuilder::create()
            ->sender(new Sender(name: 'Levent Bali', phone: '5551234567', address: $senderAddress))
            ->recipient(new Recipient(name: 'Ahmet Yılmaz', phone: '5559876543', address: $recipientAddress))
            ->package(new Package(weight: 1.0, width: 10, height: 10, depth: 10))
            ->build();
    }
}
