<?php

declare(strict_types=1);

namespace TrueCargo\ValueObjects;

final readonly class Recipient
{
    public function __construct(
        public string $name,
        public string $phone,
        public Address $address,
        public ?string $email = null,
        public ?string $taxNumber = null,
        public ?string $companyName = null,
        public ?string $nationalId = null,
        public ?string $taxOfficeId = null,
    ) {
        if (trim($this->name) === '') {
            throw new \InvalidArgumentException('Alıcı adı boş olamaz.');
        }

        if (! preg_match('/^\+?\d[\d\s\-()]{6,20}$/', $this->phone)) {
            throw new \InvalidArgumentException('Geçersiz alıcı telefon numarası.');
        }

        if ($this->email !== null && ! filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Geçersiz alıcı e-posta adresi.');
        }

        if ($this->nationalId !== null && ! preg_match('/^\d{11}$/', $this->nationalId)) {
            throw new \InvalidArgumentException('T.C. Kimlik Numarası 11 haneli olmalıdır.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'name' => $this->maskName($this->name),
            'phone' => $this->maskPhone($this->phone),
            'email' => $this->email !== null ? $this->maskEmail($this->email) : null,
            'address' => $this->address,
            'taxNumber' => $this->taxNumber !== null ? '***MASKELİ***' : null,
            'companyName' => $this->companyName,
            'nationalId' => $this->nationalId !== null ? '***MASKELİ***' : null,
            'taxOfficeId' => $this->taxOfficeId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        throw new \LogicException('Recipient serileştirilemez — hassas veri içerir.');
    }

    private function maskName(string $name): string
    {
        $parts = explode(' ', $name);

        return implode(' ', array_map(
            static fn (string $part): string => mb_strlen($part) <= 2
                ? $part
                : mb_substr($part, 0, 1).str_repeat('*', mb_strlen($part) - 1),
            $parts
        ));
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) < 4) {
            return str_repeat('*', strlen($digits));
        }

        return str_repeat('*', strlen($digits) - 4).substr($digits, -4);
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, 1);

        return $visible.str_repeat('*', max(0, mb_strlen($local) - 1)).'@'.$domain;
    }
}
