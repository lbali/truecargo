<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\Sendeo;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * Sendeo API-Key üretici.
 * api_key değeri doğrudan API-Key header'ında kullanılır.
 */
final class SendeoHashGenerator implements HashGeneratorInterface
{
    public function generate(array $data, array $credentials): string
    {
        $apiKey = (string) ($credentials['api_key'] ?? '');

        if ($apiKey === '') {
            return '';
        }

        return $apiKey;
    }

    public function verify(array $data, string $receivedHash, array $credentials): bool
    {
        $apiSecret = $credentials['api_secret'] ?? null;
        if (! is_string($apiSecret) || $apiSecret === '') {
            return false;
        }

        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $apiSecret), $receivedHash);
    }
}
