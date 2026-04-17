<?php

declare(strict_types=1);

namespace TrueCargo\Support;

/**
 * Webhook, olay ve log çıktılarında hassas alanları maskelemek için kullanılır.
 *
 * Hassas alanlar: TC kimlik, telefon, e-posta, adres, api_key, secret, token gibi
 * PII ve kimlik doğrulama bilgileri.
 */
final class SensitiveDataRedactor
{
    private const SENSITIVE_KEYS = [
        // Kimlik doğrulama
        'password', 'pass', 'secret', 'secret_key', 'secretkey', 'api_key', 'apikey',
        'token', 'access_token', 'auth_token', 'bearer', 'authorization',
        'webhook_secret', 'signature', 'hmac', 'hash',
        // PII
        'national_id', 'nationalid', 'tc_kimlik', 'tckimlik', 'tckn',
        'tax_number', 'taxnumber', 'tax_id',
        'phone', 'phone1', 'phone2', 'telefon', 'gsm', 'mobile',
        'email', 'e_mail', 'eposta',
        // Adres / ödeme
        'address', 'address1', 'address2', 'adres',
        'cod_amount', 'invoice_amount',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function redact(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                $result[$key] = self::mask($value);
            } elseif (is_array($value)) {
                /** @var array<string, mixed> $value */
                $result[$key] = self::redact($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    private static function mask(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value)) {
            return '***';
        }

        $str = (string) $value;

        if (strlen($str) <= 4) {
            return '***';
        }

        return substr($str, 0, 2).str_repeat('*', max(0, strlen($str) - 4)).substr($str, -2);
    }
}
