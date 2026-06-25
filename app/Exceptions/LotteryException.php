<?php

namespace App\Exceptions;

class LotteryException extends RoscaException
{
    public static function noEligibleWinners(): self
    {
        return new self('هیچ عضو واجد شرایطی برای قرعه‌کشی وجود ندارد.', 'LOTTERY_NO_ELIGIBLE_WINNERS', 422);
    }

    public static function winnerNotEligible(): self
    {
        return new self('کاربر انتخاب‌شده واجد شرایط برنده شدن نیست.', 'LOTTERY_WINNER_NOT_ELIGIBLE', 422);
    }
}
