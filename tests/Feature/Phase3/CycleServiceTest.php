<?php

use App\Enums\CycleStatus;
use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Events\CycleStarted;
use App\Exceptions\CycleException;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Payment;
use App\Models\User;
use App\Services\CycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function makeFormingGroup(int $capacity = 3, float $contribution = 1000000): Group
{
    $group = Group::factory()->withContribution($capacity, $contribution)->create();

    User::factory()->count($capacity)->create()->each(function (User $user) use ($group): void {
        GroupMember::factory()->approved()->create([
            'group_id' => $group->id,
            'user_id'  => $user->id,
        ]);
    });

    return $group->fresh();
}

it('starts the first cycle and creates payments for all members', function (): void {
    Event::fake([CycleStarted::class]);
    $group = makeFormingGroup(3);

    $cycle = app(CycleService::class)->startFirstCycle($group);

    expect($cycle->cycle_number)->toBe(1)
        ->and($cycle->status)->toBe(CycleStatus::Active)
        ->and($group->fresh()->status)->toBe(GroupStatus::Active)
        ->and(Payment::where('cycle_id', $cycle->id)->count())->toBe(3);

    Event::assertDispatched(CycleStarted::class);
});

it('refuses to start a cycle when capacity not met', function (): void {
    $group = Group::factory()->withContribution(3, 1000000)->create();
    GroupMember::factory()->approved()->create(['group_id' => $group->id]);

    expect(fn () => app(CycleService::class)->startFirstCycle($group->fresh()))
        ->toThrow(CycleException::class);
});

it('refuses to start a cycle when group is not forming', function (): void {
    $group = makeFormingGroup(3);
    $group->update(['status' => GroupStatus::Active]);

    expect(fn () => app(CycleService::class)->startFirstCycle($group->fresh()))
        ->toThrow(CycleException::class);
});

it('returns eligible winners excluding previous winners', function (): void {
    $group = makeFormingGroup(3);
    $service = app(CycleService::class);
    $cycle = $service->startFirstCycle($group);

    $winner = $service->getEligibleWinners($cycle)->first();
    $cycle->update(['winner_user_id' => $winner->id]);

    $eligibleNow = $service->getEligibleWinners($cycle);

    expect($eligibleNow->pluck('id'))->not->toContain($winner->id)
        ->and($eligibleNow)->toHaveCount(2);
});

it('excludes members with overdue payments from eligibility', function (): void {
    $group = makeFormingGroup(3);
    $service = app(CycleService::class);
    $cycle = $service->startFirstCycle($group);

    $payment = $cycle->payments()->first();
    $payment->update(['status' => PaymentStatus::Overdue]);

    $eligible = $service->getEligibleWinners($cycle);

    expect($eligible->pluck('id'))->not->toContain($payment->user_id);
});

it('refuses to complete a cycle with unpaid payments', function (): void {
    $group = makeFormingGroup(3);
    $service = app(CycleService::class);
    $cycle = $service->startFirstCycle($group);
    $cycle->update(['winner_user_id' => $cycle->payments()->first()->user_id]);

    expect(fn () => $service->completeCycle($cycle->fresh()))
        ->toThrow(CycleException::class);
});
