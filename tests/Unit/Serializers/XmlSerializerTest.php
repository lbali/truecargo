<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Serializers;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Exceptions\CarrierException;
use TrueCargo\Serializers\XmlSerializer;

final class XmlSerializerTest extends TestCase
{
    #[Test]
    public function düz_veri_xml_e_dönüşür(): void
    {
        $serializer = new XmlSerializer('Request', 'TestCarrier');

        $xml = $serializer->serialize(['foo' => 'bar', 'baz' => '42']);

        $this->assertStringContainsString('<Request>', $xml);
        $this->assertStringContainsString('<foo>bar</foo>', $xml);
        $this->assertStringContainsString('<baz>42</baz>', $xml);
    }

    #[Test]
    public function iç_içe_diziler_iç_içe_xml_e_dönüşür(): void
    {
        $serializer = new XmlSerializer('Order', 'TestCarrier');

        $xml = $serializer->serialize([
            'Recipient' => ['name' => 'Ahmet', 'city' => 'Ankara'],
        ]);

        $decoded = $serializer->deserialize($xml);

        $this->assertIsArray($decoded['Recipient']);
        /** @var array<string, mixed> $recipient */
        $recipient = $decoded['Recipient'];
        $this->assertSame('Ahmet', $recipient['name']);
    }

    #[Test]
    public function geçersiz_xml_exception_fırlatır(): void
    {
        $serializer = new XmlSerializer('Request', 'TestCarrier');

        $this->expectException(CarrierException::class);

        $serializer->deserialize('<<geçersiz');
    }

    #[Test]
    public function ad_alanlı_soap_11_fault_dizide_görünür(): void
    {
        $serializer = new XmlSerializer('Request', 'TestCarrier');

        $decoded = $serializer->deserialize(
            '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">'
            .'<soap:Body><soap:Fault><faultcode>soap:Server</faultcode>'
            .'<faultstring>Kullanıcı doğrulanamadı</faultstring></soap:Fault></soap:Body>'
            .'</soap:Envelope>',
        );

        $this->assertSame(
            ['Fault' => ['faultcode' => 'soap:Server', 'faultstring' => 'Kullanıcı doğrulanamadı']],
            $decoded,
        );
    }

    #[Test]
    public function ad_alanlı_soap_12_fault_dizide_görünür(): void
    {
        $serializer = new XmlSerializer('Request', 'TestCarrier');

        $decoded = $serializer->deserialize(
            '<env:Envelope xmlns:env="http://www.w3.org/2003/05/soap-envelope"><env:Body>'
            .'<env:Fault><env:Code><env:Value>env:Sender</env:Value></env:Code>'
            .'<env:Reason><env:Text xml:lang="tr">Hatalı istek</env:Text></env:Reason></env:Fault>'
            .'</env:Body></env:Envelope>',
        );

        $this->assertSame(
            ['Fault' => ['Code' => ['Value' => 'env:Sender'], 'Reason' => ['Text' => 'Hatalı istek']]],
            $decoded,
        );
    }

    #[Test]
    public function content_type_application_xml(): void
    {
        $serializer = new XmlSerializer('Request', 'TestCarrier');

        $this->assertSame('application/xml', $serializer->contentType());
    }
}
