<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Group $group): bool
    {
        return $user->isSuperAdmin() || $this->isGroupAdminOf($user, $group);
    }

    public function manageMembers(User $user, Group $group): bool
    {
        return $this->isGroupAdminOf($user, $group);
    }

    public function manageCycles(User $user, Group $group): bool
    {
        return $this->isGroupAdminOf($user, $group);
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
