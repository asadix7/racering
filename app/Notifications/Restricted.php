<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class Restricted extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $text;
    public $title;
    public $type;
    public $competition_id;

    public function __construct($competition, $reason, $participant)
    {
        $this->title          = "شما از مسابقه " . Str::limit($competition->title, 20) . " محروم شده اید";
        $this->text           = "<em>{$participant->displayName()}</em> عزیز شما از مسابقه <em>{$competition->title}</em> به این دلیل محروم شده اید : <em>{$reason}</em>";
        $this->type           = "اطلاعیه مسابقات";
        $this->competition_id = $competition->id;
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
            'title'          => $this->title,
            'text'           => $this->text,
            'type'           => $this->type,
            'competition_id' => $this->competition_id,
        ];
    }
}
