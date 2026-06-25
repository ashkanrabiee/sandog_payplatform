<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id || $this->isGroupAdminOf($user, $payment);
    }

    public function pay(User $user, Payment $payment): bool
    {
        return $payment->user_id === $user->id;
    }

    public function confirm(User $user, Payment $payment): bool
    {
        return $user->isSuperAdmin() || $this->isGroupAdminOf($user, $payment);
    }

    private function isGroupAdminOf(User $user, Payment $payment): bool
    {
        if (! $user->isGroupAdmin()) {
            return false;
        }

        return $payment->group->members()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::Approved->value)
            ->exists() || $payment->group->created_by === $user->id;
    }
}
