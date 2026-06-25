<?php

namespace App\Events;

use App\Models\Cycle;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WinnerSelected
{
    use Dispatchable, SerializesModels;

    public function __construct(public Cycle $cycle, public User $winner) {}
}
