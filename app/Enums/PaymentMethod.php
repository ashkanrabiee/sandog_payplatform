<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Wallet       = 'wallet';
    case Manual       = 'manual';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Wallet       => 'کیف پول',
            self::Manual       => 'دستی',
            self::BankTransfer => 'انتقال بانکی',
        };
    }
}
