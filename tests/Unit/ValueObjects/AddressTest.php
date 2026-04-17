<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\ValueObjects;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Exceptions\InvalidAddressException;
use TrueCargo\ValueObjects\Address;

final class AddressTest extends TestCase
{
    #[Test]
    public function geçerli_adres_oluşturulabilir(): void
    {
        $address = new Address(
            line1: 'Kızılay Mah. Atatürk Bulvarı No:12',
            city: 'Ankara',
            district: 'Çankaya',
            postalCode: '06420',
        );

        $this->assertStringContainsString('Ankara', $address->fullAddress());
        $this->assertSame('TR', $address->country);
    }

    #[Test]
    public function boş_line1_hata_fırlatır(): void
    {
        $this->expectException(InvalidAddressException::class);

        new Address(line1: '  ', city: 'Ankara', district: 'Çankaya', postalCode: '06420');
    }

    #[Test]
    public function geçersiz_türk_posta_kodu_hata_fırlatır(): void
    {
        $this->expectException(InvalidAddressException::class);

        new Address(line1: 'x', city: 'Ankara', district: 'Çankaya', postalCode: 'abc');
    }

    #[Test]
    public function debug_info_adresi_maskeler(): void
    {
        $address = new Address(
            line1: 'Çok Uzun Sokak No:12 Daire:4',
            city: 'İstanbul',
            district: 'Şişli',
            postalCode: '34380',
        );

        $debug = $address->__debugInfo();

        $this->assertIsString($debug['line1']);
        $this->assertStringContainsString('*', (string) $debug['line1']);
    }

    #[Test]
    public function ülke_kodu_iki_harfli_olmalıdır(): void
    {
        $this->expectException(InvalidAddressException::class);

        new Address(
            line1: 'x',
            city: 'London',
            district: 'Chelsea',
            postalCode: '',
            country: 'GBR',
        );
    }
}
