<?php

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\CycleStartedNotification;
use App\Notifications\MemberApprovedNotification;
use App\Notifications\PaymentDueReminder;
use App\Notifications\WinnerAnnouncedNotification;
use App\Services\CycleService;
use App\Services\GroupService;
use App\Services\LotteryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('notifies all members when a cycle starts', function (): void {
    Notification::fake();
    $group = makeFormingGroup(3);

    app(CycleService::class)->startFirstCycle($group);

    Notification::assertSentTimes(CycleStartedNotification::class, 3);
});

it('notifies all members when a winner is selected', function (): void {
    Notification::fake();
    $group = makeFormingGroup(3);
    $cycle = app(CycleService::class)->startFirstCycle($group);
    $admin = User::factory()->groupAdmin()->create();

    app(LotteryService::class)->runLottery($cycle->fresh(), $admin);

    Notification::assertSentTimes(WinnerAnnouncedNotification::class, 3);
});

it('notifies a member when approved', function (): void {
    Notification::fake();
    $admin = User::factory()->groupAdmin()->create();
    $group = Group::factory()->create(['created_by' => $admin->id]);
    $applicant = User::factory()->create();
    GroupMember::factory()->create(['group_id' => $group->id, 'user_id' => $applicant->id]);

    app(GroupService::class)->decideMembership($group, $applicant, true, $admin);

    Notification::assertSentTo($applicant, MemberApprovedNotification::class);
});

it('sends due reminders via the scheduled command', function (): void {
    Notification::fake();
    $daysBefore = (int) config('rosca.reminder_days_before', 3);
    Payment::factory()->create([
        'due_date' => now()->addDays($daysBefore),
        'status'   => \App\Enums\PaymentStatus::Pending,
    ]);

    $this->artisan('payments:send-reminders')->assertExitCode(0);

    Notification::assertSentTimes(PaymentDueReminder::class, 1);
});
