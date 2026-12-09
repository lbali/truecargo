<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\PttKargo;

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
 * PTT Kargo SOAP API sağlayıcısı (ePTTAVM altyapısı üzerinden).
 */
final class PttKargoCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::Ptt;
    }

    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        $user = $this->config['webhook_user'] ?? null;
        $pass = $this->config['webhook_password'] ?? null;

        // Boş kimlik bilgisi "yapılandırılmamış" sayılır; aksi halde
        // `Basic Og==` (":") başlığı boş kullanıcı/şifreyle eşleşip geçer.
        if (! is_string($user) || $user === '' || ! is_string($pass) || $pass === '') {
            return false;
        }

        $authHeader = $this->extractHeader($headers, 'authorization');
        if ($authHeader === null || ! str_starts_with($authHeader, 'Basic ')) {
            return false;
        }

        $decoded = base64_decode(substr($authHeader, 6), true);
        if ($decoded === false) {
            return false;
        }

        return hash_equals($user.':'.$pass, $decoded);
    }

    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        return new WebhookPayload(
            carrier: $this->carrier(),
            trackingNumber: (string) ($payload['ShipmentNo'] ?? $payload['trackingNumber'] ?? ''),
            status: $this->mapStatus((string) ($payload['StatusCode'] ?? '')),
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
            'UserName' => $this->config['username'],
            'Password' => $this->config['password'],
            'Shipment' => [
                'ReferenceNo' => $request->referenceNumber,
                'RecipientName' => $request->recipient->name,
                'RecipientAddress' => $request->recipient->address->fullAddress(),
                'RecipientPhone' => $request->recipient->phone,
                'RecipientCity' => $request->recipient->address->city,
                'RecipientDistrict' => $request->recipient->address->district,
                'Weight' => $request->totalWeight(),
                'Desi' => $request->totalDesi(),
                'PackageCount' => $request->totalPackageCount(),
                'CodAmount' => $request->codAmount?->toDecimal() ?? '0.00',
            ],
        ];
    }

    protected function buildCancelParameters(CancelRequest $request): array
    {
        return [
            'UserName' => $this->config['username'],
            'Password' => $this->config['password'],
            'ShipmentNo' => $request->carrierReferenceId ?? $request->trackingNumber,
        ];
    }

    protected function buildTrackParameters(string $trackingNumber): array
    {
        return [
            'UserName' => $this->config['username'],
            'Password' => $this->config['password'],
            'ShipmentNo' => $trackingNumber,
        ];
    }

    protected function applyHash(array $parameters, string $hash): array
    {
        return $parameters;
    }

    protected function credentials(): array
    {
        return ['username' => $this->config['username'] ?? '', 'password' => $this->config['password'] ?? ''];
    }

    protected function endpoint(): string
    {
        return $this->config['endpoint'];
    }

    protected function supportedServiceTypes(): array
    {
        return [ServiceType::Standard, ServiceType::Economy];
    }

    protected function buildHttpHeaders(array $parameters, OperationType $operation): array
    {
        return [
            'SOAPAction' => match ($operation) {
                OperationType::CreateShipment => 'CreateShipment',
                OperationType::CancelShipment => 'CancelShipment',
                OperationType::Track => 'TrackShipment',
                OperationType::Rate => 'CalculatePrice',
            },
        ];
    }

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return match (strtoupper($carrierStatus)) {
            'CREATED', '10' => ShipmentStatus::Created,
            'PICKED_UP', '20' => ShipmentStatus::PickedUp,
            'IN_TRANSIT', '30' => ShipmentStatus::InTransit,
            'AT_BRANCH', '40' => ShipmentStatus::AtBranch,
            'OUT_FOR_DELIVERY', '50' => ShipmentStatus::OutForDelivery,
            'DELIVERED', '60' => ShipmentStatus::Delivered,
            'RETURNED', '70' => ShipmentStatus::Returned,
            'CANCELLED', '99' => ShipmentStatus::Cancelled,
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
