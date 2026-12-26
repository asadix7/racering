<?php

namespace App\Notifications\Team;

use Illuminate\Notifications\Notification;

/** Private database-only membership finance notice. */
final class TeamMembershipFinanceNotice extends Notification
{
    public function __construct(private string $title, private string $text, private string $kind)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'text' => $this->text,
            'type' => $this->title,
            'kind' => $this->kind,
        ];
    }
}
