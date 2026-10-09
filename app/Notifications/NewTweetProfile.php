<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewTweetProfile extends Notification
{
    use Queueable;
    public $text;
    public $title;
    public $type;
    public $url;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($tweet, User $from, User $userProfile)
    {
        $this->title = "پست جدید";
        $this->text  = "<a href='{$from->url()}'>{$from->displayName()}</a> پست جدیدی ";
        if (!empty(trim((string) $tweet->title))) {
            $this->text .= "با عنوان <em>\"{$tweet->title}\"</em> ";
        }
        $this->text .= "بر روی <a href='{$userProfile->url()}'>پروفایل شما</a> قرار داد";
        $this->type = "پست جدید";
        $this->url  = $userProfile->url();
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
            'text'  => $this->text,
            'type'  => $this->type,
            'url'   => $this->url,
        ];
    }
}
