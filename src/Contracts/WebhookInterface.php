<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

use TrueCargo\DataTransferObjects\WebhookPayload;

interface WebhookInterface
{
    /**
     * Gelen webhook yükünün sağlayıcı imzasıyla eşleşip eşleşmediğini doğrular.
     *
     * Önemli:
     * - Hash/imza mekanizması yoksa uygulama `false` DÖNMELİDİR.
     *   Fail-closed davranış esastır — sessiz kabul YAPILMAMALIDIR.
     * - HMAC doğrulaması raw body üzerinden yapılmalıdır; `$payload`
     *   kolaylık için parse edilmiş halidir, ancak whitespace/sıralama/unicode
     *   farklılıkları nedeniyle yeniden serileştirme doğrulamayı bozabilir.
     *
     * @param  array<string, mixed>  $payload  Parse edilmiş yük
     * @param  array<string, string|list<string>>  $headers
     * @param  string  $rawBody  Ham istek gövdesi (HMAC için)
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool;

    /**
     * Doğrulanmış yükü birleşik WebhookPayload DTO'suna dönüştürür.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload;
}
