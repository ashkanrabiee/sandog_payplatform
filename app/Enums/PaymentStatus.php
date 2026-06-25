<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending       = 'pending';
    case Paid          = 'paid';
    case Overdue       = 'overdue';
    case PartiallyPaid = 'partially_paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending       => 'در انتظار پرداخت',
            self::Paid          => 'پرداخت شده',
            self::Overdue       => 'معوق',
            self::PartiallyPaid => 'پرداخت جزئی',
        };
    }
}
