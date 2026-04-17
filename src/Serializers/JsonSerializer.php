<?php

declare(strict_types=1);

namespace TrueCargo\Serializers;

use TrueCargo\Contracts\SerializerInterface;
use TrueCargo\Exceptions\CarrierException;

final class JsonSerializer implements SerializerInterface
{
    public function __construct(
        private readonly string $carrierName = 'Unknown',
        private readonly string $contentType = 'application/json',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function serialize(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @return array<string, mixed>
     */
    public function deserialize(string $body): array
    {
        $decoded = json_decode($body, true);

        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            throw CarrierException::unexpectedResponse($this->carrierName, $body);
        }

        if (! is_array($decoded)) {
            throw CarrierException::unexpectedResponse($this->carrierName, $body);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    public function contentType(): string
    {
        return $this->contentType;
    }
}
