<?php

use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Enums\TransactionType;
use App\Models\AuditLog;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\CycleService;
use App\Services\LotteryService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('runs a full 3-member, 3-cycle group lifecycle end to end', function (): void {
    Notification::fake();

    $cycleService = app(CycleService::class);
    $lotteryService = app(LotteryService::class);
    $paymentService = app(PaymentService::class);

    // 1. Create group (capacity 3, contribution 1,000,000 IRR).
    $admin = User::factory()->groupAdmin()->create();
    $group = Group::factory()->withContribution(3, 1000000)->create([
        'created_by' => $admin->id,
        'status'     => GroupStatus::Forming,
    ]);

    expect((float) $group->loan_amount)->toEqual(3000000.0);

    // 2. Three users join → admin approves all.
    $members = User::factory()->count(3)->create();
    foreach ($members as $member) {
        GroupMember::factory()->approved()->create([
            'group_id' => $group->id,
            'user_id'  => $member->id,
        ]);
    }

    // 3. Admin starts Cycle #1 → 3 pending payments created.
    $cycle = $cycleService->startFirstCycle($group->fresh());
    expect(Payment::where('cycle_id', $cycle->id)->count())->toBe(3)
        ->and($group->fresh()->status)->toBe(GroupStatus::Active);

    $winners = [];

    // 4–7. Run all three cycles.
    for ($n = 1; $n <= 3; $n++) {
        $cycle = Cycle::where('group_id', $group->id)
            ->where('status', \App\Enums\CycleStatus::Active->value)
            ->firstOrFail();

        // All members pay their contributions.
        foreach ($cycle->payments as $payment) {
            $paymentService->recordPayment($payment, [], $payment->user);
        }

        expect($cycle->fresh()->payments()->where('status', '!=', PaymentStatus::Paid->value)->count())->toBe(0);

        // Admin runs lottery → winner selected & loan credited.
        $winner = $lotteryService->runLottery($cycle->fresh(), $admin);
        $winners[] = $winner->id;

        $loanTx = WalletTransaction::where('user_id', $winner->id)
            ->where('type', TransactionType::LoanReceived->value)
            ->where('reference_id', $cycle->id)
            ->first();
        expect($loanTx)->not->toBeNull()
            ->and((float) $loanTx->amount)->toEqual(3000000.0);

        // Admin completes the cycle → next auto-starts unless all have won.
        $cycleService->completeCycle($cycle->fresh());
    }

    // 8. After Cycle #3: group status → completed.
    expect($group->fresh()->status)->toBe(GroupStatus::Completed);

    // 9a. Each user won exactly once.
    expect(collect($winners)->unique())->toHaveCount(3)
        ->and(collect($winners)->sort()->values()->all())
        ->toEqual($members->pluck('id')->sort()->values()->all());

    // 9b. Wallet ledger for each user is consistent (3 contributions paid, 1 loan received).
    foreach ($members as $member) {
        $balance = app(\App\Services\WalletService::class)->getBalance($member);
        // Paid 3 contributions (-3,000,000) and received one loan (+3,000,000) = 0.
        expect($balance)->toEqual(0.0);
    }

    // 9c. AuditLog has entries for critical actions.
    expect(AuditLog::where('action', 'cycle.started')->count())->toBe(3)
        ->and(AuditLog::where('action', 'cycle.completed')->count())->toBe(3)
        ->and(AuditLog::where('action', 'winner.selected')->count())->toBe(3)
        ->and(AuditLog::where('action', 'group.completed')->count())->toBe(1)
        ->and(AuditLog::where('action', 'payment.created')->count())->toBe(9);

    // 9d. No payment duplicated — unique idempotency keys, 9 total payments.
    expect(Payment::count())->toBe(9)
        ->and(Payment::distinct('idempotency_key')->count('idempotency_key'))->toBe(9);

    // 9e. All cycles completed with a winner.
    expect(Cycle::where('group_id', $group->id)->count())->toBe(3)
        ->and(Cycle::where('group_id', $group->id)->whereNull('winner_user_id')->count())->toBe(0);
});
