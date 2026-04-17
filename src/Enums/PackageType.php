<?php

declare(strict_types=1);

namespace TrueCargo\Enums;

enum PackageType: string
{
    case Parcel = 'parcel';
    case Envelope = 'envelope';
    case Document = 'document';
    case MiniBox = 'mini_box';
    case Pallet = 'pallet';
    case FreightTruck = 'freight_truck';

    public function label(): string
    {
        return match ($this) {
            self::Parcel => 'Koli',
            self::Envelope => 'Zarf',
            self::Document => 'Dosya',
            self::MiniBox => 'Mi (Mini Koli)',
            self::Pallet => 'Palet',
            self::FreightTruck => 'Kamyon Yükü',
        };
    }
}
