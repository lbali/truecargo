<?php

declare(strict_types=1);

namespace TrueCargo\Decorators;

use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\WebhookInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\RateRequest;
use TrueCargo\DataTransferObjects\RateResponse;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\DataTransferObjects\WebhookPayload;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Exceptions\CarrierException;

/**
 * Retry decorator.
 *
 * ÖNEMLİ: createShipment() idempotent DEĞİLDİR — aynı istek tekrarlandığında
 * sağlayıcıda çift gönderi oluşabilir. Bu sebeple yalnızca okuma işlemleri
 * (track, getRate) yeniden denenir. cancelShipment sağlayıcıya göre değişir
 * (çoğunda idempotent), bu yüzden varsayılan olarak denenmez. 4xx istemci
 * hataları (408 ve 429 hariç) hiç yeniden denenmez.
 */
final class RetryCarrier implements CarrierInterface, WebhookInterface
{
    public function __construct(
        private readonly CarrierInterface $inner,
        private readonly int $maxAttempts = 2,
        private readonly int $delayMs = 500,
    ) {
        if ($this->maxAttempts < 1) {
            throw new \InvalidArgumentException('maxAttempts en az 1 olmalıdır.');
        }

        if ($this->delayMs < 0) {
            throw new \InvalidArgumentException('delayMs negatif olamaz.');
        }
    }

    public function carrier(): Carrier
    {
        return $this->inner->carrier();
    }

    /**
     * ASLA retry edilmez — idempotent değil.
     */
    public function createShipment(ShipmentRequest $request): ShipmentResponse
    {
        return $this->inner->createShipment($request);
    }

    /**
     * ASLA retry edilmez — sağlayıcıya göre idempotency garanti değil.
     */
    public function cancelShipment(CancelRequest $request): ShipmentResponse
    {
        return $this->inner->cancelShipment($request);
    }

    public function track(string $trackingNumber): TrackingResult
    {
        return $this->retry(fn () => $this->inner->track($trackingNumber));
    }

    public function getRate(RateRequest $request): RateResponse
    {
        return $this->retry(fn () => $this->inner->getRate($request));
    }

    public function supportsServiceType(ServiceType $type): bool
    {
        return $this->inner->supportsServiceType($type);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function validateWebhookPayload(array $payload, array $headers = [], string $rawBody = ''): bool
    {
        if (! $this->inner instanceof WebhookInterface) {
            return false;
        }

        return $this->inner->validateWebhookPayload($payload, $headers, $rawBody);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string|list<string>>  $headers
     */
    public function parseWebhookPayload(array $payload, array $headers = []): WebhookPayload
    {
        if (! $this->inner instanceof WebhookInterface) {
            throw new \BadMethodCallException('Sarılı sağlayıcı webhook desteklemiyor.');
        }

        return $this->inner->parseWebhookPayload($payload, $headers);
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $operation
     * @return T
     */
    private function retry(\Closure $operation): mixed
    {
        $attempts = 0;
        $lastException = null;

        while ($attempts < $this->maxAttempts) {
            try {
                return $operation();
            } catch (CarrierException $e) {
                if (! $this->isRetryable($e)) {
                    throw $e;
                }

                $lastException = $e;
                $attempts++;

                if ($attempts < $this->maxAttempts && $this->delayMs > 0) {
                    usleep($this->delayMs * 1000);
                }
            }
        }

        // maxAttempts >= 1 yapıcıda zorunlu → döngü en az bir kez çalışır →
        // buraya ulaştıysak kesinlikle yakalanmış bir exception var.
        throw $lastException;
    }

    /**
     * Yalnızca geçici hatalar yeniden denenir: ağ/bağlantı hataları (HTTP kodu
     * taşımaz, code = 0), 5xx, 408 Request Timeout ve 429 Too Many Requests.
     * Diğer 4xx yanıtları istemci hatasıdır; tekrar denemek sonucu değiştirmez.
     */
    private function isRetryable(CarrierException $e): bool
    {
        $status = $e->getCode();

        if ($status < 400 || $status > 499) {
            return true;
        }

        return $status === 408 || $status === 429;
    }
}
