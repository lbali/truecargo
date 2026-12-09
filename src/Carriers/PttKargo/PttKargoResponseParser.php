<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\PttKargo;

use TrueCargo\Contracts\ResponseParserInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingEvent;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Support\SoapFault;

final class PttKargoResponseParser implements ResponseParserInterface
{
    public function parseShipmentResponse(array $rawResponse): ShipmentResponse
    {
        $failure = $this->detectFailure($rawResponse);
        if ($failure !== null) {
            return $failure;
        }

        $code = (string) $this->resultCode($rawResponse);
        $success = in_array($code, ['0', '1', 'OK'], true);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Ptt,
            status: $success ? ShipmentStatus::Created : ShipmentStatus::Failed,
            trackingNumber: $success ? (string) ($rawResponse['ShipmentNo'] ?? '') : null,
            carrierReferenceId: $success ? (string) ($rawResponse['ReferenceNo'] ?? '') : null,
            barcode: $success ? (string) ($rawResponse['Barcode'] ?? $rawResponse['ShipmentNo'] ?? '') : null,
            errorCode: $success ? null : $code,
            errorMessage: $success ? null : (string) ($rawResponse['ResultMessage'] ?? 'Bilinmeyen hata'),
            rawResponse: $rawResponse,
        );
    }

    public function parseCancelResponse(array $rawResponse): ShipmentResponse
    {
        $failure = $this->detectFailure($rawResponse);
        if ($failure !== null) {
            return $failure;
        }

        $code = (string) $this->resultCode($rawResponse);
        $success = in_array($code, ['0', '1', 'OK'], true);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Ptt,
            status: $success ? ShipmentStatus::Cancelled : ShipmentStatus::Failed,
            trackingNumber: (string) ($rawResponse['ShipmentNo'] ?? '') ?: null,
            errorCode: $success ? null : $code,
            errorMessage: $success ? null : (string) ($rawResponse['ResultMessage'] ?? 'İptal başarısız'),
            rawResponse: $rawResponse,
        );
    }

    public function parseTrackingResponse(array $rawResponse, string $trackingNumber): TrackingResult
    {
        $events = [];
        $rawEvents = $rawResponse['Movements'] ?? [];

        if (is_array($rawEvents)) {
            foreach ($rawEvents as $event) {
                if (! is_array($event)) {
                    continue;
                }
                $events[] = new TrackingEvent(
                    occurredAt: $this->parseDate((string) ($event['Date'] ?? 'now')),
                    status: $this->mapStatus((string) ($event['StatusCode'] ?? '')),
                    description: (string) ($event['Description'] ?? ''),
                    location: isset($event['Location']) ? (string) $event['Location'] : null,
                );
            }
        }

        return new TrackingResult(
            found: isset($rawResponse['ShipmentNo']) && SoapFault::detect($rawResponse) === null,
            carrier: Carrier::Ptt,
            trackingNumber: $trackingNumber,
            currentStatus: $this->mapStatus((string) ($rawResponse['Status'] ?? '')),
            events: $events,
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
                carrier: Carrier::Ptt,
                status: ShipmentStatus::Failed,
                errorCode: $fault['code'],
                errorMessage: 'PTT Kargo SOAP Fault döndürdü: '.$fault['message'],
                rawResponse: $rawResponse,
            );
        }

        if ($this->resultCode($rawResponse) === null) {
            return new ShipmentResponse(
                success: false,
                carrier: Carrier::Ptt,
                status: ShipmentStatus::Failed,
                errorCode: 'UNRECOGNIZED_RESPONSE',
                errorMessage: 'PTT Kargo yanıtında sonuç kodu (ResultCode) bulunamadı; yanıt tanınmadı.',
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
}
