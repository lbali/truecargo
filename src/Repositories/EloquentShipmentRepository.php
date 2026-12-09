<?php

declare(strict_types=1);

namespace TrueCargo\Repositories;

use Illuminate\Database\Eloquent\Collection;
use TrueCargo\Contracts\ShipmentRepositoryInterface;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\Currency;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Models\Shipment;
use TrueCargo\Support\SensitiveDataRedactor;
use TrueCargo\ValueObjects\Money;

final class EloquentShipmentRepository implements ShipmentRepositoryInterface
{
    /**
     * @param  bool  $maskRawResponse  Ham yanıtı depoya yazmadan önce
     *                                 SensitiveDataRedactor'dan geçirir.
     *                                 Varsayılan: true (güvenli).
     * @param  bool  $storeRawResponse  raw_response sütununu hiç yazma
     *                                  (daha katı güvenlik). Varsayılan: true.
     */
    public function __construct(
        private readonly bool $maskRawResponse = true,
        private readonly bool $storeRawResponse = true,
    ) {}

    /**
     * @param  string|null  $referenceNumber  Gönderinin sipariş/referans numarası.
     *                                        ShipmentResponse bunu taşımadığı için
     *                                        isteğe bağlı olarak ayrıca verilir;
     *                                        null ise mevcut değer korunur.
     */
    public function persist(ShipmentResponse $response, ?string $referenceNumber = null): void
    {
        if ($response->trackingNumber === null) {
            return;
        }

        $attributes = [
            'carrier' => $response->carrier->value,
            'carrier_reference_id' => $response->carrierReferenceId,
            'barcode' => $response->barcode,
            'status' => $response->status->value,
            'shipping_cost' => $response->shippingCost?->toMinor(),
            'currency' => $response->shippingCost?->currency->value ?? Currency::TRY->value,
            'error_code' => $response->errorCode,
            'error_message' => $response->errorMessage,
            'label_url' => $response->labelUrl,
        ];

        if ($referenceNumber !== null) {
            $attributes['reference_number'] = $referenceNumber;
        }

        if ($this->storeRawResponse) {
            $attributes['raw_response'] = $this->maskRawResponse
                ? SensitiveDataRedactor::redact($response->rawResponse)
                : $response->rawResponse;
        }

        Shipment::query()->updateOrCreate(
            ['tracking_number' => $response->trackingNumber],
            $attributes,
        );
    }

    public function findByTrackingNumber(string $trackingNumber): ?ShipmentResponse
    {
        /** @var Shipment|null $model */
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
        /** @var Collection<int, Shipment> $models */
        $models = Shipment::query()
            ->where('carrier', $carrier->value)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return array_values($models->map(fn (Shipment $model): ShipmentResponse => $this->hydrate($model))->all());
    }

    private function hydrate(Shipment $model): ShipmentResponse
    {
        $carrierAttr = $model->getAttribute('carrier');
        $carrierValue = $carrierAttr instanceof Carrier ? $carrierAttr->value : (string) $carrierAttr;

        $statusAttr = $model->getAttribute('status');
        $statusValue = $statusAttr instanceof ShipmentStatus ? $statusAttr->value : (string) $statusAttr;

        $shippingCost = $model->getAttribute('shipping_cost');
        $currency = Currency::from((string) ($model->getAttribute('currency') ?? Currency::TRY->value));

        $rawResponseAttr = $model->getAttribute('raw_response');
        /** @var array<string, mixed> $rawResponse */
        $rawResponse = is_array($rawResponseAttr) ? $rawResponseAttr : [];

        return new ShipmentResponse(
            success: $model->getAttribute('error_code') === null,
            carrier: Carrier::from($carrierValue),
            status: ShipmentStatus::from($statusValue),
            trackingNumber: (string) $model->getAttribute('tracking_number'),
            carrierReferenceId: $model->getAttribute('carrier_reference_id'),
            barcode: $model->getAttribute('barcode'),
            labelUrl: $model->getAttribute('label_url'),
            shippingCost: $shippingCost !== null ? new Money((int) $shippingCost, $currency) : null,
            errorCode: $model->getAttribute('error_code'),
            errorMessage: $model->getAttribute('error_message'),
            rawResponse: $rawResponse,
        );
    }
}
