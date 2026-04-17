<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Decorators;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Decorators\RetryCarrier;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Exceptions\CarrierException;

final class RetryCarrierTest extends TestCase
{
    #[Test]
    public function createShipment_asla_retry_edilmez(): void
    {
        $inner = $this->createMock(CarrierInterface::class);
        $inner->expects($this->once())
            ->method('createShipment')
            ->willThrowException(new CarrierException('Ağ hatası'));

        $decorator = new RetryCarrier($inner, maxAttempts: 3, delayMs: 0);

        $this->expectException(CarrierException::class);
        $decorator->createShipment($this->createMock(ShipmentRequest::class));
    }

    #[Test]
    public function cancelShipment_asla_retry_edilmez(): void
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
    public function maxAttempts_1_den_az_olamaz(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RetryCarrier($this->createMock(CarrierInterface::class), maxAttempts: 0);
    }
}
