<?php

declare(strict_types=1);

namespace TrueCargo\Exceptions;

abstract class TrueCargoException extends \RuntimeException
{
    public function __construct(
        string $message = '',
        public readonly ?string $carrierErrorCode = null,
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
