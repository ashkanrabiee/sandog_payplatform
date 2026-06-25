<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentOverdueAlert extends Notification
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
            ->subject('قسط معوق')
            ->line('قسط شما به تاریخ سررسید رسیده و پرداخت نشده است.')
            ->line('مبلغ: '.number_format((float) $this->payment->amount).' ریال');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'payment_overdue_alert',
            'payment_id' => $this->payment->id,
            'amount'     => $this->payment->amount,
            'message'    => 'قسط شما معوق شده است. لطفاً در اسرع وقت پرداخت کنید.',
        ];
    }
}
