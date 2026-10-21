<?php

namespace App\Notifications\User;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowRequestNotification extends Notification
{
    use Queueable;
    public $title;
    public $text;
    public $type;
    public $requesterId;

    public function __construct(User $requester)
    {
        $this->requesterId = $requester->id;
        $this->type        = "درخواست دنبال کردن";
        $this->title       = "درخواست دنبال کردن";
        $this->text        = "{$requester->displayNameWithlink()} می‌خواهد شما را دنبال کند";
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title'        => $this->title,
            'text'         => $this->text,
            'type'         => $this->type,
            'requester_id' => $this->requesterId,
        ];
    }
}
