<?php

namespace App\Policies;

use App\Models\User;

class WalletPolicy
{
    public function view(User $user, User $owner): bool
    {
        return $user->id === $owner->id;
    }
}
