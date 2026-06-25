<?php

namespace App\Listeners;

use App\Enums\GroupMemberStatus;
use App\Events\CycleStarted;
use App\Notifications\CycleStartedNotification;
use Illuminate\Support\Facades\Notification;

class SendCycleStartedNotifications
{
    public function handle(CycleStarted $event): void
    {
        $members = $event->cycle->group->members()
            ->where('status', GroupMemberStatus::Approved->value)
            ->with('user')
            ->get()
            ->map(fn ($m) => $m->user)
            ->filter();

        Notification::send($members, new CycleStartedNotification($event->cycle));
    }
}
