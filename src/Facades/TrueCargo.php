<?php

declare(strict_types=1);

namespace TrueCargo\Facades;

use Illuminate\Support\Facades\Facade;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\ShipmentRepositoryInterface;
use TrueCargo\TrueCargoManager;

/**
 * @method static CarrierInterface carrier(?string $name = null)
 * @method static ShipmentRepositoryInterface repository()
 * @method static list<string> configuredCarriers()
 *
 * @see TrueCargoManager
 */
final class TrueCargo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TrueCargoManager::class;
    }
}
