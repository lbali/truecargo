<?php

declare(strict_types=1);

namespace TrueCargo\Enums;

enum ShipmentStatus: string
{
    case Created = 'created';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case AtBranch = 'at_branch';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Oluşturuldu',
            self::PickedUp => 'Teslim Alındı',
            self::InTransit => 'Transfer Halinde',
            self::AtBranch => 'Şubede',
            self::OutForDelivery => 'Dağıtımda',
            self::Delivered => 'Teslim Edildi',
            self::Returned => 'İade Edildi',
            self::Cancelled => 'İptal Edildi',
            self::Failed => 'Başarısız',
            self::Unknown => 'Bilinmiyor',
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Delivered, self::Returned, self::Cancelled, self::Failed => true,
            default => false,
        };
    }

    public function isInProgress(): bool
    {
        return match ($this) {
            self::PickedUp, self::InTransit, self::AtBranch, self::OutForDelivery => true,
            default => false,
        };
    }
}
