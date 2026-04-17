<?php

declare(strict_types=1);

namespace TrueCargo\Exceptions;

class InvalidConfigurationException extends TrueCargoException
{
    public static function carrierNotConfigured(string $carrier): self
    {
        return new self(
            message: sprintf('"%s" sağlayıcısı için kayıt veya yapılandırma bulunamadı.', $carrier),
            carrierErrorCode: 'CARRIER_NOT_CONFIGURED',
        );
    }

    public static function missingKey(string $carrier, string $key): self
    {
        return new self(
            message: sprintf('%s sağlayıcısı için zorunlu "%s" ayarı eksik.', $carrier, $key),
            carrierErrorCode: 'MISSING_CONFIG_KEY',
        );
    }

    public static function noDefault(): self
    {
        return new self(
            message: 'Varsayılan sağlayıcı belirlenmemiş — truecargo.default ayarını tanımlayın.',
            carrierErrorCode: 'NO_DEFAULT_CARRIER',
        );
    }
}
