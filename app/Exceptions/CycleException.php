<?php

namespace App\Exceptions;

class CycleException extends RoscaException
{
    public static function notForming(): self
    {
        return new self('گروه در وضعیت تشکیل نیست.', 'CYCLE_GROUP_NOT_FORMING', 422);
    }

    public static function capacityNotMet(int $expected, int $actual): self
    {
        return new self(
            "تعداد اعضای تأییدشده ({$actual}) با ظرفیت گروه ({$expected}) برابر نیست.",
            'CYCLE_CAPACITY_NOT_MET',
            422
        );
    }

    public static function paymentsIncomplete(): self
    {
        return new self('همه پرداخت‌های این دوره تکمیل نشده است.', 'CYCLE_PAYMENTS_INCOMPLETE', 422);
    }

    public static function winnerNotSelected(): self
    {
        return new self('برنده این دوره هنوز انتخاب نشده است.', 'CYCLE_WINNER_NOT_SELECTED', 422);
    }

    public static function notActive(): self
    {
        return new self('این دوره فعال نیست.', 'CYCLE_NOT_ACTIVE', 422);
    }
}
