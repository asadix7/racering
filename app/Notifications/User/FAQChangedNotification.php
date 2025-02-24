<?php

namespace App\Notifications\User;

use App\Enums\NotificationTypes;
use App\Models\FAQ;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class FAQChangedNotification extends Notification
{
    use Queueable;

    private FAQ $faq;
    private $changes;

    public function __construct($faq, $changes)
    {
        $this->faq     = $faq;
        $this->changes = $changes;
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
        $text  = $this->generateText($notifiable);
        $title = $type = NotificationTypes::FAQ_ANSWER;
        return [
            'title' => $title,
            'text'  => $text,
            'type'  => $type,
        ];
    }

    public function generateText($notifiable)
    {
        $subject = Str::limit($this->faq->question, 50);

        $link = "<a href='{$this->faq->url()}'>{$subject}</a>";
        return "به سوال شما $link در بخش FAQ  پاسخ داده شد ";
    }


    public function getChanges()
    {
        return $this->changes;
    }

    public function getOriginal()
    {
        return $this->original;
    }
}
