<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

use TrueCargo\DataTransferObjects\WebhookPayload;

interface WebhookInterface
{
    /**
     * Gelen webhook yükünün sağlayıcı imzasıyla eşleşip eşleşmediğini doğrular.
     *
     * Önemli: Hash/imza mekanizması yoksa uygulama `false` DÖNMELİDİR.
     * Fail-closed davranış esastır — sessiz kabul YAPILMAMALIDIR.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = []): bool;

    /**
     * Doğrulanmış yükü birleşik WebhookPayload DTO'suna dönüştürür.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload;
}
