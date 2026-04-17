<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

interface SerializerInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function serialize(array $data): string;

    /**
     * @return array<string, mixed>
     */
    public function deserialize(string $body): array;

    public function contentType(): string;
}
