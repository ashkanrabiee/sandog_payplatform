<?php

namespace App\Notifications;

use App\Models\Cycle;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WinnerAnnouncedNotification extends Notification
{
    use Queueable;

    public function __construct(public Cycle $cycle, public User $winner) {}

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
            ->subject('اعلام برنده دوره')
            ->line("برنده دوره {$this->cycle->cycle_number} مشخص شد: {$this->winner->name}");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'winner_announced',
            'cycle_id'     => $this->cycle->id,
            'cycle_number' => $this->cycle->cycle_number,
            'winner_id'    => $this->winner->id,
            'winner_name'  => $this->winner->name,
            'message'      => "برنده دوره {$this->cycle->cycle_number}: {$this->winner->name}",
        ];
    }
}
