<?php

declare(strict_types=1);

namespace TrueCargo\Validation;

use TrueCargo\Exceptions\ValidationException;
use TrueCargo\Validation\Validators\PackageValidator;
use TrueCargo\Validation\Validators\RecipientValidator;
use TrueCargo\Validation\Validators\SenderValidator;
use TrueCargo\Validation\Validators\ServiceTypeValidator;

final class ValidationPipeline
{
    /** @var list<ValidatorInterface> */
    private array $validators;

    public function __construct(ValidatorInterface ...$validators)
    {
        $this->validators = array_values($validators);
    }

    public static function default(): self
    {
        return new self(
            new SenderValidator(),
            new RecipientValidator(),
            new PackageValidator(),
            new ServiceTypeValidator(),
        );
    }

    /**
     * Tüm doğrulayıcıları çalıştırır; kısa devre yapmaz — tüm hataları toplar.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function validate(array $data): void
    {
        $allErrors = [];

        foreach ($this->validators as $validator) {
            $errors = $validator->validate($data);
            if ($errors !== []) {
                $allErrors = array_merge_recursive($allErrors, $errors);
            }
        }

        if ($allErrors !== []) {
            throw ValidationException::withErrors($allErrors);
        }
    }
}
