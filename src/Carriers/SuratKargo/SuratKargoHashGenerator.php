<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\SuratKargo;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * Sürat Kargo imza üretici.
 * İstek gövdesinin HMAC-SHA256 özeti (password anahtarı ile) kullanılır.
 */
final class SuratKargoHashGenerator implements HashGeneratorInterface
{
    public function generate(array $data, array $credentials): string
    {
        $password = (string) ($credentials['password'] ?? '');

        if ($password === '') {
            return '';
        }

        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return '';
        }

        return hash_hmac('sha256', $body, $password);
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
