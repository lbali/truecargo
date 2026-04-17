<?php

declare(strict_types=1);

namespace TrueCargo\Carriers;

use GuzzleHttp\Psr7\Request;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use TrueCargo\Contracts\CarrierInterface;
use TrueCargo\Contracts\HashGeneratorInterface;
use TrueCargo\Contracts\ResponseParserInterface;
use TrueCargo\Contracts\SerializerInterface;
use TrueCargo\DataTransferObjects\CancelRequest;
use TrueCargo\DataTransferObjects\RateRequest;
use TrueCargo\DataTransferObjects\RateResponse;
use TrueCargo\DataTransferObjects\ShipmentRequest;
use TrueCargo\DataTransferObjects\ShipmentResponse;
use TrueCargo\DataTransferObjects\TrackingResult;
use TrueCargo\Enums\Carrier;
use TrueCargo\Enums\OperationType;
use TrueCargo\Enums\ServiceType;
use TrueCargo\Enums\ShipmentStatus;
use TrueCargo\Exceptions\CarrierException;
use TrueCargo\Exceptions\UnsupportedOperationException;

abstract class AbstractCarrier implements CarrierInterface
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        protected readonly array $config,
        protected readonly SerializerInterface $serializer,
        protected readonly HashGeneratorInterface $hashGenerator,
        protected readonly ResponseParserInterface $responseParser,
        protected readonly ClientInterface $httpClient,
        protected readonly ?RequestFactoryInterface $requestFactory = null,
        protected readonly ?StreamFactoryInterface $streamFactory = null,
    ) {}

    // ─── Template Method: Gönderi Oluşturma ──────────────────

    final public function createShipment(ShipmentRequest $request): ShipmentResponse
    {
        $parameters = $this->buildCreateParameters($request);

        $raw = $this->executeRequest($parameters, OperationType::CreateShipment);

        return $this->responseParser->parseShipmentResponse($raw);
    }

    // ─── Template Method: Gönderi İptali ─────────────────────

    final public function cancelShipment(CancelRequest $request): ShipmentResponse
    {
        $parameters = $this->buildCancelParameters($request);

        $raw = $this->executeRequest($parameters, OperationType::CancelShipment);

        return $this->responseParser->parseCancelResponse($raw);
    }

    // ─── Template Method: Kargo Takibi ───────────────────────

    final public function track(string $trackingNumber): TrackingResult
    {
        if (trim($trackingNumber) === '') {
            throw new \InvalidArgumentException('Takip numarası boş olamaz.');
        }

        $parameters = $this->buildTrackParameters($trackingNumber);

        $raw = $this->executeRequest($parameters, OperationType::Track);

        return $this->responseParser->parseTrackingResponse($raw, $trackingNumber);
    }

    // ─── Template Method: Ücretlendirme (varsayılan desteklenmiyor) ──

    public function getRate(RateRequest $request): RateResponse
    {
        throw new UnsupportedOperationException(
            sprintf('%s sağlayıcısı ücretlendirme sorgusunu desteklemiyor.', $this->carrier()->label()),
        );
    }

    public function supportsServiceType(ServiceType $type): bool
    {
        return in_array($type, $this->supportedServiceTypes(), true);
    }

    // ─── Alt sınıfların uygulayacağı soyut kancalar ──────────

    abstract public function carrier(): Carrier;

    // ─── Çekirdek yürütme motoru ─────────────────────────────

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    protected function executeRequest(array $parameters, OperationType $operation): array
    {
        try {
            $hash = $this->hashGenerator->generate($parameters, $this->credentials());
            $parameters = $this->applyHash($parameters, $hash);

            $headers = $this->buildHttpHeaders($parameters, $operation);

            // Serileştirmeden önce `_` ile başlayan dahili anahtarları çıkar
            $parameters = array_filter(
                $parameters,
                static fn (string $key): bool => ! str_starts_with($key, '_'),
                ARRAY_FILTER_USE_KEY,
            );

            $payload = $this->serializer->serialize($parameters);

            $rawResponse = $this->sendRequest($payload, $this->endpointFor($operation), $headers);

            return $this->serializer->deserialize($rawResponse);
        } catch (CarrierException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new CarrierException(
                message: sprintf(
                    '%s sağlayıcısına bağlantı başarısız: %s',
                    $this->carrier()->value,
                    $e->getMessage(),
                ),
                previous: $e,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, string>
     */
    protected function buildHttpHeaders(array $parameters, OperationType $operation): array
    {
        return [];
    }

    /**
     * İşleme özel farklı URL kullanan sağlayıcılar override eder.
     * Varsayılan: tüm işlemler için endpoint() döner.
     */
    protected function endpointFor(OperationType $operation): string
    {
        return $this->endpoint();
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function buildCreateParameters(ShipmentRequest $request): array;

    /**
     * @return array<string, mixed>
     */
    abstract protected function buildCancelParameters(CancelRequest $request): array;

    /**
     * @return array<string, mixed>
     */
    abstract protected function buildTrackParameters(string $trackingNumber): array;

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    abstract protected function applyHash(array $parameters, string $hash): array;

    /**
     * @return array<string, mixed>
     */
    abstract protected function credentials(): array;

    abstract protected function endpoint(): string;

    /**
     * @return list<ServiceType>
     */
    abstract protected function supportedServiceTypes(): array;

    // ─── Yardımcılar ─────────────────────────────────────────

    protected function mapStatus(string $carrierStatus): ShipmentStatus
    {
        return ShipmentStatus::Unknown;
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function sendRequest(string $payload, string $url, array $headers = []): string
    {
        $allHeaders = array_merge(
            ['Content-Type' => $this->serializer->contentType()],
            $headers,
        );

        if ($this->requestFactory !== null && $this->streamFactory !== null) {
            $request = $this->requestFactory->createRequest('POST', $url);
            foreach ($allHeaders as $name => $value) {
                $request = $request->withHeader($name, $value);
            }
            $request = $request->withBody($this->streamFactory->createStream($payload));
        } else {
            $request = new Request(
                'POST',
                $url,
                $allHeaders,
                $payload,
            );
        }

        $response = $this->httpClient->sendRequest($request);

        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($statusCode >= 400) {
            throw CarrierException::httpError($this->carrier()->value, $statusCode, $body);
        }

        return $body;
    }
}
