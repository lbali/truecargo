<?php

declare(strict_types=1);

namespace TrueCargo\Support;

use Illuminate\Contracts\Events\Dispatcher as LaravelDispatcher;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Laravel'in event dispatcher'ını PSR-14 arayüzüne uyarlayan ince adapter.
 *
 * TrueCargo çekirdeği PSR-14 kullanır; Laravel native event sistemine bağlı
 * uygulamalarda bu adapter otomatik olarak ServiceProvider tarafından
 * bağlanır. Böylece `Event::listen(...)` ve `Event::fake()` gibi Laravel
 * API'leri tam olarak çalışır.
 */
final class LaravelEventDispatcherAdapter implements EventDispatcherInterface
{
    public function __construct(
        private readonly LaravelDispatcher $dispatcher,
    ) {}

    public function dispatch(object $event): object
    {
        $this->dispatcher->dispatch($event);

        return $event;
    }
}
