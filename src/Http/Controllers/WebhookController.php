<?php

declare(strict_types=1);

namespace TrueCargo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Psr\EventDispatcher\EventDispatcherInterface;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\DataTransferObjects\WebhookPayload;
use TrueCargo\Events\WebhookReceived;
use TrueCargo\Exceptions\CarrierException;
use TrueCargo\Support\SensitiveDataRedactor;
use TrueCargo\TrueCargoManager;

/**
 * Kargo sağlayıcı webhook çağrıları için birleşik Laravel controller'ı.
 *
 * Güvenlik:
 * - Sağlayıcıya özel imza/hash doğrulaması CarrierInterface::validateWebhookPayload()
 *   aracılığıyla yapılır. Geçersiz imza → 401 (sessiz kabul YOK).
 * - HMAC doğrulaması RAW body üzerinden yapılır — array yeniden serileştirilmez.
 * - Event ve depoya yazılan payload SensitiveDataRedactor'dan geçirilerek PII maskelenir.
 * - Route'a IP allowlist middleware bağlanmıştır (bkz: routes/truecargo.php).
 */
final class WebhookController extends Controller
{
    public function __invoke(
        Request $request,
        TrueCargoManager $manager,
        string $carrier,
        ?EventDispatcherInterface $events = null,
    ): JsonResponse {
        $carrierInstance = $manager->carrier($carrier);

        if (! $carrierInstance instanceof WebhookInterface) {
            return new JsonResponse(
                ['success' => false, 'error' => 'Webhook desteklenmiyor.'],
                400,
            );
        }

        /** @var array<string, mixed> $payload */
        $payload = $request->all();

        /** @var array<string, string|list<string>> $headers */
        $headers = $request->headers->all();

        $rawBody = $request->getContent();

        if (! $carrierInstance->validateWebhookPayload($payload, $headers, $rawBody)) {
            return new JsonResponse(
                ['success' => false, 'error' => 'İmza doğrulanamadı.'],
                401,
            );
        }

        try {
            $parsed = $carrierInstance->parseWebhookPayload($payload, $headers);
        } catch (CarrierException $e) {
            return new JsonResponse(
                ['success' => false, 'error' => $e->getMessage()],
                422,
            );
        }

        // Event dispatch ÖNCESİ rawPayload maskelenir — PII ve kimlik alanları
        // downstream dinleyicilere ham geçmez.
        $safePayload = new WebhookPayload(
            carrier: $parsed->carrier,
            trackingNumber: $parsed->trackingNumber,
            status: $parsed->status,
            receivedAt: $parsed->receivedAt,
            signatureValid: $parsed->signatureValid,
            rawPayload: SensitiveDataRedactor::redact($parsed->rawPayload),
            rawSignature: null,
            eventType: $parsed->eventType,
        );

        $events?->dispatch(new WebhookReceived($safePayload));

        return new JsonResponse(
            [
                'success' => true,
                'trackingNumber' => $parsed->trackingNumber,
                'status' => $parsed->status->value,
            ],
            200,
        );
    }
}
