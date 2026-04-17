<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\Serializers;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Exceptions\CarrierException;
use TrueCargo\Serializers\JsonSerializer;

final class JsonSerializerTest extends TestCase
{
    #[Test]
    public function round_trip_veri_korunur(): void
    {
        $serializer = new JsonSerializer('TestCarrier');
        $data = ['foo' => 'bar', 'nested' => ['key' => 'değer'], 'turkish' => 'ğüşiöç'];

        $decoded = $serializer->deserialize($serializer->serialize($data));

        $this->assertSame($data, $decoded);
    }

    #[Test]
    public function türkçe_karakterler_escape_edilmez(): void
    {
        $serializer = new JsonSerializer('TestCarrier');

        $json = $serializer->serialize(['ad' => 'Ahmet Yılmaz']);

        $this->assertStringContainsString('Yılmaz', $json);
    }

    #[Test]
    public function geçersiz_json_exception_fırlatır(): void
    {
        $serializer = new JsonSerializer('TestCarrier');

        $this->expectException(CarrierException::class);

        $serializer->deserialize('{ geçersiz json');
    }

    #[Test]
    public function content_type_döner(): void
    {
        $serializer = new JsonSerializer('TestCarrier');

        $this->assertSame('application/json', $serializer->contentType());
    }
}
