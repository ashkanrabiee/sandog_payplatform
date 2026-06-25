<?php

namespace App\Enums;

enum TransactionType: string
{
    case ContributionPayment = 'contribution_payment';
    case LoanReceived        = 'loan_received';
    case Adjustment          = 'adjustment';
    case Refund              = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::ContributionPayment => 'پرداخت قسط',
            self::LoanReceived        => 'دریافت وام',
            self::Adjustment          => 'تعدیل',
            self::Refund              => 'بازگشت وجه',
        };
    }
}
