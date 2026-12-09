<?php

declare(strict_types=1);

namespace TrueCargo\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\DataTransferObjects\WebhookPayload;
use TrueCargo\Events\WebhookReceived;
use TrueCargo\Exceptions\CarrierException;
use TrueCargo\Exceptions\InvalidConfigurationException;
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
    ): JsonResponse {
        try {
            $carrierInstance = $manager->carrier($carrier);
        } catch (InvalidConfigurationException $e) {
            // Yapılandırılmamış {carrier} değeri istemci hatasıdır: 500 yerine 404.
            // Diğer yapılandırma hataları sunucu tarafında kalır ve yeniden fırlatılır.
            if ($e->carrierErrorCode !== 'CARRIER_NOT_CONFIGURED') {
                throw $e;
            }

            return new JsonResponse(
                ['success' => false, 'error' => 'Sağlayıcı bulunamadı.'],
                404,
            );
        }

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
        //
        // `signatureValid` burada true olarak sabitlenir: imza doğrulaması
        // yukarıda raw body ile zaten yapıldı ve başarısız olsaydı 401 dönerdik.
        // parseWebhookPayload() raw body'ye erişemediği için kendi içinde
        // güvenilir bir signatureValid değeri üretemez; doğrulamanın otorite
        // noktası bu controller'dır.
        $safePayload = new WebhookPayload(
            carrier: $parsed->carrier,
            trackingNumber: $parsed->trackingNumber,
            status: $parsed->status,
            receivedAt: $parsed->receivedAt,
            signatureValid: true,
            rawPayload: SensitiveDataRedactor::redact($parsed->rawPayload),
            rawSignature: null,
            eventType: $parsed->eventType,
        );

        $manager->dispatchEvent(new WebhookReceived($safePayload));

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
