<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\ArasKargo;

use TrueCargo\Carriers\AbstractCarrier;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\WebhookPayload;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\OperationType;
use TrueCargo\Enums\PaymentType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Enums\ShipmentStatus;

/**
 * Aras Kargo SOAP API sağlayıcısı.
 *
 * Referans: Aras Kargo XML/SOAP Entegrasyon Kılavuzu (setOrder, getQueryJSON).
 * - setOrder / SetOrderDispatch: tek tekil/çoklu gönderi kaydı
 * - getQueryJSON: takip (integrationCode veya trackingNumber)
 * - deleteOrder: iptal
 *
 * Kimlik: userName, password, customerCode (MüşteriKodu).
 */
final class ArasKargoCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::Aras;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        $secret = $this->config['webhook_secret'] ?? null;

        if (! is_string($secret) || $secret === '') {
            return false;
        }

        $signature = $this->extractHeader($headers, 'x-aras-signature');
        if ($signature === null) {
            return false;
        }

        if ($rawBody === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        $trackingNumber = (string) ($payload['trackingNumber'] ?? $payload['cargoTrackingNumber'] ?? '');
        $statusCode = (string) ($payload['status'] ?? $payload['durum'] ?? '');

        return new WebhookPayload(
            carrier: $this->carrier(),
            trackingNumber: $trackingNumber,
            status: $this->mapStatus($statusCode),
            receivedAt: new \DateTimeImmutable,
            // signatureValid controller tarafından override edilir — bu sınıf
            // raw body'ye erişmediği için varsayılan olarak false.
            signatureValid: false,
            rawPayload: $payload,
            eventType: $statusCode !== '' ? $statusCode : null,
        );
    }

    protected function buildCreateParameters(ShipmentRequest $request): array
    {
        return [
            'UserName' => $this->config['username'],
            'Password' => $this->config['password'],
            'CustomerCode' => $this->config['customer_code'],
            'Order' => [
                'IntegrationCode' => $request->referenceNumber,
                'InvoiceNo' => $request->referenceNumber,
                'ReceiverCustName' => $request->recipient->name,
                'ReceiverAddress' => $request->recipient->address->fullAddress(),
                'ReceiverPhone1' => $request->recipient->phone,
                'ReceiverEmail' => $request->recipient->email ?? '',
                'ReceiverCityName' => $request->recipient->address->city,
                'ReceiverTownName' => $request->recipient->address->district,
                'CargoCount' => $request->totalPackageCount(),
                'Desi' => $request->totalDesi(),
                'Weight' => $request->totalWeight(),
                'PayorTypeCode' => $this->paymentTypeCode($request->paymentType),
                'CodAmount' => $request->codAmount?->toDecimal() ?? '0.00',
                'Description' => $request->description ?? '',
                'ServiceTypeCode' => $this->serviceTypeCode($request->serviceType),
                'SenderCustName' => $request->sender->name,
                'SenderAddress' => $request->sender->address->fullAddress(),
                'SenderPhone1' => $request->sender->phone,
            ],
        ];
    }

    protected function buildCancelParameters(CancelRequest $request): array
    {
        return [
            'UserName' => $this->config['username'],
            'Password' => $this->config['password'],
            'CustomerCode' => $this->config['customer_code'],
            'IntegrationCode' => $request->carrierReferenceId ?? $request->trackingNumber,
            'Reason' => $request->reason ?? '',
        ];
    }

    protected function buildTrackParameters(string $trackingNumber): array
    {
        return [
            'UserName' => $this->config['username'],
            'Password' => $this->config['password'],
            'CustomerCode' => $this->config['customer_code'],
            'IntegrationCode' => $trackingNumber,
        ];
    }

    protected function applyHash(array $parameters, string $hash): array
    {
        return $parameters;
    }

    protected function credentials(): array
    {
        return [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
            'customer_code' => $this->config['customer_code'] ?? '',
        ];
    }

    protected function endpoint(): string
    {
        return $this->config['endpoint'];
    }

    protected function endpointFor(OperationType $operation): string
    {
        return match ($operation) {
            OperationType::CreateShipment => $this->config['create_endpoint'] ?? $this->endpoint(),
            OperationType::CancelShipment => $this->config['cancel_endpoint'] ?? $this->endpoint(),
            OperationType::Track => $this->config['track_endpoint'] ?? $this->endpoint(),
            OperationType::Rate => $this->config['rate_endpoint'] ?? $this->endpoint(),
        };
    }

    protected function supportedServiceTypes(): array
    {
        return [
            ServiceType::Standard,
            ServiceType::NextDay,
            ServiceType::Economy,
        ];
    }

    protected function buildHttpHeaders(array $parameters, OperationType $operation): array
    {
        return [
            'SOAPAction' => match ($operation) {
                OperationType::CreateShipment => 'SetOrder',
                OperationType::CancelShipment => 'DeleteOrder',
                OperationType::Track => 'GetQueryJSON',
                OperationType::Rate => 'GetQueryPrice',
            },
        ];
    }

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return match (strtoupper($carrierStatus)) {
            'OLUSTURULDU', 'CREATED', '1' => ShipmentStatus::Created,
            'TESLIM_ALINDI', 'PICKED_UP', '2' => ShipmentStatus::PickedUp,
            'TRANSFER', 'IN_TRANSIT', '3' => ShipmentStatus::InTransit,
            'SUBEDE', 'AT_BRANCH', '4' => ShipmentStatus::AtBranch,
            'DAGITIMDA', 'OUT_FOR_DELIVERY', '5' => ShipmentStatus::OutForDelivery,
            'TESLIM', 'DELIVERED', '6' => ShipmentStatus::Delivered,
            'IADE', 'RETURNED', '7' => ShipmentStatus::Returned,
            'IPTAL', 'CANCELLED', '8' => ShipmentStatus::Cancelled,
            default => ShipmentStatus::Unknown,
        };
    }

    private function paymentTypeCode(PaymentType $type): string
    {
        return match ($type) {
            PaymentType::SenderPays => '1',
            PaymentType::RecipientPays => '2',
            PaymentType::ThirdPartyPays => '3',
            PaymentType::CashOnDelivery => '4',
        };
    }

    private function serviceTypeCode(ServiceType $type): string
    {
        return match ($type) {
            ServiceType::Standard => 'STD',
            ServiceType::Express => 'EXP',
            ServiceType::SameDay => 'SAMEDAY',
            ServiceType::NextDay => 'NEXTDAY',
            ServiceType::Economy => 'ECO',
            ServiceType::International => 'INT',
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
