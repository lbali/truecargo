<?php

declare(strict_types=1);

namespace TrueCargo\Providers;

use GuzzleHttp\Client;
use Illuminate\Contracts\Events\Dispatcher as LaravelDispatcher;
use Illuminate\Support\ServiceProvider;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\ShipmentRepositoryInterface;
use TrueCargo\Factory\CarrierFactory;
use TrueCargo\Repositories\EloquentShipmentRepository;
use TrueCargo\Repositories\NullShipmentRepository;
use TrueCargo\Support\LaravelEventDispatcherAdapter;
use TrueCargo\TrueCargoManager;

/**
 * TrueCargo için Laravel service provider.
 *
 * Bu dosya framework-bağımsız çekirdek ile Laravel container, config, route ve
 * view'leri arasındaki TEK köprüdür. Laravel dışı kullanım için doğrudan
 * TrueCargoManager örneği oluşturun.
 */
final class TrueCargoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/truecargo.php', 'truecargo');

        $this->app->singleton(CarrierFactory::class);

        // Laravel event dispatcher'ını PSR-14 arayüzüne uyarla (bağlı değilse).
        // Böylece Laravel uygulamalarında `Event::listen()` ve `Event::fake()` çalışır.
        if (! $this->app->bound(EventDispatcherInterface::class) && $this->app->bound(LaravelDispatcher::class)) {
            $this->app->bind(EventDispatcherInterface::class, function ($app) {
                return new LaravelEventDispatcherAdapter($app->make(LaravelDispatcher::class));
            });
        }

        if (! $this->app->bound(ClientInterface::class)) {
            $this->app->bind(ClientInterface::class, function () {
                $verifySsl = (bool) config('truecargo.verify_ssl', true);

                if (! $verifySsl && $this->app->environment('production')) {
                    throw new \RuntimeException(
                        'TrueCargo: verify_ssl üretim ortamında devre dışı bırakılamaz.',
                    );
                }

                return new Client([
                    'timeout' => (int) config('truecargo.http_timeout', 30),
                    'verify' => $verifySsl,
                ]);
            });
        }

        $this->app->singleton(TrueCargoManager::class, function ($app) {
            /** @var array<string, mixed> $config */
            $config = (array) config('truecargo');

            return new TrueCargoManager(
                config: $config,
                factory: $app->make(CarrierFactory::class),
                httpClient: $app->make(ClientInterface::class),
                logger: $app->bound(LoggerInterface::class) ? $app->make(LoggerInterface::class) : null,
                cache: $app->bound(CacheInterface::class) ? $app->make(CacheInterface::class) : null,
                events: $app->bound(EventDispatcherInterface::class) ? $app->make(EventDispatcherInterface::class) : null,
                repository: $app->make(ShipmentRepositoryInterface::class),
            );
        });

        $this->app->bind(CarrierInterface::class, function ($app) {
            return $app->make(TrueCargoManager::class)->carrier();
        });

        $this->app->bind(ShipmentRepositoryInterface::class, function () {
            if (! config('truecargo.shipment_logging')) {
                return new NullShipmentRepository;
            }

            return new EloquentShipmentRepository(
                maskRawResponse: (bool) config('truecargo.mask_raw_response', true),
                storeRawResponse: (bool) config('truecargo.store_raw_response', true),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/truecargo.php' => config_path('truecargo.php'),
            ], 'truecargo-config');

            $this->publishes([
                __DIR__.'/../../database/migrations/' => database_path('migrations'),
            ], 'truecargo-migrations');

            $this->publishes([
                __DIR__.'/../../resources/views/' => resource_path('views/vendor/truecargo'),
            ], 'truecargo-views');
        }

        $this->loadRoutesFrom(__DIR__.'/../../routes/truecargo.php');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'truecargo');
    }
}
