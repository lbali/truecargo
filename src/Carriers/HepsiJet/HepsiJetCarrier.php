<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\HepsiJet;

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
 * HepsiJet JSON REST API sağlayıcısı.
 * Bearer token ile yetkilendirme, webhook doğrulaması HMAC-SHA256 ile yapılır.
 */
final class HepsiJetCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::HepsiJet;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        $secret = $this->config['api_key'] ?? null;
        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $signature = $this->extractHeader($headers, 'x-hepsijet-signature');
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
            'merchantId' => $this->config['merchant_id'],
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
        $parameters['_bearer'] = $hash;

        return $parameters;
    }

    protected function credentials(): array
    {
        return [
            'api_key' => $this->config['api_key'] ?? '',
            'merchant_id' => $this->config['merchant_id'] ?? '',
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
        return [ServiceType::Standard, ServiceType::Express, ServiceType::SameDay];
    }

    protected function buildHttpHeaders(array $parameters, OperationType $operation): array
    {
        $headers = [];

        if (isset($parameters['_bearer']) && is_string($parameters['_bearer']) && $parameters['_bearer'] !== '') {
            $headers['Authorization'] = 'Bearer '.$parameters['_bearer'];
        }

        return $headers;
    }

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return match (strtoupper($carrierStatus)) {
            'CREATED' => ShipmentStatus::Created,
            'ASSIGNED' => ShipmentStatus::Created,
            'PICKED_UP' => ShipmentStatus::PickedUp,
            'IN_TRANSIT' => ShipmentStatus::InTransit,
            'OUT_FOR_DELIVERY' => ShipmentStatus::OutForDelivery,
            'DELIVERED' => ShipmentStatus::Delivered,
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
