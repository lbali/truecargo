<?php

declare(strict_types=1);

namespace TrueCargo\Serializers;

use TrueCargo\Contracts\SerializerInterface;

final class FormSerializer implements SerializerInterface
{
    public function __construct(
        private readonly string $contentType = 'application/x-www-form-urlencoded',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function serialize(array $data): string
    {
        return http_build_query($data, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array<string, mixed>
     */
    public function deserialize(string $body): array
    {
        $result = [];
        parse_str($body, $result);

        $stringKeyed = [];
        foreach ($result as $key => $value) {
            $stringKeyed[(string) $key] = $value;
        }

        return $stringKeyed;
    }

    public function contentType(): string
    {
        return $this->contentType;
    }
}
