<?php

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('logs an action with actor and snapshots', function (): void {
    $actor = User::factory()->create();
    $payment = Payment::factory()->create();

    $log = app(AuditService::class)->log(
        'payment.confirmed',
        $payment,
        $actor,
        ['amount' => 1000000],
        ['status' => 'pending'],
        ['status' => 'paid'],
    );

    expect($log->action)->toBe('payment.confirmed')
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->entity_type)->toBe(Payment::class)
        ->and($log->entity_id)->toBe($payment->id)
        ->and($log->old_snapshot)->toBe(['status' => 'pending'])
        ->and($log->new_snapshot)->toBe(['status' => 'paid'])
        ->and($log->metadata)->toBe(['amount' => 1000000]);
});

it('logs a system action with null actor', function (): void {
    $payment = Payment::factory()->create();

    $log = app(AuditService::class)->log('payment.overdue', $payment, null);

    expect($log->user_id)->toBeNull();
});

it('enforces immutability — cannot update or delete audit logs', function (): void {
    $log = AuditLog::factory()->create(['action' => 'cycle.started']);

    $log->action = 'hacked';
    $log->save();
    expect($log->fresh()->action)->toBe('cycle.started');

    $log->delete();
    expect(AuditLog::find($log->id))->not->toBeNull();
});

it('captures null ip and user_agent in console context', function (): void {
    $payment = Payment::factory()->create();

    // Tests run in console context.
    $log = app(AuditService::class)->log('payment.created', $payment, null);

    expect($log->ip_address)->toBeNull()
        ->and($log->user_agent)->toBeNull();
});
