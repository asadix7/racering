<?php

namespace App\Notifications\competition;

use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class CompetitionChangedNotification extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;


    protected Competition $competition;
    protected array $changes;
    private bool $shouldSendSms;


    /**
     * @param Competition $competition
     * @param array $changes
     */
    public function __construct(Competition $competition, array $changes, bool $shouldSendSms = true)
    {
        $this->competition   = $competition;
        $this->changes       = $changes;
        $this->shouldSendSms = $shouldSendSms;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $channels = ['database'];
        if ($this->isValid($notifiable) && $this->shouldSendSms) {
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
     * Determine if SMS should be sent.
     *
     * @param mixed $notifiable
     * @return bool
     */
    protected function isValid($notifiable)
    {
        return  $this->senderAllowsSms() && ($notifiable instanceof User);
    }
    public function toSms($notifiable)
    {
        $this->setSenderData($this->competition->creator());
        $this->setReceiverData($notifiable);
        $this->checkSenderHaveBalanceWallet();
        $Pattern = $this->getPattern(key($this->changes));
        if (!$this->isAllowedToReceiveSms($this->getReceiverData())
            || empty($this->getReceiverNumber())
            || empty($Pattern)) {
            return  false;
        }

        return [
            "pattern"        => $Pattern,
            "receiverNumber" => $this->getReceiverNumber(),
            "patternValues"  => [
                "tornument" => Str::limit($this->competition->title(), 40),
            ],
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $title = "تغییرات در مسابقه";
        $text  = NotificationTypes::generateText($this->competition, key($this->changes));
        $type  = NotificationTypes::COMPETITION;
        return [
            'title' => $title,
            'text'  => $text,
            'type'  => $type,
        ];
    }
}
