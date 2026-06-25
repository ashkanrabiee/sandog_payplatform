<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Console\Command;

class MarkOverduePayments extends Command
{
    protected $signature = 'payments:mark-overdue';

    protected $description = 'Mark pending payments past their due date as overdue';

    public function handle(PaymentService $paymentService): int
    {
        $overdue = Payment::where('status', PaymentStatus::Pending->value)
            ->whereDate('due_date', '<', now()->toDateString())
            ->get();

        foreach ($overdue as $payment) {
            $paymentService->markOverdue($payment);
        }

        $this->info("Marked {$overdue->count()} payment(s) as overdue.");

        return self::SUCCESS;
    }
}
