<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionType;
use App\Events\PaymentCompleted;
use App\Events\UserOverdue;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\PaymentOverdueAlert;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('records a payment and creates a wallet debit', function (): void {
    Event::fake([PaymentCompleted::class]);
    $payment = Payment::factory()->create(['amount' => 1000000]);

    $result = app(PaymentService::class)->recordPayment($payment, [], $payment->user);

    expect($result->status)->toBe(PaymentStatus::Paid)
        ->and($result->paid_at)->not->toBeNull();

    $tx = WalletTransaction::where('user_id', $payment->user_id)
        ->where('type', TransactionType::ContributionPayment->value)
        ->first();

    expect($tx)->not->toBeNull()
        ->and((float) $tx->amount)->toEqual(1000000.0);

    Event::assertDispatched(PaymentCompleted::class);
});

it('is idempotent — duplicate idempotency_key does not double-charge', function (): void {
    $first = Payment::factory()->paid()->create(['idempotency_key' => 'key-abc']);
    $second = Payment::factory()->create();

    $result = app(PaymentService::class)->recordPayment(
        $second,
        ['idempotency_key' => 'key-abc'],
        $second->user
    );

    // Returns the existing paid payment, does not process the second.
    expect($result->id)->toBe($first->id)
        ->and($second->fresh()->status)->toBe(PaymentStatus::Pending);
});

it('refuses to record an already paid payment', function (): void {
    $payment = Payment::factory()->paid()->create();

    expect(fn () => app(PaymentService::class)->recordPayment($payment, [], $payment->user))
        ->toThrow(PaymentException::class);
});

it('marks a pending overdue and notifies the user', function (): void {
    Event::fake([UserOverdue::class]);
    Notification::fake();
    $payment = Payment::factory()->create([
        'status'   => PaymentStatus::Pending,
        'due_date' => now()->subDay(),
    ]);

    app(PaymentService::class)->markOverdue($payment);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Overdue);
    Event::assertDispatched(UserOverdue::class);
    Notification::assertSentTo($payment->user, PaymentOverdueAlert::class);
});

it('confirms a manual payment', function (): void {
    $admin = User::factory()->groupAdmin()->create();
    $payment = Payment::factory()->create();

    $result = app(PaymentService::class)->confirmPayment($payment, $admin);

    expect($result->confirmed_by)->toBe($admin->id)
        ->and($result->status)->toBe(PaymentStatus::Paid);
});

it('computes wallet balance from the ledger', function (): void {
    $payment = Payment::factory()->create(['amount' => 1000000]);
    $service = app(PaymentService::class);
    $service->recordPayment($payment, [], $payment->user);

    $balance = app(\App\Services\WalletService::class)->getBalance($payment->user);

    expect($balance)->toEqual(-1000000.0);
});

it('marks overdue payments via the scheduled command', function (): void {
    Notification::fake();
    Payment::factory()->count(2)->create([
        'status'   => PaymentStatus::Pending,
        'due_date' => now()->subDays(2),
    ]);
    Payment::factory()->create([
        'status'   => PaymentStatus::Pending,
        'due_date' => now()->addDays(5),
    ]);

    $this->artisan('payments:mark-overdue')->assertExitCode(0);

    expect(Payment::where('status', PaymentStatus::Overdue->value)->count())->toBe(2);
});
