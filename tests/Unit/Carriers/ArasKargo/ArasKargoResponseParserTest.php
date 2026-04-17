<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Carriers\ArasKargo;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Carriers\ArasKargo\ArasKargoResponseParser;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final class ArasKargoResponseParserTest extends TestCase
{
    #[Test]
    public function başarılı_gönderi_yanıtı_ayrıştırılır(): void
    {
        $parser = new ArasKargoResponseParser;

        $response = $parser->parseShipmentResponse([
            'ResultCode' => '0',
            'ResultMessage' => 'Başarılı',
            'TrackingNumber' => 'AR1234567890',
            'IntegrationCode' => 'REF123',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(Carrier::Aras, $response->carrier);
        $this->assertSame('AR1234567890', $response->trackingNumber);
    }

    #[Test]
    public function başarısız_yanıt_hata_koduyla_döner(): void
    {
        $parser = new ArasKargoResponseParser;

        $response = $parser->parseShipmentResponse([
            'ResultCode' => '100',
            'ResultMessage' => 'Geçersiz müşteri kodu',
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('100', $response->errorCode);
        $this->assertSame('Geçersiz müşteri kodu', $response->errorMessage);
    }

    #[Test]
    public function takip_yanıtı_hareket_olaylarını_içerir(): void
    {
        $parser = new ArasKargoResponseParser;

        $result = $parser->parseTrackingResponse([
            'ResultCode' => '0',
            'CurrentStatus' => 'DELIVERED',
            'ReceiverName' => 'Ayşe Demir',
            'DeliveredDate' => '2026-04-10 15:00:00',
            'Movements' => [
                [
                    'EventDate' => '2026-04-08 10:00:00',
                    'StatusCode' => 'PICKED_UP',
                    'Description' => 'Gönderi teslim alındı',
                    'UnitName' => 'İstanbul Şubesi',
                ],
                [
                    'EventDate' => '2026-04-10 15:00:00',
                    'StatusCode' => 'DELIVERED',
                    'Description' => 'Teslim edildi',
                    'UnitName' => 'Ankara Şubesi',
                    'ReceiverName' => 'Ayşe Demir',
                ],
            ],
        ], 'AR1234567890');

        $this->assertTrue($result->found);
        $this->assertTrue($result->isDelivered());
        $this->assertCount(2, $result->events);
        $this->assertSame('Ayşe Demir', $result->recipientName);
    }

    #[Test]
    public function durum_kodu_bilinmiyorsa_unknown_döner(): void
    {
        $parser = new ArasKargoResponseParser;

        $result = $parser->parseTrackingResponse([
            'ResultCode' => '0',
            'CurrentStatus' => 'TANIMSIZ_KOD',
        ], 'AR1234567890');

        $this->assertSame(ShipmentStatus::Unknown, $result->currentStatus);
    }
}
