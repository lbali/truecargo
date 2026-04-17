<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\FedEx;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * FedEx OAuth2 client credentials Bearer token üretici.
 * api_key:api_secret çiftinin base64 kodlanmış hâli taşıyıcı jeton olarak kullanılır.
 */
final class FedExHashGenerator implements HashGeneratorInterface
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
