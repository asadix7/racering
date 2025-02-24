<?php

namespace App\Notifications\User;

use App\Enums\NotificationTypes;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketChangedNotification extends Notification
{
    use Queueable;

    private Ticket $ticket;
    private $changes;

    public function __construct($ticket, $changes)
    {
        $this->ticket  = $ticket;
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
        $object  = $this->ticket;
        $title = $type = NotificationTypes::CHANGE_TICKET_STATUS;
        return [
            'title' => $title,
            'text'  => $text,
            'type'  => $type,
            'object'  => $object,
        ];
    }

    public function generateText($notifiable)
    {


        /** @var User $notifiable */

        $ticketLink   = "<a href='{$this->ticket->url($notifiable)}'>{$this->ticket->subject}</a>";
        $ticketStatus = $this->ticket->getStatusName();
        return "وضعیت تیکت $ticketLink به $ticketStatus تغییر یافت ";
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
