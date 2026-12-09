<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\YurticiKargo;

use TrueCargo\Contracts\ResponseParserInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingEvent;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Support\SoapFault;

final class YurticiKargoResponseParser implements ResponseParserInterface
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

        $outResult = $this->extractOut($rawResponse);
        $errCode = (string) $this->resultCode($outResult);
        $success = $errCode === '0' || $errCode === 'OK';

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Yurtici,
            status: $success ? ShipmentStatus::Created : ShipmentStatus::Failed,
            trackingNumber: $success ? (string) ($outResult['cargoTrackingNumber'] ?? $outResult['trackingNumber'] ?? '') : null,
            carrierReferenceId: $success ? (string) ($outResult['cargoKey'] ?? '') : null,
            barcode: $success ? (string) ($outResult['cargoTrackingNumber'] ?? '') : null,
            errorCode: $success ? null : $errCode,
            errorMessage: $success ? null : (string) ($outResult['errMessage'] ?? $outResult['outText'] ?? 'Bilinmeyen hata'),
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

        $outResult = $this->extractOut($rawResponse);
        $errCode = (string) $this->resultCode($outResult);
        $success = $errCode === '0' || $errCode === 'OK';

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Yurtici,
            status: $success ? ShipmentStatus::Cancelled : ShipmentStatus::Failed,
            trackingNumber: (string) ($outResult['cargoTrackingNumber'] ?? '') ?: null,
            errorCode: $success ? null : $errCode,
            errorMessage: $success ? null : (string) ($outResult['errMessage'] ?? 'İptal başarısız'),
            rawResponse: $rawResponse,
        );
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseTrackingResponse(array $rawResponse, string $trackingNumber): TrackingResult
    {
        $outResult = $this->extractOut($rawResponse);
        $errCode = $this->resultCode($outResult);
        $found = SoapFault::detect($rawResponse) === null
            && ($errCode === '0' || $errCode === 'OK');

        $events = [];
        $rawEvents = $outResult['shippingDeliveryDetailVO'] ?? $outResult['events'] ?? [];

        if (isset($rawEvents[0])) {
            foreach ($rawEvents as $event) {
                if (! is_array($event)) {
                    continue;
                }
                $events[] = new TrackingEvent(
                    occurredAt: $this->parseDate((string) ($event['operationTime'] ?? $event['timestamp'] ?? 'now')),
                    status: $this->mapStatus((string) ($event['operationStatus'] ?? $event['statusCode'] ?? '')),
                    description: (string) ($event['operationMessage'] ?? $event['description'] ?? ''),
                    location: isset($event['unitName']) ? (string) $event['unitName'] : null,
                    signee: isset($event['receiverName']) ? (string) $event['receiverName'] : null,
                );
            }
        }

        $currentStatus = $this->mapStatus((string) ($outResult['operationStatus'] ?? ''));

        return new TrackingResult(
            found: $found,
            carrier: Carrier::Yurtici,
            trackingNumber: $trackingNumber,
            currentStatus: $currentStatus,
            events: $events,
            deliveredAt: isset($outResult['deliveredDate']) && $outResult['deliveredDate'] !== ''
                ? $this->parseDate((string) $outResult['deliveredDate'])
                : null,
            recipientName: isset($outResult['receiverName']) && $outResult['receiverName'] !== ''
                ? (string) $outResult['receiverName']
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
                carrier: Carrier::Yurtici,
                status: ShipmentStatus::Failed,
                errorCode: $fault['code'],
                errorMessage: 'Yurtiçi Kargo SOAP Fault döndürdü: '.$fault['message'],
                rawResponse: $rawResponse,
            );
        }

        if ($this->resultCode($this->extractOut($rawResponse)) === null) {
            return new ShipmentResponse(
                success: false,
                carrier: Carrier::Yurtici,
                status: ShipmentStatus::Failed,
                errorCode: 'UNRECOGNIZED_RESPONSE',
                errorMessage: 'Yurtiçi Kargo yanıtında sonuç kodu (outResult/errCode) bulunamadı; yanıt tanınmadı.',
                rawResponse: $rawResponse,
            );
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $outResult
     */
    private function resultCode(array $outResult): ?string
    {
        $code = $outResult['outResult'] ?? $outResult['errCode'] ?? null;

        return is_scalar($code) && (string) $code !== '' ? (string) $code : null;
    }

    /**
     * @param  array<string, mixed>  $rawResponse
     * @return array<string, mixed>
     */
    private function extractOut(array $rawResponse): array
    {
        if (isset($rawResponse['ShippingOrderResult']) && is_array($rawResponse['ShippingOrderResult'])) {
            return $rawResponse['ShippingOrderResult'];
        }

        if (isset($rawResponse['outResult']) && is_array($rawResponse['outResult'])) {
            return $rawResponse['outResult'];
        }

        return $rawResponse;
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
}
