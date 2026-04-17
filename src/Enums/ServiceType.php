<?php

declare(strict_types=1);

namespace TrueCargo\Enums;

enum ServiceType: string
{
    case Standard = 'standard';
    case Express = 'express';
    case SameDay = 'same_day';
    case NextDay = 'next_day';
    case Economy = 'economy';
    case International = 'international';

    public function label(): string
    {
        return match ($this) {
            self::Standard => 'Standart',
            self::Express => 'Ekspres',
            self::SameDay => 'Aynı Gün',
            self::NextDay => 'Ertesi Gün',
            self::Economy => 'Ekonomik',
            self::International => 'Uluslararası',
        };
    }
}
