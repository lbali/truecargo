<?php

declare(strict_types=1);

namespace TrueCargo\Tests\Feature\Repositories;

use Illuminate\Foundation\Application;
use PHPUnit\Framework\Attributes\Test;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Models\Shipment;
use TrueCargo\Repositories\EloquentShipmentRepository;
use TrueCargo\Tests\TestCase;

final class EloquentShipmentRepositoryTest extends TestCase
{
    #[Test]
    public function referans_numarası_olmadan_gönderi_yanıtı_kaydedilir(): void
    {
        $repository = new EloquentShipmentRepository;

        $repository->persist($this->response('YK1234567890'));

        $found = $repository->findByTrackingNumber('YK1234567890');

        $this->assertNotNull($found);
        $this->assertSame(Carrier::Yurtici, $found->carrier);
        $this->assertSame(ShipmentStatus::Created, $found->status);
        $this->assertSame('REF-CARRIER-1', $found->carrierReferenceId);
        $this->assertNull(Shipment::query()->where('tracking_number', 'YK1234567890')->value('reference_number'));
    }

    #[Test]
    public function referans_numarası_verilirse_yazılır_ve_sonraki_güncellemede_korunur(): void
    {
        $repository = new EloquentShipmentRepository;

        $repository->persist($this->response('YK555'), 'SIPARIS-42');
        $repository->persist($this->response('YK555', ShipmentStatus::InTransit));

        /** @var Shipment $model */
        $model = Shipment::query()->where('tracking_number', 'YK555')->firstOrFail();

        $this->assertSame('SIPARIS-42', $model->reference_number);
        $this->assertSame(ShipmentStatus::InTransit, $model->status);
        $this->assertSame(1, Shipment::query()->count());
    }

    #[Test]
    public function ham_yanıt_maskelenerek_yazılır(): void
    {
        $repository = new EloquentShipmentRepository;

        $repository->persist(new ShipmentResponse(
            success: true,
            carrier: Carrier::Yurtici,
            status: ShipmentStatus::Created,
            trackingNumber: 'YK777',
            rawResponse: ['phone' => '5551234567', 'outResult' => '0'],
        ));

        /** @var Shipment $model */
        $model = Shipment::query()->where('tracking_number', 'YK777')->firstOrFail();

        $this->assertIsArray($model->raw_response);
        $this->assertNotSame('5551234567', $model->raw_response['phone']);
        $this->assertSame('0', $model->raw_response['outResult']);
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../../database/migrations');
    }

    private function response(string $trackingNumber, ShipmentStatus $status = ShipmentStatus::Created): ShipmentResponse
    {
        return new ShipmentResponse(
            success: true,
            carrier: Carrier::Yurtici,
            status: $status,
            trackingNumber: $trackingNumber,
            carrierReferenceId: 'REF-CARRIER-1',
            barcode: $trackingNumber,
            rawResponse: ['outResult' => '0'],
        );
    }
}
