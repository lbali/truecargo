<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Carriers\PttKargo;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Carriers\PttKargo\PttKargoResponseParser;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final class PttKargoResponseParserTest extends TestCase
{
    #[Test]
    public function başarılı_gönderi_yanıtı_ayrıştırılır(): void
    {
        $parser = new PttKargoResponseParser;

        $response = $parser->parseShipmentResponse([
            'ResultCode' => '0',
            'ShipmentNo' => 'PT123',
            'ReferenceNo' => 'REF1',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(Carrier::Ptt, $response->carrier);
        $this->assertSame('PT123', $response->trackingNumber);
    }

    #[Test]
    public function boş_yanıt_başarılı_sayılmaz(): void
    {
        $parser = new PttKargoResponseParser;

        $response = $parser->parseShipmentResponse([]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(ShipmentStatus::Failed, $response->status);
        $this->assertSame('UNRECOGNIZED_RESPONSE', $response->errorCode);
        $this->assertNull($response->trackingNumber);
    }

    #[Test]
    public function soap_fault_yanıtı_hata_olarak_ayrıştırılır(): void
    {
        $parser = new PttKargoResponseParser;

        $response = $parser->parseShipmentResponse([
            'Body' => ['Fault' => ['faultcode' => 'soap:Client', 'faultstring' => 'Yetkisiz erişim']],
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('soap:Client', $response->errorCode);
        $this->assertStringContainsString('Yetkisiz erişim', (string) $response->errorMessage);
    }

    #[Test]
    public function anlamsız_iptal_yanıtı_başarılı_sayılmaz(): void
    {
        $parser = new PttKargoResponseParser;

        $response = $parser->parseCancelResponse(['foo' => 'bar']);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(ShipmentStatus::Failed, $response->status);
        $this->assertSame('UNRECOGNIZED_RESPONSE', $response->errorCode);
    }
}
