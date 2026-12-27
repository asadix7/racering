<?php

namespace App\Notifications\Team;

use Illuminate\Notifications\Notification;

/** Public social events, inbox only. All dynamic HTML is escaped by the producer. */
final class TeamFollowerNotice extends Notification
{
    public function __construct(private string $title, private string $text, private string $kind, private string $url)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return ['title'=>$this->title, 'text'=>$this->text.' <a href="'.e($this->url).'">مشاهده</a>',
            'type'=>$this->title, 'kind'=>$this->kind, 'url'=>$this->url];
    }
}
