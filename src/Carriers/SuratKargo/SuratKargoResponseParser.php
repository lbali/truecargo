<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\SuratKargo;

use TrueCargo\Contracts\ResponseParserInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingEvent;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final class SuratKargoResponseParser implements ResponseParserInterface
{
    public function parseShipmentResponse(array $rawResponse): ShipmentResponse
    {
        $success = (bool) ($rawResponse['success'] ?? false);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Surat,
            status: $success ? ShipmentStatus::Created : ShipmentStatus::Failed,
            trackingNumber: $success ? (string) ($rawResponse['trackingNumber'] ?? '') : null,
            carrierReferenceId: $success ? (string) ($rawResponse['referenceNumber'] ?? '') : null,
            barcode: $success ? (string) ($rawResponse['barcode'] ?? $rawResponse['trackingNumber'] ?? '') : null,
            labelUrl: isset($rawResponse['labelUrl']) ? (string) $rawResponse['labelUrl'] : null,
            errorCode: $success ? null : (string) ($rawResponse['errorCode'] ?? 'UNKNOWN'),
            errorMessage: $success ? null : (string) ($rawResponse['errorMessage'] ?? 'Bilinmeyen hata'),
            rawResponse: $rawResponse,
        );
    }

    public function parseCancelResponse(array $rawResponse): ShipmentResponse
    {
        $success = (bool) ($rawResponse['success'] ?? false);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::Surat,
            status: $success ? ShipmentStatus::Cancelled : ShipmentStatus::Failed,
            trackingNumber: (string) ($rawResponse['trackingNumber'] ?? '') ?: null,
            errorCode: $success ? null : (string) ($rawResponse['errorCode'] ?? 'CANCEL_FAILED'),
            errorMessage: $success ? null : (string) ($rawResponse['errorMessage'] ?? 'İptal başarısız'),
            rawResponse: $rawResponse,
        );
    }

    public function parseTrackingResponse(array $rawResponse, string $trackingNumber): TrackingResult
    {
        $found = isset($rawResponse['trackingNumber']) || isset($rawResponse['movements']);

        $events = [];
        $rawEvents = $rawResponse['movements'] ?? $rawResponse['events'] ?? [];

        if (is_array($rawEvents)) {
            foreach ($rawEvents as $event) {
                if (! is_array($event)) {
                    continue;
                }
                $events[] = new TrackingEvent(
                    occurredAt: $this->parseDate((string) ($event['date'] ?? 'now')),
                    status: $this->mapStatus((string) ($event['statusCode'] ?? '')),
                    description: (string) ($event['description'] ?? ''),
                    location: isset($event['location']) ? (string) $event['location'] : null,
                );
            }
        }

        return new TrackingResult(
            found: $found,
            carrier: Carrier::Surat,
            trackingNumber: $trackingNumber,
            currentStatus: $this->mapStatus((string) ($rawResponse['currentStatus'] ?? '')),
            events: $events,
            deliveredAt: isset($rawResponse['deliveredAt']) && $rawResponse['deliveredAt'] !== ''
                ? $this->parseDate((string) $rawResponse['deliveredAt'])
                : null,
            recipientName: isset($rawResponse['recipientName']) && $rawResponse['recipientName'] !== ''
                ? (string) $rawResponse['recipientName']
                : null,
            rawResponse: $rawResponse,
        );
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
}
