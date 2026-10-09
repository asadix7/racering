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
    public $url;
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($tweet, $parentTweet, $userProfile)
    {
        $this->title = "{$tweet->user->displayName()} به پست شما پاسخ داد";
        $parts = [];
        if (!empty(trim((string) $tweet->title))) {
            $parts[] = "<em>\"{$tweet->title}\"</em>";
        }
        if (!empty(trim((string) $parentTweet->title))) {
            $parts[] = "در پاسخ به <em>\"{$parentTweet->title}\"</em>";
        }
        if ($parentTweet->to_id == $userProfile->id) {
            $parts[] = "قابل مشاهده در <a href=\"{$userProfile->url()}\">پروفایل شما</a>";
        } else {
            $parts[] = "قابل مشاهده در پروفایل <a href=\"{$userProfile->url()}\">{$userProfile->displayName()}</a>";
        }
        $this->text = implode(' | ', $parts);
        $this->url  = $userProfile->url();
        $this->type = "پست جدید";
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
