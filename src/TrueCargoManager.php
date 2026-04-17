<?php

declare(strict_types=1);

namespace TrueCargo;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\ShipmentRepositoryInterface;
use TrueCargo\Decorators\LoggingCarrier;
use TrueCargo\Decorators\RetryCarrier;
use TrueCargo\Enums\Carrier;
use TrueCargo\Exceptions\InvalidConfigurationException;
use TrueCargo\Factory\CarrierFactory;
use TrueCargo\Repositories\NullShipmentRepository;

/**
 * Framework-bağımsız ana yönetici sınıfı.
 *
 * Laravel ve diğer framework'ler yalnızca bu sınıfı yaratırken gerekli PSR bağımlılıklarını
 * sağlar; TrueCargo'nun çekirdek mantığı hiçbir framework'e bağlı değildir.
 */
final class TrueCargoManager
{
    /** @var array<string, CarrierInterface> */
    private array $carriers = [];

    private readonly ShipmentRepositoryInterface $repository;

    /**
     * @param  array<string, mixed>  $config  Tam truecargo ayar dizisi.
     */
    public function __construct(
        private readonly array $config,
        private readonly CarrierFactory $factory,
        private readonly ClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?CacheInterface $cache = null,
        private readonly ?EventDispatcherInterface $events = null,
        private readonly ?RequestFactoryInterface $requestFactory = null,
        private readonly ?StreamFactoryInterface $streamFactory = null,
        ?ShipmentRepositoryInterface $repository = null,
    ) {
        $this->repository = $repository ?? new NullShipmentRepository;
    }

    /**
     * Ayar adına göre sağlayıcı örneği döner (örn: "yurtici", "aras").
     */
    public function carrier(?string $name = null): CarrierInterface
    {
        $name ??= $this->defaultCarrier();

        return $this->carriers[$name] ??= $this->resolve($name);
    }

    public function repository(): ShipmentRepositoryInterface
    {
        return $this->repository;
    }

    public function logger(): ?LoggerInterface
    {
        return $this->logger;
    }

    public function cache(): ?CacheInterface
    {
        return $this->cache;
    }

    public function events(): ?EventDispatcherInterface
    {
        return $this->events;
    }

    /**
     * PSR-14 dispatcher mevcutsa olayı yayar, aksi halde sessizce yoksayar.
     * Webhook controller ve repository gibi dahili yerlerden çağrılır.
     */
    public function dispatchEvent(object $event): void
    {
        $this->events?->dispatch($event);
    }

    /**
     * @return list<string>
     */
    public function configuredCarriers(): array
    {
        $carriers = $this->config['carriers'] ?? [];

        if (! is_array($carriers)) {
            return [];
        }

        return array_keys($carriers);
    }

    private function resolve(string $name): CarrierInterface
    {
        $carrierConfig = $this->config['carriers'][$name] ?? null;

        if (! is_array($carrierConfig)) {
            throw InvalidConfigurationException::carrierNotConfigured($name);
        }

        $driver = (string) ($carrierConfig['driver'] ?? $name);
        $carrierEnum = Carrier::from($driver);

        $carrier = $this->factory->create(
            carrier: $carrierEnum,
            config: $carrierConfig,
            httpClient: $this->httpClient,
            requestFactory: $this->requestFactory,
            streamFactory: $this->streamFactory,
        );

        // Logging decorator
        $loggingEnabled = $carrierConfig['logging']
            ?? $this->config['logging']
            ?? false;

        if ($loggingEnabled && $this->logger !== null) {
            $carrier = new LoggingCarrier($carrier, $this->logger);
        }

        // Retry decorator — SADECE idempotent işlemleri retry eder
        if (($carrierConfig['retry'] ?? false) === true) {
            $carrier = new RetryCarrier(
                inner: $carrier,
                maxAttempts: (int) ($carrierConfig['retry_attempts'] ?? 2),
                delayMs: (int) ($carrierConfig['retry_delay_ms'] ?? 500),
            );
        }

        return $carrier;
    }

    private function defaultCarrier(): string
    {
        $default = $this->config['default'] ?? null;

        if (! is_string($default) || $default === '') {
            throw InvalidConfigurationException::noDefault();
        }

        return $default;
    }
}
