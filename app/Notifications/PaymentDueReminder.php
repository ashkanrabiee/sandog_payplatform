<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentDueReminder extends Notification
{
    use Queueable;

    public function __construct(public Payment $payment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('یادآوری پرداخت قسط')
            ->line("موعد پرداخت قسط شما در تاریخ {$this->payment->due_date->toDateString()} است.")
            ->line('مبلغ: '.number_format((float) $this->payment->amount).' ریال');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'payment_due_reminder',
            'payment_id' => $this->payment->id,
            'amount'     => $this->payment->amount,
            'due_date'   => $this->payment->due_date?->toDateString(),
            'message'    => 'یادآوری: موعد پرداخت قسط شما نزدیک است.',
        ];
    }
}
