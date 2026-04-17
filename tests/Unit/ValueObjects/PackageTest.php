<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\ValueObjects;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Enums\PackageType;
use TrueCargo\ValueObjects\Package;

final class PackageTest extends TestCase
{
    #[Test]
    public function desi_hesaplaması_doğru_yapılır(): void
    {
        $package = new Package(weight: 5.0, width: 30, height: 20, depth: 15);

        // (30 × 20 × 15) / 3000 = 3
        $this->assertSame(3.0, $package->desi());
    }

    #[Test]
    public function ücretlendirilecek_ağırlık_desi_ve_gerçek_ağırlıktan_büyük_olanıdır(): void
    {
        $hafifButuyuk = new Package(weight: 1.0, width: 60, height: 40, depth: 30);
        $ağırButkücük = new Package(weight: 10.0, width: 10, height: 10, depth: 10);

        // (60 × 40 × 30) / 3000 = 24 vs 1 kg
        $this->assertSame(24.0, $hafifButuyuk->billableWeight());
        // 0.33 desi vs 10 kg
        $this->assertSame(10.0, $ağırButkücük->billableWeight());
    }

    #[Test]
    public function negatif_veya_sıfır_ağırlık_hata_fırlatır(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Package(weight: 0, width: 10, height: 10, depth: 10);
    }

    #[Test]
    public function negatif_boyut_hata_fırlatır(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Package(weight: 1, width: -10, height: 10, depth: 10);
    }

    #[Test]
    public function quantity_en_az_1_olmalıdır(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Package(weight: 1, width: 10, height: 10, depth: 10, quantity: 0);
    }

    #[Test]
    public function paket_türü_varsayılan_olarak_koli(): void
    {
        $package = new Package(weight: 1, width: 10, height: 10, depth: 10);

        $this->assertSame(PackageType::Parcel, $package->type);
    }
}
