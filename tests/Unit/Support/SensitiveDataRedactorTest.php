<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Support\SensitiveDataRedactor;

final class SensitiveDataRedactorTest extends TestCase
{
    #[Test]
    public function api_key_maskelenir(): void
    {
        $result = SensitiveDataRedactor::redact([
            'api_key' => 'ak_1234567890abcdef',
            'endpoint' => 'https://example.com',
        ]);

        $this->assertNotSame('ak_1234567890abcdef', $result['api_key']);
        $this->assertStringContainsString('*', (string) $result['api_key']);
        $this->assertSame('https://example.com', $result['endpoint']);
    }

    #[Test]
    public function iç_içe_diziler_özyinelemeli_maskelenir(): void
    {
        $result = SensitiveDataRedactor::redact([
            'recipient' => [
                'name' => 'Ahmet',
                'phone' => '5551234567',
                'email' => 'ahmet@example.com',
            ],
        ]);

        $this->assertIsArray($result['recipient']);
        /** @var array<string, mixed> $recipient */
        $recipient = $result['recipient'];
        $this->assertSame('Ahmet', $recipient['name']);
        $this->assertStringContainsString('*', (string) $recipient['phone']);
        $this->assertStringContainsString('*', (string) $recipient['email']);
    }

    #[Test]
    public function tc_kimlik_maskelenir(): void
    {
        $result = SensitiveDataRedactor::redact(['tc_kimlik' => '12345678901']);

        $this->assertStringContainsString('*', (string) $result['tc_kimlik']);
        $this->assertNotSame('12345678901', $result['tc_kimlik']);
    }

    #[Test]
    public function hassas_olmayan_alanlar_korunur(): void
    {
        $result = SensitiveDataRedactor::redact([
            'tracking_number' => 'YK1234567890',
            'status' => 'delivered',
        ]);

        $this->assertSame('YK1234567890', $result['tracking_number']);
        $this->assertSame('delivered', $result['status']);
    }

    #[Test]
    public function metin_içindeki_xml_json_ve_form_kimlikleri_maskelenir(): void
    {
        $text = 'Yurtiçi Kargo HTTP 500 ile yanıt verdi: <wsUserName>firma</wsUserName>'
            .'<wsPassword>CokGizliSifre123</wsPassword> {"apiKey":"ak_live_abcdef123456",'
            .'"receiverPhone1":"05551234567"} password=duzMetinSifre&x=1 '
            .'Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.payload.sig ahmet.yilmaz@example.com';

        $redacted = SensitiveDataRedactor::redactString($text);

        foreach (['CokGizliSifre123', 'ak_live_abcdef123456', '05551234567', 'duzMetinSifre',
            'eyJhbGciOiJIUzI1NiJ9.payload.sig', 'ahmet.yilmaz@example.com'] as $secret) {
            $this->assertStringNotContainsString($secret, $redacted);
        }

        $this->assertStringContainsString('<wsUserName>firma</wsUserName>', $redacted);
        $this->assertStringContainsString('HTTP 500', $redacted);
    }

    #[Test]
    public function hassas_veri_olmayan_metin_değişmez(): void
    {
        $text = 'Aras Kargo sağlayıcısından beklenmeyen yanıt: <ResultCode>-1</ResultCode>';

        $this->assertSame($text, SensitiveDataRedactor::redactString($text));
    }
}
