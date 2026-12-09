<?php

declare(strict_types=1);

namespace TrueCargo\Decorators;

use Psr\Log\LoggerInterface;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\RateRequest;
use TrueCargo\DataTransferObjects\RateResponse;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\DataTransferObjects\WebhookPayload;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Support\SensitiveDataRedactor;

final class LoggingCarrier implements CarrierInterface, WebhookInterface
{
    public function __construct(
        private readonly CarrierInterface $inner,
        private readonly LoggerInterface $logger,
    ) {}

    public function carrier(): Carrier
    {
        return $this->inner->carrier();
    }

    public function createShipment(ShipmentRequest $request): ShipmentResponse
    {
        $context = [
            'carrier' => $this->inner->carrier()->value,
            'method' => 'createShipment',
            'referenceNumber' => $request->referenceNumber,
            'totalWeight' => $request->totalWeight(),
            'totalDesi' => $request->totalDesi(),
            'packageCount' => $request->totalPackageCount(),
        ];

        $this->logger->info('TrueCargo: createShipment başladı', $context);

        try {
            $response = $this->inner->createShipment($request);

            $this->logger->info('TrueCargo: createShipment tamamlandı', [
                ...$context,
                'success' => $response->isSuccessful(),
                'trackingNumber' => $response->trackingNumber,
            ]);

            return $response;
        } catch (\Throwable $e) {
            $this->logException('createShipment', $context, $e);

            throw $e;
        }
    }

    public function cancelShipment(CancelRequest $request): ShipmentResponse
    {
        return $this->logged(
            'cancelShipment',
            ['trackingNumber' => $request->trackingNumber],
            fn () => $this->inner->cancelShipment($request),
        );
    }

    public function track(string $trackingNumber): TrackingResult
    {
        $context = [
            'carrier' => $this->inner->carrier()->value,
            'method' => 'track',
            'trackingNumber' => $trackingNumber,
        ];

        $this->logger->info('TrueCargo: track başladı', $context);

        try {
            $result = $this->inner->track($trackingNumber);

            $this->logger->info('TrueCargo: track tamamlandı', [
                ...$context,
                'found' => $result->found,
                'currentStatus' => $result->currentStatus->value,
            ]);

            return $result;
        } catch (\Throwable $e) {
            $this->logException('track', $context, $e);

            throw $e;
        }
    }

    public function getRate(RateRequest $request): RateResponse
    {
        $context = [
            'carrier' => $this->inner->carrier()->value,
            'method' => 'getRate',
            'serviceType' => $request->serviceType->value,
        ];

        $this->logger->info('TrueCargo: getRate başladı', $context);

        try {
            $response = $this->inner->getRate($request);

            $this->logger->info('TrueCargo: getRate tamamlandı', [
                ...$context,
                'success' => $response->isSuccessful(),
                'price' => $response->price?->toDecimal(),
            ]);

            return $response;
        } catch (\Throwable $e) {
            $this->logException('getRate', $context, $e);

            throw $e;
        }
    }

    public function supportsServiceType(ServiceType $type): bool
    {
        return $this->inner->supportsServiceType($type);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        if (! $this->inner instanceof WebhookInterface) {
            return false;
        }

        return $this->inner->validateWebhookPayload($payload, $headers, $rawBody);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        if (! $this->inner instanceof WebhookInterface) {
            throw new \BadMethodCallException('Sarılı sağlayıcı webhook desteklemiyor.');
        }

        return $this->inner->parseWebhookPayload($payload, $headers);
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  \Closure(): ShipmentResponse  $operation
     */
    private function logged(string $method, array $context, \Closure $operation): ShipmentResponse
    {
        $context = ['carrier' => $this->inner->carrier()->value, 'method' => $method, ...$context];

        $this->logger->info("TrueCargo: {$method} başladı", $context);

        try {
            $response = $operation();

            $this->logger->info("TrueCargo: {$method} tamamlandı", [
                ...$context,
                'success' => $response->isSuccessful(),
            ]);

            return $response;
        } catch (\Throwable $e) {
            $this->logException($method, $context, $e);

            throw $e;
        }
    }

    /**
     * Exception context'i SensitiveDataRedactor'dan geçirilerek log'a yazılır.
     * Sağlayıcıdan gelen ham API gövdesi exception mesajlarının içinde olabilir;
     * bu nedenle mesaj metni de SensitiveDataRedactor::redactString() ile maskelenir.
     *
     * @param  array<string, mixed>  $context
     */
    private function logException(string $method, array $context, \Throwable $e): void
    {
        // redact() anahtar tabanlıdır, mesaj metnine dokunmaz; mesajın kendisi
        // redactString() ile ayrıca maskelenir.
        $safeContext = SensitiveDataRedactor::redact([
            ...$context,
            'exception_class' => $e::class,
        ]);
        $safeContext['exception'] = SensitiveDataRedactor::redactString($e->getMessage());

        $this->logger->error("TrueCargo: {$method} başarısız", $safeContext);
    }
}
