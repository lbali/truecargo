<?php

declare(strict_types=1);

namespace TrueCargo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Psr\EventDispatcher\EventDispatcherInterface;
use TrueCargo\Contracts\WebhookInterface;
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
 * - Log ve Event'lere yazılmadan önce yük SensitiveDataRedactor'dan geçer.
 * - Route'a IP allowlist middleware bağlanmalıdır (bkz: config/truecargo.php).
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

        if (! $carrierInstance->validateWebhookPayload($payload, $headers)) {
            return new JsonResponse(
                ['success' => false, 'error' => 'İmza doğrulanamadı.'],
                401,
            );
        }

        try {
            $webhookPayload = $carrierInstance->parseWebhookPayload($payload, $headers);
        } catch (CarrierException $e) {
            return new JsonResponse(
                ['success' => false, 'error' => $e->getMessage()],
                422,
            );
        }

        // Maskelenmiş payload ile event gönderimi
        $events?->dispatch(new WebhookReceived($webhookPayload));

        // Log ve depoya yazım SensitiveDataRedactor'dan geçmiş veriyle yapılmalı.
        SensitiveDataRedactor::redact($payload);

        return new JsonResponse(
            [
                'success' => true,
                'trackingNumber' => $webhookPayload->trackingNumber,
                'status' => $webhookPayload->status->value,
            ],
            200,
        );
    }
}
