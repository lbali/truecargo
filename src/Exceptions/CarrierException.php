<?php

declare(strict_types=1);

namespace TrueCargo\Exceptions;

class CarrierException extends TrueCargoException
{
    public static function unexpectedResponse(string $carrierName, string $rawResponse): self
    {
        return new self(
            message: sprintf(
                '%s sağlayıcısından beklenmeyen yanıt: %s',
                $carrierName,
                self::truncate($rawResponse),
            ),
            carrierErrorCode: 'UNEXPECTED_RESPONSE',
        );
    }

    public static function httpError(string $carrierName, int $statusCode, string $body): self
    {
        return new self(
            message: sprintf(
                '%s sağlayıcısı HTTP %d ile yanıt verdi: %s',
                $carrierName,
                $statusCode,
                self::truncate($body),
            ),
            carrierErrorCode: (string) $statusCode,
            code: $statusCode,
        );
    }

    public static function apiError(string $carrierName, string $errorCode, string $message): self
    {
        return new self(
            message: sprintf('%s: %s', $carrierName, $message),
            carrierErrorCode: $errorCode,
        );
    }

    private static function truncate(string $value): string
    {
        if (mb_strlen($value) <= 200) {
            return $value;
        }

        return mb_substr($value, 0, 200).'…';
    }
}
