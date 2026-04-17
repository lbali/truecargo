<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

use TrueCargo\DataTransferObjects\TrackingResult;

interface TrackingInterface
{
    public function track(string $trackingNumber): TrackingResult;

    /**
     * @param  list<string>  $trackingNumbers
     * @return array<string, TrackingResult>
     */
    public function trackMany(array $trackingNumbers): array;
}
