<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Events\PaymentCompleted;
use App\Events\UserOverdue;
use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentOverdueAlert;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(Payment $payment, array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($payment, $data, $actor): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Idempotency: if a key is supplied and already matches a paid record, return it.
            if (! empty($data['idempotency_key'])) {
                $existing = Payment::where('idempotency_key', $data['idempotency_key'])
                    ->where('status', PaymentStatus::Paid->value)
                    ->first();

                if ($existing !== null) {
                    return $existing;
                }
            }

            if (! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Overdue], true)) {
                throw PaymentException::notPayable();
            }

            $method = isset($data['payment_method'])
                ? PaymentMethod::from($data['payment_method'])
                : PaymentMethod::Wallet;

            $payment->update([
                'status'         => PaymentStatus::Paid,
                'paid_at'        => now(),
                'payment_method' => $method,
                'notes'          => $data['notes'] ?? $payment->notes,
            ]);

            $this->walletService->recordTransaction(
                user: $payment->user,
                type: TransactionType::ContributionPayment,
                direction: TransactionDirection::Debit,
                amount: (float) $payment->amount,
                reference: $payment,
                description: "پرداخت قسط دوره {$payment->cycle->cycle_number}",
                actor: $actor,
            );

            $this->auditService->log('payment.created', $payment, $actor, [
                'amount' => $payment->amount,
                'method' => $method->value,
            ]);

            PaymentCompleted::dispatch($payment);

            return $payment;
        });
    }

    public function markOverdue(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== PaymentStatus::Pending) {
                return;
            }

            $payment->update(['status' => PaymentStatus::Overdue]);

            $this->auditService->log('payment.overdue', $payment, null, [
                'due_date' => $payment->due_date?->toDateString(),
            ]);

            UserOverdue::dispatch($payment);

            $payment->user->notify(new PaymentOverdueAlert($payment));
        });
    }

    public function confirmPayment(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->confirmed_at !== null) {
                throw PaymentException::alreadyConfirmed();
            }

            $payment->update([
                'confirmed_by' => $admin->id,
                'confirmed_at' => now(),
                'status'       => PaymentStatus::Paid,
                'paid_at'      => $payment->paid_at ?? now(),
            ]);

            $this->auditService->log('payment.confirmed', $payment, $admin, [
                'confirmed_by' => $admin->id,
            ]);

            return $payment;
        });
    }
}
