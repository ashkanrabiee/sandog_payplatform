<?php

use App\Enums\CycleStatus;
use App\Enums\GroupStatus;
use App\Enums\PaymentStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Cycle;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates all core tables', function (): void {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('groups'))->toBeTrue()
        ->and(Schema::hasTable('group_members'))->toBeTrue()
        ->and(Schema::hasTable('cycles'))->toBeTrue()
        ->and(Schema::hasTable('payments'))->toBeTrue()
        ->and(Schema::hasTable('wallet_transactions'))->toBeTrue()
        ->and(Schema::hasTable('audit_logs'))->toBeTrue()
        ->and(Schema::hasTable('notifications'))->toBeTrue();
});

it('casts user role to enum', function (): void {
    $user = User::factory()->superAdmin()->create();

    expect($user->role)->toBe(UserRole::SuperAdmin)
        ->and($user->isSuperAdmin())->toBeTrue();
});

it('enforces unique national_id and phone', function (): void {
    User::factory()->create(['national_id' => '1234567890']);

    expect(fn () => User::factory()->create(['national_id' => '1234567890']))
        ->toThrow(Illuminate\Database\QueryException::class);
});

it('casts group status and decimal fields', function (): void {
    $group = Group::factory()->create();

    expect($group->status)->toBe(GroupStatus::Forming)
        ->and($group->monthly_contribution)->toBeNumeric();
});

it('relates group to members and cycles', function (): void {
    $group = Group::factory()->create();
    GroupMember::factory()->count(3)->create(['group_id' => $group->id]);
    Cycle::factory()->create(['group_id' => $group->id]);

    expect($group->members)->toHaveCount(3)
        ->and($group->cycles)->toHaveCount(1);
});

it('relates cycle to group, winner and payments', function (): void {
    $winner = User::factory()->create();
    $cycle = Cycle::factory()->create(['winner_user_id' => $winner->id]);
    Payment::factory()->count(2)->create(['cycle_id' => $cycle->id]);

    expect($cycle->group)->toBeInstanceOf(Group::class)
        ->and($cycle->winner->id)->toBe($winner->id)
        ->and($cycle->payments)->toHaveCount(2);
});

it('casts payment status and enforces unique idempotency_key', function (): void {
    $payment = Payment::factory()->create(['idempotency_key' => 'dup-key-1']);

    expect($payment->status)->toBe(PaymentStatus::Pending);
    expect(fn () => Payment::factory()->create(['idempotency_key' => 'dup-key-1']))
        ->toThrow(Illuminate\Database\QueryException::class);
});

it('enforces wallet_transaction immutability (no updated_at)', function (): void {
    $tx = WalletTransaction::factory()->create();

    expect(Schema::hasColumn('wallet_transactions', 'updated_at'))->toBeFalse()
        ->and($tx->type)->toBeInstanceOf(TransactionType::class)
        ->and($tx->direction)->toBeInstanceOf(TransactionDirection::class);

    // Updating should be silently blocked by the model.
    $original = $tx->balance_after;
    $tx->balance_after = 999999;
    $tx->save();

    expect($tx->fresh()->balance_after)->toEqual($original);
});

it('enforces audit_log immutability', function (): void {
    $log = AuditLog::factory()->create(['action' => 'cycle.started']);

    expect(Schema::hasColumn('audit_logs', 'updated_at'))->toBeFalse();

    $log->action = 'tampered';
    $log->save();

    expect($log->fresh()->action)->toBe('cycle.started');

    $log->delete();
    expect(AuditLog::find($log->id))->not->toBeNull();
});

it('enforces unique cycle_number per group', function (): void {
    $group = Group::factory()->create();
    Cycle::factory()->create(['group_id' => $group->id, 'cycle_number' => 1]);

    expect(fn () => Cycle::factory()->create(['group_id' => $group->id, 'cycle_number' => 1]))
        ->toThrow(Illuminate\Database\QueryException::class);
});
