<?php

namespace App\Exceptions;

class PaymentException extends RoscaException
{
    public static function notPayable(): self
    {
        return new self('این پرداخت در وضعیت قابل پرداخت نیست.', 'PAYMENT_NOT_PAYABLE', 422);
    }

    public static function alreadyConfirmed(): self
    {
        return new self('این پرداخت قبلاً تأیید شده است.', 'PAYMENT_ALREADY_CONFIRMED', 409);
    }
}
