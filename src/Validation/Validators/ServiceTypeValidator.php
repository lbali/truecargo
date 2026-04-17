<?php

declare(strict_types=1);

namespace TrueCargo\Validation\Validators;

use TrueCargo\Enums\ServiceType;
use TrueCargo\Validation\ValidatorInterface;

final class ServiceTypeValidator implements ValidatorInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>>
     */
    public function validate(array $data): array
    {
        $serviceType = $data['serviceType'] ?? null;

        if ($serviceType !== null && ! $serviceType instanceof ServiceType) {
            return ['serviceType' => ['Servis türü ServiceType enum değeri olmalıdır.']];
        }

        return [];
    }
}
