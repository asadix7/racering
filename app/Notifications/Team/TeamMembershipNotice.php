<?php

namespace App\Notifications\Team;

use Illuminate\Notifications\Notification;

/** Private, database-only notification for a committed membership transition. */
final class TeamMembershipNotice extends Notification
{
    public function __construct(
        private string $title,
        private string $text,
        private string $kind,
        private string $url,
        private int $requestId,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        // Legacy inbox renders text as HTML; keep all dynamic content escaped.
        return [
            'title' => $this->title,
            'text' => e($this->text).' <a href="'.e($this->url).'">مشاهده</a>',
            'type' => $this->title,
            'kind' => $this->kind,
            'url' => $this->url,
            'request_id' => $this->requestId,
        ];
    }
}
