<?php

namespace App\Enums;

enum GroupMemberStatus: string
{
    case Pending  = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Exited   = 'exited';

    public function label(): string
    {
        return match ($this) {
            self::Pending  => 'در انتظار تأیید',
            self::Approved => 'تأیید شده',
            self::Rejected => 'رد شده',
            self::Exited   => 'خارج شده',
        };
    }
}
