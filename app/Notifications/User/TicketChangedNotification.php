<?php

namespace App\Notifications\User;

use App\Enums\NotificationTypes;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TicketChangedNotification extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    private Ticket $ticket;

    private bool $shouldSendSms;

    private bool $onlyProSubscribers;

    public function __construct($ticket, $shouldSendSms, bool $onlyProSubscribers = false)
    {
        $this->ticket  = $ticket;
        $this->shouldSendSms = $shouldSendSms;
        $this->onlyProSubscribers = $onlyProSubscribers;


    }


    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        if ($this->shouldSendSms) {
            $Channels[] = SmsChannel::class;
        } else {
            $Channels = ['database'];
        }

        return $Channels;    }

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


    public function toSms($notifiable)
    {
        $this->setSenderData(User::query()->where('username','admin')->first());
        $this->setReceiverData($notifiable);
        // complaint parties: only pro users who turned SMS notifications on
        if ($this->onlyProSubscribers && (!$notifiable->isVIP() || !$notifiable->receiveSms())) {
            return false;
        }
        $this->checkSenderHaveBalanceWallet();



        if (
             empty($this->getReceiverNumber())
        ) {
            return  false;
        }


        return [
            "pattern"        => $this->getPattern("TicketStatusChangedAnnouncement"),
            "receiverNumber" => $this->getReceiverNumber(),
            "senderData" => $this->getSenderData(),
            "patternValues"  => [
                "ticket" => Str::limit($this->ticket->subject, 40),
            ],
        ];
    }

}
