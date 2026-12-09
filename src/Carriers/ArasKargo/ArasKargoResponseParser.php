<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\ArasKargo;

use TrueCargo\Contracts\ResponseParserInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingEvent;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Support\SoapFault;

final class ArasKargoResponseParser implements ResponseParserInterface
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseShipmentResponse(array $rawResponse): ShipmentResponse
    {
        $failure = $this->detectFailure($rawResponse);
        if ($failure !== null) {
            return $failure;
        }

        $resultCode = (string) $this->resultCode($rawResponse);
        $success = in_array($resultCode, ['0', '1', 'OK', 'SUCCESS'], true);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Aras,
            status: $success ? ShipmentStatus::Created : ShipmentStatus::Failed,
            trackingNumber: $success ? (string) ($rawResponse['TrackingNumber'] ?? $rawResponse['IntegrationCode'] ?? '') : null,
            carrierReferenceId: $success ? (string) ($rawResponse['IntegrationCode'] ?? '') : null,
            barcode: $success ? (string) ($rawResponse['TrackingNumber'] ?? '') : null,
            errorCode: $success ? null : $resultCode,
            errorMessage: $success ? null : (string) ($rawResponse['ResultMessage'] ?? $rawResponse['Message'] ?? 'Bilinmeyen hata'),
            rawResponse: $rawResponse,
        );
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseCancelResponse(array $rawResponse): ShipmentResponse
    {
        $failure = $this->detectFailure($rawResponse);
        if ($failure !== null) {
            return $failure;
        }

        $resultCode = (string) $this->resultCode($rawResponse);
        $success = in_array($resultCode, ['0', '1', 'OK', 'SUCCESS'], true);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Aras,
            status: $success ? ShipmentStatus::Cancelled : ShipmentStatus::Failed,
            trackingNumber: (string) ($rawResponse['TrackingNumber'] ?? '') ?: null,
            errorCode: $success ? null : $resultCode,
            errorMessage: $success ? null : (string) ($rawResponse['ResultMessage'] ?? 'İptal başarısız'),
            rawResponse: $rawResponse,
        );
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseTrackingResponse(array $rawResponse, string $trackingNumber): TrackingResult
    {
        $resultCode = $this->resultCode($rawResponse);
        $found = SoapFault::detect($rawResponse) === null
            && in_array($resultCode, ['0', '1', 'OK', 'SUCCESS'], true);

        $events = [];
        $rawEvents = $rawResponse['Movements'] ?? $rawResponse['Events'] ?? $rawResponse['CargoMovements'] ?? [];

        if (is_array($rawEvents) && isset($rawEvents[0])) {
            foreach ($rawEvents as $event) {
                if (! is_array($event)) {
                    continue;
                }
                $events[] = new TrackingEvent(
                    occurredAt: $this->parseDate((string) ($event['EventDate'] ?? $event['OperationDate'] ?? 'now')),
                    status: $this->mapStatus((string) ($event['StatusCode'] ?? $event['OperationStatus'] ?? '')),
                    description: (string) ($event['Description'] ?? $event['OperationMessage'] ?? ''),
                    location: isset($event['UnitName']) ? (string) $event['UnitName'] : null,
                    signee: isset($event['ReceiverName']) ? (string) $event['ReceiverName'] : null,
                );
            }
        }

        return new TrackingResult(
            found: $found,
            carrier: Carrier::Aras,
            trackingNumber: $trackingNumber,
            currentStatus: $this->mapStatus((string) ($rawResponse['CurrentStatus'] ?? '')),
            events: $events,
            deliveredAt: isset($rawResponse['DeliveredDate']) && $rawResponse['DeliveredDate'] !== ''
                ? $this->parseDate((string) $rawResponse['DeliveredDate'])
                : null,
            recipientName: isset($rawResponse['ReceiverName']) && $rawResponse['ReceiverName'] !== ''
                ? (string) $rawResponse['ReceiverName']
                : null,
            rawResponse: $rawResponse,
        );
    }

    /**
     * SOAP Fault veya sonuç kodu taşımayan (tanınmayan) yanıtı başarısız sayar.
     * Sonuç kodu yokken başarı varsaymak, sağlayıcı hata döndürdüğünde gönderinin
     * oluşmuş gibi görünmesine yol açar.
     *
     * @param  array<string, mixed>  $rawResponse
     */
    private function detectFailure(array $rawResponse): ?ShipmentResponse
    {
        $fault = SoapFault::detect($rawResponse);

        if ($fault !== null) {
            return new ShipmentResponse(
                success: false,
                carrier: Carrier::Aras,
                status: ShipmentStatus::Failed,
                errorCode: $fault['code'],
                errorMessage: 'Aras Kargo SOAP Fault döndürdü: '.$fault['message'],
                rawResponse: $rawResponse,
            );
        }

        if ($this->resultCode($rawResponse) === null) {
            return new ShipmentResponse(
                success: false,
                carrier: Carrier::Aras,
                status: ShipmentStatus::Failed,
                errorCode: 'UNRECOGNIZED_RESPONSE',
                errorMessage: 'Aras Kargo yanıtında sonuç kodu (ResultCode) bulunamadı; yanıt tanınmadı.',
                rawResponse: $rawResponse,
            );
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    private function resultCode(array $rawResponse): ?string
    {
        $code = $rawResponse['ResultCode'] ?? $rawResponse['resultCode'] ?? null;

        return is_scalar($code) && (string) $code !== '' ? (string) $code : null;
    }

    private function parseDate(string $date): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable($date);
        } catch (\Exception) {
            return new \DateTimeImmutable;
        }
    }

    private function mapStatus(string $code): ShipmentStatus
    {
        return match (strtoupper($code)) {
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
}
