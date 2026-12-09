<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Carriers\YurticiKargo;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Carriers\YurticiKargo\YurticiKargoResponseParser;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final class YurticiKargoResponseParserTest extends TestCase
{
    #[Test]
    public function başarılı_gönderi_yanıtı_ayrıştırılır(): void
    {
        $parser = new YurticiKargoResponseParser;
        $raw = $this->loadFixture('create_success.json');

        $response = $parser->parseShipmentResponse($raw);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(Carrier::Yurtici, $response->carrier);
        $this->assertSame(ShipmentStatus::Created, $response->status);
        $this->assertSame('YK1234567890', $response->trackingNumber);
        $this->assertSame('REF123456', $response->carrierReferenceId);
    }

    #[Test]
    public function başarısız_gönderi_yanıtı_hata_kodu_ve_mesaj_ile_ayrıştırılır(): void
    {
        $parser = new YurticiKargoResponseParser;
        $raw = $this->loadFixture('create_failed.json');

        $response = $parser->parseShipmentResponse($raw);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(ShipmentStatus::Failed, $response->status);
        $this->assertSame('-1', $response->errorCode);
        $this->assertStringContainsString('adres', strtolower((string) $response->errorMessage));
    }

    #[Test]
    public function teslim_edilmiş_takip_sonucu_olay_listesi_içerir(): void
    {
        $parser = new YurticiKargoResponseParser;
        $raw = $this->loadFixture('tracking_delivered.json');

        $result = $parser->parseTrackingResponse($raw, 'YK1234567890');

        $this->assertTrue($result->found);
        $this->assertTrue($result->isDelivered());
        $this->assertSame('Ahmet Yılmaz', $result->recipientName);
        $this->assertCount(4, $result->events);

        $latest = $result->latestEvent();
        $this->assertNotNull($latest);
        $this->assertSame(ShipmentStatus::Delivered, $latest->status);
    }

    #[Test]
    public function boş_yanıt_başarılı_sayılmaz(): void
    {
        $parser = new YurticiKargoResponseParser;

        $response = $parser->parseShipmentResponse([]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(ShipmentStatus::Failed, $response->status);
        $this->assertSame('UNRECOGNIZED_RESPONSE', $response->errorCode);
        $this->assertNull($response->trackingNumber);
        $this->assertStringContainsString('sonuç kodu', (string) $response->errorMessage);
    }

    #[Test]
    public function sonuç_kodu_olmayan_anlamsız_yanıt_başarılı_sayılmaz(): void
    {
        $parser = new YurticiKargoResponseParser;

        $response = $parser->parseShipmentResponse(['html' => ['body' => 'Service Unavailable']]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('UNRECOGNIZED_RESPONSE', $response->errorCode);
    }

    #[Test]
    public function soap_fault_yanıtı_hata_olarak_ayrıştırılır(): void
    {
        $parser = new YurticiKargoResponseParser;

        $response = $parser->parseShipmentResponse([
            'Fault' => ['faultcode' => 'soap:Server', 'faultstring' => 'Kullanıcı doğrulanamadı'],
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(ShipmentStatus::Failed, $response->status);
        $this->assertSame('soap:Server', $response->errorCode);
        $this->assertStringContainsString('Kullanıcı doğrulanamadı', (string) $response->errorMessage);
    }

    #[Test]
    public function boş_iptal_yanıtı_başarılı_sayılmaz(): void
    {
        $parser = new YurticiKargoResponseParser;

        $response = $parser->parseCancelResponse([]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(ShipmentStatus::Failed, $response->status);
        $this->assertSame('UNRECOGNIZED_RESPONSE', $response->errorCode);
    }

    #[Test]
    public function boş_veya_fault_takip_yanıtı_bulunamadı_döner(): void
    {
        $parser = new YurticiKargoResponseParser;

        $this->assertFalse($parser->parseTrackingResponse([], 'YK1')->found);
        $this->assertFalse($parser->parseTrackingResponse(
            ['Fault' => ['faultstring' => 'Hata']],
            'YK1',
        )->found);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadFixture(string $name): array
    {
        $path = __DIR__.'/../../../Fixtures/YurticiKargo/'.$name;
        $content = file_get_contents($path);

        if ($content === false) {
            throw new \RuntimeException("Fixture yüklenemedi: {$path}");
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
