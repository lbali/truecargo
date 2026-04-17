<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\TrendyolExpress;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * Trendyol Express Basic Auth üretici.
 * api_key:api_secret çiftinin base64 kodlanmış hâli Authorization header'ında kullanılır.
 */
final class TrendyolExpressHashGenerator implements HashGeneratorInterface
{
    public function generate(array $data, array $credentials): string
    {
        $apiKey = (string) ($credentials['api_key'] ?? '');
        $apiSecret = (string) ($credentials['api_secret'] ?? '');

        if ($apiKey === '' || $apiSecret === '') {
            return '';
        }

        return base64_encode($apiKey.':'.$apiSecret);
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
