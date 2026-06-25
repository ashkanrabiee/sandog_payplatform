<?php

use App\Enums\TransactionType;
use App\Events\WinnerSelected;
use App\Exceptions\LotteryException;
use App\Exceptions\WinnerAlreadySelectedException;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\CycleService;
use App\Services\LotteryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('runs lottery, selects a winner and credits the loan to their wallet', function (): void {
    Event::fake([WinnerSelected::class]);
    $group = makeFormingGroup(3, 1000000);
    $cycle = app(CycleService::class)->startFirstCycle($group);
    $admin = User::factory()->groupAdmin()->create();

    $winner = app(LotteryService::class)->runLottery($cycle->fresh(), $admin);

    expect($cycle->fresh()->winner_user_id)->toBe($winner->id);

    $tx = WalletTransaction::where('user_id', $winner->id)
        ->where('type', TransactionType::LoanReceived->value)
        ->first();

    expect($tx)->not->toBeNull()
        ->and((float) $tx->amount)->toEqual(3000000.0)
        ->and((float) $tx->balance_after)->toEqual(3000000.0);

    Event::assertDispatched(WinnerSelected::class);
});

it('throws when running lottery twice on the same cycle', function (): void {
    $group = makeFormingGroup(3);
    $cycle = app(CycleService::class)->startFirstCycle($group);
    $admin = User::factory()->groupAdmin()->create();
    $lottery = app(LotteryService::class);

    $lottery->runLottery($cycle->fresh(), $admin);

    expect(fn () => $lottery->runLottery($cycle->fresh(), $admin))
        ->toThrow(WinnerAlreadySelectedException::class);
});

it('ensures a user cannot win twice across cycles', function (): void {
    $group = makeFormingGroup(3);
    $cycleService = app(CycleService::class);
    $lottery = app(LotteryService::class);
    $admin = User::factory()->groupAdmin()->create();

    $cycle1 = $cycleService->startFirstCycle($group);
    $winner1 = $lottery->runLottery($cycle1->fresh(), $admin);

    // Manually start a second cycle to draw again.
    $cycle2 = $cycleService->startNextCycle($group->fresh());
    $winner2 = $lottery->runLottery($cycle2->fresh(), $admin);

    expect($winner2->id)->not->toBe($winner1->id);
});

it('allows manual selection of an eligible winner', function (): void {
    $group = makeFormingGroup(3);
    $cycle = app(CycleService::class)->startFirstCycle($group);
    $admin = User::factory()->groupAdmin()->create();

    $eligible = app(CycleService::class)->getEligibleWinners($cycle)->first();
    $winner = app(LotteryService::class)->manualSelectWinner($cycle->fresh(), $eligible, $admin);

    expect($winner->id)->toBe($eligible->id)
        ->and($cycle->fresh()->winner_selection_method->value)->toBe('manual');
});

it('rejects manual selection of an ineligible winner', function (): void {
    $group = makeFormingGroup(3);
    $cycle = app(CycleService::class)->startFirstCycle($group);
    $admin = User::factory()->groupAdmin()->create();
    $outsider = User::factory()->create();

    expect(fn () => app(LotteryService::class)->manualSelectWinner($cycle->fresh(), $outsider, $admin))
        ->toThrow(LotteryException::class);
});
