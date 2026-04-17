<?php

declare(strict_types=1);

namespace TrueCargo\Carriers\PttKargo;

use TrueCargo\Contracts\HashGeneratorInterface;

final class PttKargoHashGenerator implements HashGeneratorInterface
{
    public function generate(array $data, array $credentials): string
    {
        return '';
    }

    public function verify(array $data, string $receivedHash, array $credentials): bool
    {
        return false;
    }
}
