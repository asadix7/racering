<?php

namespace App\Notifications\competition;

use App\Enums\NotificationTypes;
use App\Models\Announcement;
use App\Models\Competition\Competition;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class CompetitionAnnouncements extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;


    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $content;
    public $title;
    public Competition $competition;
    private bool $shouldSendSms;

    public function __construct(Announcement $announcement, $competition, bool $shouldSendSms = true)
    {
        $this->competition   = $competition;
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
        // Always persist the announcement. SMS is an additional delivery
        // channel and must not replace the in-app notification.
        $channels = ['database'];

        if ($this->shouldSendSms && $this->senderAllowsSms()) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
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
            'title'   => $this->title,
            'text'    => "یک اطلاعیه جدید برای مسابقه {$this->competition->displayNameWithLink()} ثبت شد ",
            'content' => $this->content,
            'type'    => NotificationTypes::COMPETITION,

        ];
    }

    public function toSms($notifiable)
    {
        $this->setSenderData($this->competition->creator());
        $this->setReceiverData($notifiable);
        $this->checkSenderHaveBalanceWallet();



        if (
            !$this->isAllowedToReceiveSms($this->getReceiverData())
            || empty($this->getReceiverNumber())
        ) {
            return  false;
        }


        return [
            "pattern"        => $this->getPattern("announcement"),
            "receiverNumber" => $this->getReceiverNumber(),
         //   "senderData" => $this->getSenderData(),
            "patternValues"  => [
                "tornument" => Str::limit($this->competition->title(), 40),
            ],
        ];
    }
}
