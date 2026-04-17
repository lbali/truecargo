<?php

declare(strict_types=1);

namespace TrueCargo\Enums;

enum Carrier: string
{
    case Yurtici = 'yurtici';
    case Aras = 'aras';
    case Mng = 'mng';
    case Ptt = 'ptt';
    case Surat = 'surat';
    case HepsiJet = 'hepsijet';
    case TrendyolExpress = 'trendyolexpress';
    case Sendeo = 'sendeo';
    case KolayGelsin = 'kolaygelsin';
    case Ups = 'ups';
    case Dhl = 'dhl';
    case FedEx = 'fedex';

    public function label(): string
    {
        return match ($this) {
            self::Yurtici => 'Yurtiçi Kargo',
            self::Aras => 'Aras Kargo',
            self::Mng => 'MNG Kargo',
            self::Ptt => 'PTT Kargo',
            self::Surat => 'Sürat Kargo',
            self::HepsiJet => 'HepsiJet',
            self::TrendyolExpress => 'Trendyol Express',
            self::Sendeo => 'Sendeo',
            self::KolayGelsin => 'Kolay Gelsin',
            self::Ups => 'UPS',
            self::Dhl => 'DHL',
            self::FedEx => 'FedEx',
        };
    }
}
