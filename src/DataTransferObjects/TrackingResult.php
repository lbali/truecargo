<?php

declare(strict_types=1);

namespace TrueCargo\DataTransferObjects;

use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;

final readonly class TrackingResult
{
    /**
     * @param  list<TrackingEvent>  $events
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public bool $found,
        public Carrier $carrier,
        public string $trackingNumber,
        public ShipmentStatus $currentStatus,
        public array $events = [],
        public ?\DateTimeImmutable $estimatedDelivery = null,
        public ?\DateTimeImmutable $deliveredAt = null,
        public ?string $recipientName = null,
        public array $rawResponse = [],
    ) {
        foreach ($this->events as $event) {
            if (! $event instanceof TrackingEvent) {
                throw new \InvalidArgumentException('events, TrackingEvent örneklerinden oluşmalıdır.');
            }
        }
    }

    public function latestEvent(): ?TrackingEvent
    {
        return $this->events === [] ? null : $this->events[array_key_last($this->events)];
    }

    public function isDelivered(): bool
    {
        return $this->currentStatus === ShipmentStatus::Delivered;
    }
}
