<?php

namespace App\Notifications;

use App\Models\Group;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(public Group $group) {}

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
            ->subject('تأیید عضویت')
            ->line("عضویت شما در گروه {$this->group->name} تأیید شد.");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'member_approved',
            'group_id'   => $this->group->id,
            'group_name' => $this->group->name,
            'message'    => "عضویت شما در گروه {$this->group->name} تأیید شد.",
        ];
    }
}
