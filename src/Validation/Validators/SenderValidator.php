<?php

declare(strict_types=1);

namespace TrueCargo\Validation\Validators;

use TrueCargo\Validation\ValidatorInterface;
use TrueCargo\ValueObjects\Sender;

final class SenderValidator implements ValidatorInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>>
     */
    public function validate(array $data): array
    {
        $sender = $data['sender'] ?? null;

        if (! $sender instanceof Sender) {
            return ['sender' => ['Gönderici gereklidir ve Sender örneği olmalıdır.']];
        }

        return [];
    }
}
