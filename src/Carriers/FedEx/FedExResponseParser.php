<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\FedEx;

use TrueCargo\Contracts\ResponseParserInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingEvent;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final class FedExResponseParser implements ResponseParserInterface
{
    public function parseShipmentResponse(array $rawResponse): ShipmentResponse
    {
        $success = (bool) ($rawResponse['success'] ?? false);

        return new ShipmentResponse(
            success: $success,
            carrier: Carrier::FedEx,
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
            carrier: Carrier::FedEx,
            status: $success ? ShipmentStatus::Cancelled : ShipmentStatus::Failed,
            trackingNumber: (string) ($rawResponse['trackingNumber'] ?? '') ?: null,
            errorCode: $success ? null : (string) ($rawResponse['errorCode'] ?? 'CANCEL_FAILED'),
            errorMessage: $success ? null : (string) ($rawResponse['errorMessage'] ?? 'İptal başarısız'),
            rawResponse: $rawResponse,
        );
    }

    public function parseTrackingResponse(array $rawResponse, string $trackingNumber): TrackingResult
    {
        $found = isset($rawResponse['trackingNumber']) || isset($rawResponse['scanEvents']);

        $events = [];
        $rawEvents = $rawResponse['scanEvents'] ?? $rawResponse['events'] ?? [];

        if (is_array($rawEvents)) {
            foreach ($rawEvents as $event) {
                if (! is_array($event)) {
                    continue;
                }
                $events[] = new TrackingEvent(
                    occurredAt: $this->parseDate((string) ($event['date'] ?? 'now')),
                    status: $this->mapStatus((string) ($event['eventType'] ?? $event['status'] ?? '')),
                    description: (string) ($event['eventDescription'] ?? $event['description'] ?? ''),
                    location: isset($event['location']) ? (string) $event['location'] : null,
                );
            }
        }

        return new TrackingResult(
            found: $found,
            carrier: Carrier::FedEx,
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
            'OC', 'CREATED' => ShipmentStatus::Created,
            'PU', 'PICKED_UP' => ShipmentStatus::PickedUp,
            'IT', 'IN_TRANSIT' => ShipmentStatus::InTransit,
            'AR', 'AT_BRANCH' => ShipmentStatus::AtBranch,
            'OD', 'OUT_FOR_DELIVERY' => ShipmentStatus::OutForDelivery,
            'DL', 'DELIVERED' => ShipmentStatus::Delivered,
            'RS', 'RETURNED' => ShipmentStatus::Returned,
            'CA', 'CANCELLED' => ShipmentStatus::Cancelled,
            default => ShipmentStatus::Unknown,
        };
    }
}
