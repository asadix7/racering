<?php

namespace App\Notifications\User;

use App\Models\Tweet;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LikeDislikeNotifications extends Notification
{
    use Queueable;
    public $text;
    public $title;
    public $type;
    public $currentTime;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(User $follower, $action, Tweet $Tweet)
    {
        $this->crateMessage($action, $follower->displayNameWithlink());
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage())
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'title' => $this->title,
            'text'  => $this->title,
            'type'  => $this->type,
        ];
    }


    private function crateMessage($action, $followerName)
    {
        $this->type  = $action . " بر  روی دیوار شما ";
        $this->title = "پست روی دیوار شما  توسط $followerName $action شد  ";
    }
}
