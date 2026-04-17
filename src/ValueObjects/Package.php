<?php

declare(strict_types=1);

namespace TrueCargo\ValueObjects;

use TrueCargo\Enums\PackageType;

final readonly class Package
{
    /**
     * @param  float  $weight  Kilogram
     * @param  float  $width   cm
     * @param  float  $height  cm
     * @param  float  $depth   cm
     */
    public function __construct(
        public float $weight,
        public float $width,
        public float $height,
        public float $depth,
        public PackageType $type = PackageType::Parcel,
        public int $quantity = 1,
        public ?string $contentDescription = null,
        public ?Money $declaredValue = null,
    ) {
        if ($this->weight <= 0) {
            throw new \InvalidArgumentException('Paket ağırlığı pozitif olmalıdır.');
        }

        if ($this->width <= 0 || $this->height <= 0 || $this->depth <= 0) {
            throw new \InvalidArgumentException('Paket boyutları pozitif olmalıdır.');
        }

        if ($this->quantity < 1) {
            throw new \InvalidArgumentException('Paket adedi en az 1 olmalıdır.');
        }
    }

    /**
     * Desi hesabı: (en × boy × yükseklik) / 3000.
     * Türk kargo sağlayıcılarında yaygın ücretlendirme birimi.
     */
    public function desi(): float
    {
        return round(($this->width * $this->height * $this->depth) / 3000, 2);
    }

    /**
     * Ücretlendirilecek ağırlık — gerçek ağırlık ve desi'den büyük olan.
     */
    public function billableWeight(): float
    {
        return max($this->weight, $this->desi());
    }
}
