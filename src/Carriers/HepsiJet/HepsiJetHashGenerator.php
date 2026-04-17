<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\HepsiJet;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * HepsiJet Bearer token üretici.
 * api_key değeri doğrudan Authorization Bearer header'ında kullanılır.
 */
final class HepsiJetHashGenerator implements HashGeneratorInterface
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
        $apiKey = $credentials['api_key'] ?? null;
        if (! is_string($apiKey) || $apiKey === '') {
            return false;
        }

        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $apiKey), $receivedHash);
    }
}
