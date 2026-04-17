<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Unit\State;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Exceptions\InvalidStateTransitionException;
use TrueCargo\State\ShipmentStateMachine;

final class ShipmentStateMachineTest extends TestCase
{
    #[Test]
    public function created_picked_up_a_geçebilir(): void
    {
        $this->assertTrue(ShipmentStateMachine::canTransition(
            ShipmentStatus::Created,
            ShipmentStatus::PickedUp,
        ));
    }

    #[Test]
    public function delivered_durumu_terminaldir(): void
    {
        $this->assertFalse(ShipmentStateMachine::canTransition(
            ShipmentStatus::Delivered,
            ShipmentStatus::InTransit,
        ));
    }

    #[Test]
    public function aynı_duruma_geçiş_serbesttir(): void
    {
        $this->assertTrue(ShipmentStateMachine::canTransition(
            ShipmentStatus::InTransit,
            ShipmentStatus::InTransit,
        ));
    }

    #[Test]
    public function unknown_durumundan_herhangi_bir_duruma_geçilebilir(): void
    {
        $this->assertTrue(ShipmentStateMachine::canTransition(
            ShipmentStatus::Unknown,
            ShipmentStatus::Delivered,
        ));
    }

    #[Test]
    public function geçersiz_geçiş_exception_fırlatır(): void
    {
        $this->expectException(InvalidStateTransitionException::class);

        ShipmentStateMachine::assertTransition(
            ShipmentStatus::Delivered,
            ShipmentStatus::InTransit,
        );
    }

    #[Test]
    public function out_for_delivery_dan_teslim_veya_iade_ya_geçilebilir(): void
    {
        $this->assertTrue(ShipmentStateMachine::canTransition(
            ShipmentStatus::OutForDelivery,
            ShipmentStatus::Delivered,
        ));
        $this->assertTrue(ShipmentStateMachine::canTransition(
            ShipmentStatus::OutForDelivery,
            ShipmentStatus::Returned,
        ));
    }
}
