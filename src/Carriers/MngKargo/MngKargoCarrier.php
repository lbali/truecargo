<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\MngKargo;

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
 * MNG Kargo JSON REST API sağlayıcısı.
 * OAuth2/Bearer token + HMAC header tabanlı yetkilendirme.
 */
final class MngKargoCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::Mng;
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

        $signature = $this->extractHeader($headers, 'x-mng-signature');
        if ($signature === null || $rawBody === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }

    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        return new WebhookPayload(
            carrier: $this->carrier(),
            trackingNumber: (string) ($payload['trackingNumber'] ?? ''),
            status: $this->mapStatus((string) ($payload['statusCode'] ?? '')),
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
            'customerNumber' => $this->config['customer_number'],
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
            'api_secret' => $this->config['api_secret'] ?? '',
            'customer_number' => $this->config['customer_number'] ?? '',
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
        return [ServiceType::Standard, ServiceType::Express, ServiceType::NextDay];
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
            'CREATED', '1' => ShipmentStatus::Created,
            'PICKED_UP', '2' => ShipmentStatus::PickedUp,
            'IN_TRANSIT', '3' => ShipmentStatus::InTransit,
            'AT_BRANCH', '4' => ShipmentStatus::AtBranch,
            'OUT_FOR_DELIVERY', '5' => ShipmentStatus::OutForDelivery,
            'DELIVERED', '6' => ShipmentStatus::Delivered,
            'RETURNED', '7' => ShipmentStatus::Returned,
            'CANCELLED', '8' => ShipmentStatus::Cancelled,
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
