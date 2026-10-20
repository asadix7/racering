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
        $this->title       = "{$requester->displayNameWithlink()} می‌خواهد شما را دنبال کند";
        $this->text        = "پروفایل شما خصوصی است. با تایید این درخواست، کاربر می‌تواند محتوای شما را مشاهده کند.";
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
