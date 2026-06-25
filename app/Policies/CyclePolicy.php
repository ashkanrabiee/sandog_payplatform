<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\User;

class CyclePolicy
{
    public function view(User $user, Cycle $cycle): bool
    {
        return true;
    }

    public function create(User $user, Group $group): bool
    {
        return $this->isGroupAdminOf($user, $group);
    }

    public function selectWinner(User $user, Cycle $cycle): bool
    {
        return $this->isGroupAdminOf($user, $cycle->group);
    }

    private function isGroupAdminOf(User $user, Group $group): bool
    {
        if (! $user->isGroupAdmin()) {
            return false;
        }

        return $group->members()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::Approved->value)
            ->exists() || $group->created_by === $user->id;
    }
}
