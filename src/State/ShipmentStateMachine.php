<?php

declare(strict_types=1);

namespace TrueCargo\State;

use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Exceptions\InvalidStateTransitionException;

/**
 * Gönderi durum makinesi.
 *
 * Geçerli geçişler:
 *   Created → PickedUp | Cancelled
 *   PickedUp → InTransit | Returned | Failed
 *   InTransit → AtBranch | OutForDelivery | Returned | Failed
 *   AtBranch → OutForDelivery | InTransit | Returned
 *   OutForDelivery → Delivered | Returned | Failed
 *   Delivered → (terminal)
 *   Returned → (terminal)
 *   Cancelled → (terminal)
 *   Failed → (terminal)
 *   Unknown → herhangi bir duruma geçiş serbest (webhook sonrası keşif)
 */
final class ShipmentStateMachine
{
    /** @var array<string, list<ShipmentStatus>> */
    private static array $transitions = [];

    public static function canTransition(ShipmentStatus $from, ShipmentStatus $to): bool
    {
        if ($from === $to) {
            return true;
        }

        if ($from === ShipmentStatus::Unknown) {
            return true;
        }

        if ($from->isTerminal()) {
            return false;
        }

        $allowed = self::transitions()[$from->value] ?? [];

        return in_array($to, $allowed, true);
    }

    public static function assertTransition(ShipmentStatus $from, ShipmentStatus $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw new InvalidStateTransitionException(sprintf(
                'Geçersiz durum geçişi: %s → %s',
                $from->value,
                $to->value,
            ));
        }
    }

    /**
     * @return array<string, list<ShipmentStatus>>
     */
    public static function transitions(): array
    {
        if (self::$transitions !== []) {
            return self::$transitions;
        }

        return self::$transitions = [
            ShipmentStatus::Created->value => [
                ShipmentStatus::PickedUp,
                ShipmentStatus::Cancelled,
            ],
            ShipmentStatus::PickedUp->value => [
                ShipmentStatus::InTransit,
                ShipmentStatus::Returned,
                ShipmentStatus::Failed,
            ],
            ShipmentStatus::InTransit->value => [
                ShipmentStatus::AtBranch,
                ShipmentStatus::OutForDelivery,
                ShipmentStatus::Returned,
                ShipmentStatus::Failed,
            ],
            ShipmentStatus::AtBranch->value => [
                ShipmentStatus::OutForDelivery,
                ShipmentStatus::InTransit,
                ShipmentStatus::Returned,
            ],
            ShipmentStatus::OutForDelivery->value => [
                ShipmentStatus::Delivered,
                ShipmentStatus::Returned,
                ShipmentStatus::Failed,
            ],
        ];
    }
}
