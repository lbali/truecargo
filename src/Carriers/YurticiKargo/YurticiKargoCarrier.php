<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\YurticiKargo;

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
 * Yurtiçi Kargo SOAP/XML API sağlayıcısı.
 *
 * Referans: Yurtiçi Kargo XML Entegrasyon Kılavuzu.
 * - createShipment: tekil/çoklu shippingOrderVO
 * - queryShipment: cargoKey veya trackingNumber
 * - cancelShipment: cargoKey ile iptal
 *
 * Kimlik bilgileri: wsUserName, wsPassword. Test ortamı için ayrı URL kullanılır.
 */
final class YurticiKargoCarrier extends AbstractCarrier implements WebhookInterface
{
    public function carrier(): Carrier
    {
        return Carrier::Yurtici;
    }

    /**
     * Yurtiçi Kargo webhook'u yoktur — PUSH sistemi HTTP Basic Auth ile gelir.
     * Basic Auth kimlik doğrulama + IP allowlist middleware tavsiye edilir.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        $expectedUser = $this->config['webhook_user'] ?? null;
        $expectedPass = $this->config['webhook_password'] ?? null;

        // Boş kimlik bilgisi "yapılandırılmamış" sayılır; aksi halde
        // `Basic Og==` (":") başlığı boş kullanıcı/şifreyle eşleşip geçer.
        if (! is_string($expectedUser) || $expectedUser === ''
            || ! is_string($expectedPass) || $expectedPass === '') {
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

        $expected = $expectedUser.':'.$expectedPass;

        return hash_equals($expected, $decoded);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        $trackingNumber = (string) ($payload['trackingNumber'] ?? $payload['CargoTrackingNumber'] ?? '');
        $statusCode = (string) ($payload['statusCode'] ?? $payload['operationStatus'] ?? '');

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
        $firstPackage = $request->packages[0];

        return [
            'wsUserName' => $this->config['username'],
            'wsPassword' => $this->config['password'],
            'userLanguage' => $this->config['language'] ?? 'TR',
            'shippingOrderVO' => [
                'cargoKey' => $request->referenceNumber,
                'invoiceKey' => $request->referenceNumber,
                'receiverCustName' => $request->recipient->name,
                'receiverAddress' => $request->recipient->address->fullAddress(),
                'receiverPhone1' => $request->recipient->phone,
                'receiverDistrict' => $request->recipient->address->district,
                'receiverCity' => $request->recipient->address->city,
                'emailAddress' => $request->recipient->email ?? '',
                'taxOfficeId' => $request->recipient->taxOfficeId ?? '',
                'taxNumber' => $request->recipient->taxNumber ?? '',
                'cargoCount' => $request->totalPackageCount(),
                'ttInvoiceAmount' => $request->codAmount?->toDecimal() ?? '0.00',
                'ttDocumentId' => $request->referenceNumber,
                'desi' => $request->totalDesi(),
                'kg' => $request->totalWeight(),
                'cargoPaymentTypeCode' => $this->paymentTypeCode($request->paymentType),
                'specialField1' => $request->description ?? '',
                'orgGeoCode' => $request->sender->customerCode ?? '',
                'privilegeOrder' => $request->serviceType === ServiceType::Express ? '1' : '0',
                'dimX' => (int) round($firstPackage->width),
                'dimY' => (int) round($firstPackage->height),
                'dimZ' => (int) round($firstPackage->depth),
            ],
        ];
    }

    protected function buildCancelParameters(CancelRequest $request): array
    {
        return [
            'wsUserName' => $this->config['username'],
            'wsPassword' => $this->config['password'],
            'userLanguage' => $this->config['language'] ?? 'TR',
            'cargoKeys' => $request->carrierReferenceId ?? $request->trackingNumber,
        ];
    }

    protected function buildTrackParameters(string $trackingNumber): array
    {
        return [
            'wsUserName' => $this->config['username'],
            'wsPassword' => $this->config['password'],
            'userLanguage' => $this->config['language'] ?? 'TR',
            'trackingNumber' => $trackingNumber,
        ];
    }

    protected function applyHash(array $parameters, string $hash): array
    {
        // Yurtiçi Kargo gövde imzası kullanmaz — Basic Auth / body kimlikleri yeterli.
        return $parameters;
    }

    protected function credentials(): array
    {
        return [
            'username' => $this->config['username'] ?? '',
            'password' => $this->config['password'] ?? '',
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
            ServiceType::Express,
            ServiceType::SameDay,
        ];
    }

    protected function buildHttpHeaders(array $parameters, OperationType $operation): array
    {
        return [
            'SOAPAction' => match ($operation) {
                OperationType::CreateShipment => 'createShipment',
                OperationType::CancelShipment => 'cancelShipment',
                OperationType::Track => 'queryShipment',
                OperationType::Rate => 'queryPrice',
            },
        ];
    }

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return match (strtoupper($carrierStatus)) {
            'CREATED', 'OLUSTURULDU', '0' => ShipmentStatus::Created,
            'PICKED_UP', 'TESLIM_ALINDI', '100' => ShipmentStatus::PickedUp,
            'IN_TRANSIT', 'TRANSFER_HALINDE', '200' => ShipmentStatus::InTransit,
            'AT_BRANCH', 'SUBEDE', '300' => ShipmentStatus::AtBranch,
            'OUT_FOR_DELIVERY', 'DAGITIMDA', '400' => ShipmentStatus::OutForDelivery,
            'DELIVERED', 'TESLIM_EDILDI', '500' => ShipmentStatus::Delivered,
            'RETURNED', 'IADE', '600' => ShipmentStatus::Returned,
            'CANCELLED', 'IPTAL', '700' => ShipmentStatus::Cancelled,
            default => ShipmentStatus::Unknown,
        };
    }

    private function paymentTypeCode(PaymentType $type): string
    {
        return match ($type) {
            PaymentType::SenderPays => 'S',
            PaymentType::RecipientPays => 'R',
            PaymentType::ThirdPartyPays => 'T',
            PaymentType::CashOnDelivery => 'CO',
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
