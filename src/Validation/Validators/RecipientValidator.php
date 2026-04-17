<?php

declare(strict_types=1);

namespace TrueCargo\Validation\Validators;

use TrueCargo\Validation\ValidatorInterface;
use TrueCargo\ValueObjects\Recipient;

final class RecipientValidator implements ValidatorInterface
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, list<string>>
     */
    public function validate(array $data): array
    {
        $recipient = $data['recipient'] ?? null;

        if (! $recipient instanceof Recipient) {
            return ['recipient' => ['Alıcı gereklidir ve Recipient örneği olmalıdır.']];
        }

        return [];
    }
}
