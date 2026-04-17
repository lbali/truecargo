<?php

declare(strict_types=1);

namespace TrueCargo\Enums;

enum PaymentType: string
{
    case SenderPays = 'sender_pays';
    case RecipientPays = 'recipient_pays';
    case ThirdPartyPays = 'third_party_pays';
    case CashOnDelivery = 'cash_on_delivery';

    public function label(): string
    {
        return match ($this) {
            self::SenderPays => 'Gönderici Öder',
            self::RecipientPays => 'Alıcı Öder',
            self::ThirdPartyPays => 'Üçüncü Taraf Öder',
            self::CashOnDelivery => 'Kapıda Ödeme',
        };
    }
}
