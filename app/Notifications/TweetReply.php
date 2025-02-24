<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TweetReply extends Notification
{
    use Queueable;

    public $text = "";
    public $title;
    public $type;
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($tweet, $parentTweet, $userProfile)
    {
        $this->title = "{$tweet->user->displayName()} به توییت شما پاسخ داد";
        if (!is_null($tweet->title)) {
            $this->text .= "<em>\"{$tweet->title}\"</em> ";
        }
        if (!is_null($parentTweet->title)) {
            $this->text .= "در پاسخ به <em>\"{$parentTweet->title}\"</em>";
        }
        if ($parentTweet->to_id == $userProfile->id) {
            $this->text .= " | قابل مشاهده در <a href=\"{$userProfile->url()}\">پروفایل شما</a>";
        } else {
            $this->text .= " | قابل مشاهده در پروفایل <a href=\"{$userProfile->url()}\">{$userProfile->displayName()}</a>";
        }
        $this->type = "توییت جدید";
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
        ];
    }
}
