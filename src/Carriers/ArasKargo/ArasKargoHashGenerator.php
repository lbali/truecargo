<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\ArasKargo;

use TrueCargo\Contracts\HashGeneratorInterface;

/**
 * Aras Kargo istek gövdesinde kriptografik imza istemez —
 * kimlik UserName/Password/CustomerCode alanlarıyla gövdede yapılır.
 *
 * Webhook doğrulaması için HMAC-SHA256 şeması kullanılır (bkz: ArasKargoCarrier::validateWebhookPayload).
 */
final class ArasKargoHashGenerator implements HashGeneratorInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $credentials
     */
    public function generate(array $data, array $credentials): string
    {
        return '';
    }

    /**
     * Webhook gövdesinin beklenen HMAC-SHA256 imzası ile eşleşip eşleşmediğini doğrular.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $credentials
     */
    public function verify(array $data, string $receivedHash, array $credentials): bool
    {
        $secret = $credentials['webhook_secret'] ?? null;

        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return false;
        }

        $expected = hash_hmac('sha256', $body, $secret);

        return hash_equals($expected, $receivedHash);
    }
}
