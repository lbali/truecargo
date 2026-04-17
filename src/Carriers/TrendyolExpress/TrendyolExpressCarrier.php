<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\TrendyolExpress;

use TrueCargo\Carriers\AbstractCarrier;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\WebhookPayload;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\OperationType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Enums\ShipmentStatus;

/**
 * Trendyol Express JSON REST API sağlayıcısı.
 * Basic Auth (api_key:api_secret base64) ile yetkilendirme, webhook HMAC-SHA256 ile doğrulanır.
 */
final class TrendyolExpressCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::TrendyolExpress;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        $secret = $this->config['api_secret'] ?? null;
        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $signature = $this->extractHeader($headers, 'x-trendyol-signature');
        if ($signature === null) {
            return false;
        }

        if ($rawBody === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        return new WebhookPayload(
            carrier: $this->carrier(),
            trackingNumber: (string) ($payload['trackingNumber'] ?? ''),
            status: $this->mapStatus((string) ($payload['status'] ?? '')),
            receivedAt: new \DateTimeImmutable,
            // signatureValid controller tarafından override edilir — bu sınıf
            // raw body'ye erişmediği için varsayılan olarak false.
            signatureValid: false,
            rawPayload: $payload,
        );
    }

    protected function buildCreateParameters(ShipmentRequest $request): array
    {
        return [
            'referenceNumber' => $request->referenceNumber,
            'supplierId' => $this->config['supplier_id'],
            'recipient' => [
                'name' => $request->recipient->name,
                'phone' => $request->recipient->phone,
                'email' => $request->recipient->email ?? '',
                'address' => $request->recipient->address->fullAddress(),
                'city' => $request->recipient->address->city,
                'district' => $request->recipient->address->district,
            ],
            'sender' => [
                'name' => $request->sender->name,
                'phone' => $request->sender->phone,
                'address' => $request->sender->address->fullAddress(),
            ],
            'packageCount' => $request->totalPackageCount(),
            'weight' => $request->totalWeight(),
            'desi' => $request->totalDesi(),
            'codAmount' => $request->codAmount?->toDecimal() ?? '0.00',
            'description' => $request->description ?? '',
        ];
    }

    protected function buildCancelParameters(CancelRequest $request): array
    {
        return [
            'referenceNumber' => $request->carrierReferenceId ?? $request->trackingNumber,
            'reason' => $request->reason ?? '',
        ];
    }

    protected function buildTrackParameters(string $trackingNumber): array
    {
        return ['trackingNumber' => $trackingNumber];
    }

    protected function applyHash(array $parameters, string $hash): array
    {
        $parameters['_basic'] = $hash;

        return $parameters;
    }

    protected function credentials(): array
    {
        return [
            'api_key' => $this->config['api_key'] ?? '',
            'api_secret' => $this->config['api_secret'] ?? '',
            'supplier_id' => $this->config['supplier_id'] ?? '',
        ];
    }

    protected function endpoint(): string
    {
        return $this->config['endpoint'];
    }

    protected function endpointFor(OperationType $operation): string
    {
        $base = rtrim($this->endpoint(), '/');

        return match ($operation) {
            OperationType::CreateShipment => "{$base}/shipments",
            OperationType::CancelShipment => "{$base}/shipments/cancel",
            OperationType::Track => "{$base}/shipments/track",
            OperationType::Rate => "{$base}/shipments/rate",
        };
    }

    protected function supportedServiceTypes(): array
    {
        return [ServiceType::Standard, ServiceType::Express];
    }

    protected function buildHttpHeaders(array $parameters, OperationType $operation): array
    {
        $headers = [];

        if (isset($parameters['_basic']) && is_string($parameters['_basic']) && $parameters['_basic'] !== '') {
            $headers['Authorization'] = 'Basic '.$parameters['_basic'];
        }

        return $headers;
    }

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return match (strtoupper($carrierStatus)) {
            'CREATED' => ShipmentStatus::Created,
            'PICKING' => ShipmentStatus::PickedUp,
            'INTRANSIT', 'IN_TRANSIT' => ShipmentStatus::InTransit,
            'ATBRANCH', 'AT_BRANCH' => ShipmentStatus::AtBranch,
            'OUTFORDELIVERY', 'OUT_FOR_DELIVERY' => ShipmentStatus::OutForDelivery,
            'DELIVERED' => ShipmentStatus::Delivered,
            'UNDELIVERED' => ShipmentStatus::Failed,
            'RETURNED' => ShipmentStatus::Returned,
            'CANCELLED' => ShipmentStatus::Cancelled,
            default => ShipmentStatus::Unknown,
        };
    }

    /**
     * @param  array<string, string|list<string>>  $headers
     */
    private function extractHeader(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return is_array($value) ? ($value[0] ?? null) : $value;
            }
        }

        return null;
    }
}
