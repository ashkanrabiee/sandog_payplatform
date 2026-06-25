<?php

namespace App\Listeners;

use App\Enums\GroupMemberStatus;
use App\Events\WinnerSelected;
use App\Notifications\WinnerAnnouncedNotification;
use Illuminate\Support\Facades\Notification;

class SendWinnerAnnouncedNotifications
{
    public function handle(WinnerSelected $event): void
    {
        $members = $event->cycle->group->members()
            ->where('status', GroupMemberStatus::Approved->value)
            ->with('user')
            ->get()
            ->map(fn ($m) => $m->user)
            ->filter();

        Notification::send($members, new WinnerAnnouncedNotification($event->cycle, $event->winner));
    }
}
