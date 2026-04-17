<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\SuratKargo;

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
 * Sürat Kargo JSON sağlayıcısı.
 * Kullanıcı adı/şifre + müşteri kodu tabanlı yetkilendirme kullanır.
 * SMS bildirimi için alıcı telefonu zorunludur. Durum kodları 1-10 arası sayısaldır.
 */
final class SuratKargoCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::Surat;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        $secret = $this->config['password'] ?? null;
        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $signature = $this->extractHeader($headers, 'x-surat-signature');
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
            'customerId' => $this->config['customer_id'],
            'recipient' => [
                'name' => $request->recipient->name,
                'phone' => $request->recipient->phone,
                'smsNotify' => true,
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
        $parameters['_signature'] = $hash;

        return $parameters;
    }

    protected function credentials(): array
    {
        return [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
            'customer_id' => $this->config['customer_id'] ?? '',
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

        if (isset($parameters['_signature']) && is_string($parameters['_signature']) && $parameters['_signature'] !== '') {
            $headers['X-Surat-Signature'] = $parameters['_signature'];
        }

        $username = $this->config['username'] ?? '';
        if (is_string($username) && $username !== '') {
            $headers['X-Surat-Username'] = $username;
        }

        return $headers;
    }

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return match (strtoupper($carrierStatus)) {
            '1', 'CREATED' => ShipmentStatus::Created,
            '2', 'PICKED_UP' => ShipmentStatus::PickedUp,
            '3', 'IN_TRANSIT' => ShipmentStatus::InTransit,
            '4', 'AT_BRANCH' => ShipmentStatus::AtBranch,
            '5', 'OUT_FOR_DELIVERY' => ShipmentStatus::OutForDelivery,
            '6', 'DELIVERED' => ShipmentStatus::Delivered,
            '7', 'RETURNED' => ShipmentStatus::Returned,
            '8', 'CANCELLED' => ShipmentStatus::Cancelled,
            '9', 'UNDELIVERED' => ShipmentStatus::Failed,
            '10', 'LOST' => ShipmentStatus::Failed,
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
