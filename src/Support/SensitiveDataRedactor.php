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
     * Serbest metinde anahtar adının bir parçası olarak aranan ifadeler
     * (ör. `wsPassword`, `receiverPhone1`, `x-api-key`).
     */
    private const STRING_KEY_PATTERN = 'pass(?:word|wd)?|secret|token|api_?key|authorization|signature|hmac'
        .'|tc_?kimlik|tckn|national_?id|tax_?(?:number|id)|phone|telefon|gsm|mobile|e_?mail|eposta'
        .'|address|adres';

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

    /**
     * Serbest metin (ör. exception mesajı) içindeki hassas değerleri maskeler.
     *
     * redact() anahtar tabanlı çalışır ve düz metne dokunmaz; sağlayıcının ham
     * yanıt gövdesi ise exception mesajına gömülü gelebilir. Bu yöntem XML
     * elemanlarında, JSON alanlarında ve `anahtar=değer` çiftlerinde hassas
     * anahtar adı geçen değerleri, ayrıca Basic/Bearer kimliklerini ve e-posta
     * adreslerini maskeler.
     */
    public static function redactString(string $text): string
    {
        $key = '[\\w.-]*?(?:'.self::STRING_KEY_PATTERN.')[\\w.-]*';

        $patterns = [
            // <ns:wsPassword attr="x">değer</ns:wsPassword>
            '/(<(?:[\\w.-]+:)?'.$key.'\\b[^>]*>)([^<]*)(<\\/)/i',
            // "apiKey": "değer"
            '/("'.$key.'"\\s*:\\s*")((?:[^"\\\\]|\\\\.)*)(")/i',
            // password=değer&...
            '/(\\b'.$key.'=)([^&\\s"\'<>]+)()/i',
            // Authorization: Basic xxx / Bearer xxx
            '/(\\b(?:Basic|Bearer)\\s+)([A-Za-z0-9._~+\\/=-]+)()/',
        ];

        foreach ($patterns as $pattern) {
            $text = preg_replace_callback(
                $pattern,
                static fn (array $m): string => $m[1].self::mask($m[2]).$m[3],
                $text,
            ) ?? $text;
        }

        return preg_replace_callback(
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\\.[A-Z]{2,}/i',
            static fn (array $m): string => self::mask($m[0]),
            $text,
        ) ?? $text;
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
