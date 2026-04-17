<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\UPS;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * UPS AccessLicenseNumber üretici.
 * api_key değeri doğrudan AccessLicenseNumber header'ında kullanılır.
 */
final class UPSHashGenerator implements HashGeneratorInterface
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
        $password = $credentials['password'] ?? null;
        if (! is_string($password) || $password === '') {
            return false;
        }

        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $password), $receivedHash);
    }
}
