<?php

namespace App\Notifications\User;

use Hekmatinasser\Verta\Verta;
use Illuminate\Auth\Events\Login;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuthNotifications extends Notification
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
    public function __construct($event)
    {
        $this->currentTime = Verta::now();

        $this->createText($event);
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

    private function createText($event)
    {
        if ($event instanceof Login) {
            $this->loginMessage();
        } else {
            $this->logOutMessage();
        }
    }

    private function loginMessage()
    {
        $this->type  = "ورود به سیستم ";
        $this->title = "شما   وارد سسیستم شدید ";
    }

    private function logOutMessage()
    {
        $this->type  = "خروج از سیستم ";
        $this->title = "شما از  سسیستم خارج شدید ";
    }
}
