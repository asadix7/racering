<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class StartCompetition extends Notification
{
    use Queueable;

    public $text;
    public $title;
    public $type;
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($competition)
    {
        $this->text = "
          مسابقه 
          {$competition->title}
             شروع شد 
            ";
        $this->title = " شروع مسابقه " . Str::limit($competition->title, 20);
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
