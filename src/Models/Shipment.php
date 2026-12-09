<?php

declare(strict_types=1);

namespace TrueCargo\Models;

use Illuminate\Database\Eloquent\Model;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\PaymentType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Enums\ShipmentStatus;

/**
 * @property string|null $reference_number
 * @property string|null $tracking_number
 * @property Carrier $carrier
 * @property ShipmentStatus $status
 * @property string|null $service_type
 * @property array<string, mixed>|null $raw_response
 * @property array<string, mixed>|null $metadata
 */
final class Shipment extends Model
{
    protected $table = 'truecargo_shipments';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'carrier' => Carrier::class,
            'status' => ShipmentStatus::class,
            'service_type' => ServiceType::class,
            'payment_type' => PaymentType::class,
            'total_weight' => 'float',
            'total_desi' => 'float',
            'package_count' => 'integer',
            'cod_amount' => 'integer',
            'shipping_cost' => 'integer',
            'delivered_at' => 'datetime',
            'raw_response' => 'array',
            'metadata' => 'array',
        ];
    }
}
