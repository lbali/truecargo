<?php

declare(strict_types=1);

namespace TrueCargo\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use TrueCargo\Providers\TrueCargoServiceProvider;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [TrueCargoServiceProvider::class];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return [
            'TrueCargo' => \TrueCargo\Facades\TrueCargo::class,
        ];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('truecargo.default', 'test_yurtici');
        $app['config']->set('truecargo.shipment_logging', false);
        $app['config']->set('truecargo.carriers.test_yurtici', [
            'driver' => 'yurtici',
            'endpoint' => 'https://test.example.com/KObisunum/wsShippingOrder.asmx',
            'username' => 'test_user',
            'password' => 'test_pass',
            'language' => 'TR',
        ]);
        $app['config']->set('truecargo.carriers.test_aras', [
            'driver' => 'aras',
            'endpoint' => 'https://test.example.com/arascargoservice.asmx',
            'username' => 'test_user',
            'password' => 'test_pass',
            'customer_code' => 'TEST001',
            'webhook_secret' => 'test_secret',
        ]);
    }

    protected function fixturePath(string $path): string
    {
        return __DIR__.'/Fixtures/'.$path;
    }

    protected function loadFixture(string $path): string
    {
        $content = file_get_contents($this->fixturePath($path));

        if ($content === false) {
            throw new \RuntimeException("Fixture yüklenemedi: {$path}");
        }

        return $content;
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadJsonFixture(string $path): array
    {
        $decoded = json_decode($this->loadFixture($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new \RuntimeException("Geçersiz JSON fixture: {$path}");
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
