<?php

declare(strict_types=1);

namespace TrueCargo\Contracts;

interface HashGeneratorInterface
{
    /**
     * Sağlayıcı isteğinin gövdesi için imza/hash üretir.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $credentials
     */
    public function generate(array $data, array $credentials): string;

    /**
     * Sağlayıcıdan gelen bir yanıtın veya webhook yükünün imzasını doğrular.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $credentials
     */
    public function verify(array $data, string $receivedHash, array $credentials): bool;
}
