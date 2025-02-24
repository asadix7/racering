<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InactiveUserNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $unreadMessages;

    public function __construct(int $unreadMessages)
    {
        $this->unreadMessages = $unreadMessages;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('شما پیام‌های نخوانده دارید')
            ->greeting('سلام ' . $notifiable->displayName())
            ->line("شما {$this->unreadMessages} پیام نخوانده دارید.")
            ->action('مشاهده پیام‌ها', url('/login'))
            ->line('لطفاً به پیام‌های خود پاسخ دهید.');
    }
}