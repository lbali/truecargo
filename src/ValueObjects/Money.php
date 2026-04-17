<?php

declare(strict_types=1);

namespace TrueCargo\ValueObjects;

use TrueCargo\Enums\Currency;

final readonly class Money
{
    /**
     * @param  int  $amount  Alt birim cinsinden tutar (kuruş). 1050 = 10.50 TL.
     */
    public function __construct(
        public int $amount,
        public Currency $currency = Currency::TRY,
    ) {
        if ($this->amount < 0) {
            throw new \InvalidArgumentException('Tutar negatif olamaz.');
        }
    }

    /**
     * Ondalık değer veya float'tan (örn: 10.50) oluşturur.
     */
    public static function fromDecimal(string|float $amount, Currency $currency = Currency::TRY): self
    {
        return new self(
            amount: (int) round((float) $amount * 100),
            currency: $currency,
        );
    }

    /**
     * İki ondalık basamaklı dize — çoğu kargo sağlayıcı API'si.
     */
    public function toDecimal(): string
    {
        return number_format($this->amount / 100, 2, '.', '');
    }

    public function toMinorString(): string
    {
        return (string) $this->amount;
    }

    public function toMinor(): int
    {
        return $this->amount;
    }

    public function format(): string
    {
        return $this->toDecimal().' '.$this->currency->symbol();
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount
            && $this->currency === $other->currency;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function subtract(self $other): self
    {
        if ($this->currency !== $other->currency) {
            throw new \InvalidArgumentException('Farklı para birimleri çıkarılamaz.');
        }

        return new self($this->amount - $other->amount, $this->currency);
    }
}
