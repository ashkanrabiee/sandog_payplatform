<?php

namespace App\Enums;

enum GroupStatus: string
{
    case Forming   = 'forming';
    case Active    = 'active';
    case Completed = 'completed';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Forming   => 'در حال تشکیل',
            self::Active    => 'فعال',
            self::Completed => 'تکمیل شده',
            self::Suspended => 'معلق',
        };
    }
}
