<?php

declare(strict_types=1);

namespace TrueCargo\Exceptions;

class ValidationException extends TrueCargoException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, null, 0, $previous);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function withErrors(array $errors): self
    {
        $firstField = array_key_first($errors);
        $firstMessage = $firstField !== null && $errors[$firstField] !== []
            ? $errors[$firstField][0]
            : 'Doğrulama başarısız.';

        return new self($firstMessage, $errors);
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
