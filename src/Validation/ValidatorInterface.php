<?php

declare(strict_types=1);

namespace TrueCargo\Validation;

interface ValidatorInterface
{
    /**
     * Verilen veriyi doğrular.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>> Alan adına göre doğrulama hataları.
     */
    public function validate(array $data): array;
}
