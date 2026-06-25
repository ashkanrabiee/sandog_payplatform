<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case GroupAdmin = 'group_admin';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'مدیر کل',
            self::GroupAdmin => 'مدیر گروه',
            self::Member     => 'عضو',
        };
    }
}
