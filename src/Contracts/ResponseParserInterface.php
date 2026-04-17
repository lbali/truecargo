<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingResult;

interface ResponseParserInterface
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseShipmentResponse(array $rawResponse): ShipmentResponse;

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseCancelResponse(array $rawResponse): ShipmentResponse;

    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function parseTrackingResponse(array $rawResponse, string $trackingNumber): TrackingResult;
}
