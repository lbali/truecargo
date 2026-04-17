<?php

declare(strict_types=1);

namespace TrueCargo\ValueObjects;

use TrueCargo\Exceptions\InvalidAddressException;

final readonly class Address
{
    public function __construct(
        public string $line1,
        public string $city,
        public string $district,
        public string $postalCode,
        public string $country = 'TR',
        public ?string $line2 = null,
        public ?string $neighborhood = null,
        public ?string $state = null,
    ) {
        if (trim($this->line1) === '') {
            throw new InvalidAddressException('Adres satırı boş olamaz.');
        }

        if (trim($this->city) === '') {
            throw new InvalidAddressException('Şehir boş olamaz.');
        }

        if (trim($this->district) === '') {
            throw new InvalidAddressException('İlçe boş olamaz.');
        }

        if ($this->country === 'TR' && $this->postalCode !== '' && ! preg_match('/^\d{5}$/', $this->postalCode)) {
            throw new InvalidAddressException('Türkiye posta kodu 5 haneli olmalıdır.');
        }

        if (strlen($this->country) !== 2) {
            throw new InvalidAddressException('Ülke kodu ISO 3166-1 alpha-2 (2 harfli) olmalıdır.');
        }
    }

    public function fullAddress(): string
    {
        $parts = array_filter([
            $this->line1,
            $this->line2,
            $this->neighborhood,
            $this->district,
            $this->city,
            $this->state,
            $this->postalCode,
            $this->country,
        ], fn ($part) => $part !== null && $part !== '');

        return implode(', ', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'line1' => $this->maskLine($this->line1),
            'line2' => $this->line2 !== null ? $this->maskLine($this->line2) : null,
            'neighborhood' => $this->neighborhood,
            'district' => $this->district,
            'city' => $this->city,
            'state' => $this->state,
            'postalCode' => $this->postalCode,
            'country' => $this->country,
        ];
    }

    private function maskLine(string $line): string
    {
        if (strlen($line) <= 6) {
            return str_repeat('*', strlen($line));
        }

        return substr($line, 0, 3).str_repeat('*', strlen($line) - 6).substr($line, -3);
    }
}
