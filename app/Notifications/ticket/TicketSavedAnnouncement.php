<?php

namespace App\Notifications\ticket;

use App\Enums\NotificationTypes;
use App\Models\Announcement;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class TicketSavedAnnouncement extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    public $content;
    public $title;
    public Ticket $ticket;
    private bool $shouldSendSms;
    private bool $onlyProSubscribers;
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(Announcement $announcement, Ticket $ticket, bool $shouldSendSms = true, bool $onlyProSubscribers = false)
    {
        $this->onlyProSubscribers = $onlyProSubscribers;
        $this->ticket   = $ticket;
        $this->shouldSendSms = $shouldSendSms;

        $this->title   = $announcement["title"]       ?? "-";
        $this->content = $announcement["description"] ?? "-";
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

        return $Channels;
    }
    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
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
            'title'   => $this->title,
            'text'    => "یک تیکت جدید با عتوان {$this->ticket->subject} ثبت شد ",
            'content' => $this->content,
            'type'    => NotificationTypes::TICKET,

        ];
    }
    public function toSms($notifiable)
    {
        $this->setReceiverData($notifiable);
        // complaint parties: only pro users who turned SMS notifications on
        if ($this->onlyProSubscribers && (!$notifiable->isVIP() || !$notifiable->receiveSms())) {
            return false;
        }
        $this->setSenderData(User::query()->where('username','admin')->first());
        $this->checkSenderHaveBalanceWallet();



        if (
             empty($this->getReceiverNumber())
        ) {
            return  false;
        }


        return [
            "pattern"        => $this->getPattern("NewTicketAnnouncement"),
            "receiverNumber" => $this->getReceiverNumber(),
               "senderData" => $this->getSenderData(),
            "patternValues"  => [
                "ticket" => Str::limit($this->title, 40),
            ],
        ];
    }
}
