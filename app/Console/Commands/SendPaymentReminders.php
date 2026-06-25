<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Notifications\PaymentDueReminder;
use Illuminate\Console\Command;

class SendPaymentReminders extends Command
{
    protected $signature = 'payments:send-reminders';

    protected $description = 'Send reminders for payments due in N days';

    public function handle(): int
    {
        $daysBefore = (int) config('rosca.reminder_days_before', 3);
        $targetDate = now()->addDays($daysBefore)->toDateString();

        $payments = Payment::where('status', PaymentStatus::Pending->value)
            ->whereDate('due_date', $targetDate)
            ->with('user')
            ->get();

        foreach ($payments as $payment) {
            $payment->user->notify(new PaymentDueReminder($payment));
        }

        $this->info("Sent {$payments->count()} reminder(s).");

        return self::SUCCESS;
    }
}
