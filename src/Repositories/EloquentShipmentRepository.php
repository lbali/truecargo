<?php

declare(strict_types=1);

namespace TrueCargo\Repositories;

use TrueCargo\Contracts\ShipmentRepositoryInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\Currency;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Models\Shipment;
use TrueCargo\ValueObjects\Money;

final class EloquentShipmentRepository implements ShipmentRepositoryInterface
{
    public function persist(ShipmentResponse $response): void
    {
        if ($response->trackingNumber === null) {
            return;
        }

        Shipment::query()->updateOrCreate(
            ['tracking_number' => $response->trackingNumber],
            [
                'carrier' => $response->carrier->value,
                'carrier_reference_id' => $response->carrierReferenceId,
                'barcode' => $response->barcode,
                'status' => $response->status->value,
                'shipping_cost' => $response->shippingCost?->toMinor(),
                'currency' => $response->shippingCost?->currency->value ?? Currency::TRY->value,
                'error_code' => $response->errorCode,
                'error_message' => $response->errorMessage,
                'label_url' => $response->labelUrl,
                'raw_response' => $response->rawResponse,
            ],
        );
    }

    public function findByTrackingNumber(string $trackingNumber): ?ShipmentResponse
    {
        $model = Shipment::query()->where('tracking_number', $trackingNumber)->first();

        if ($model === null) {
            return null;
        }

        return $this->hydrate($model);
    }

    public function updateStatus(string $trackingNumber, ShipmentStatus $status): void
    {
        Shipment::query()
            ->where('tracking_number', $trackingNumber)
            ->update(['status' => $status->value]);
    }

    public function findByCarrier(Carrier $carrier, int $limit = 100): array
    {
        return Shipment::query()
            ->where('carrier', $carrier->value)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Shipment $model) => $this->hydrate($model))
            ->all();
    }

    private function hydrate(Shipment $model): ShipmentResponse
    {
        return new ShipmentResponse(
            success: $model->error_code === null,
            carrier: Carrier::from((string) $model->carrier->value),
            status: ShipmentStatus::from((string) $model->status->value),
            trackingNumber: $model->tracking_number,
            carrierReferenceId: $model->carrier_reference_id,
            barcode: $model->barcode,
            labelUrl: $model->label_url,
            shippingCost: $model->shipping_cost !== null
                ? new Money((int) $model->shipping_cost, Currency::from((string) $model->currency))
                : null,
            errorCode: $model->error_code,
            errorMessage: $model->error_message,
            rawResponse: is_array($model->raw_response) ? $model->raw_response : [],
        );
    }
}
