<?php

namespace App\Notifications;

use App\Models\Cycle;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CycleStartedNotification extends Notification
{
    use Queueable;

    public function __construct(public Cycle $cycle) {}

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
            ->subject('شروع دوره جدید')
            ->line("دوره {$this->cycle->cycle_number} آغاز شد. لطفاً قسط خود را پرداخت کنید.");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'cycle_started',
            'cycle_id'     => $this->cycle->id,
            'cycle_number' => $this->cycle->cycle_number,
            'message'      => "دوره {$this->cycle->cycle_number} آغاز شد.",
        ];
    }
}
