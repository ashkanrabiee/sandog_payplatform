<?php

namespace App\Enums;

enum WinnerSelectionMethod: string
{
    case Lottery = 'lottery';
    case Manual  = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Lottery => 'قرعه‌کشی',
            self::Manual  => 'دستی',
        };
    }
}
