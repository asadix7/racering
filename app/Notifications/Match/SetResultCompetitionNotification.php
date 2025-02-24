<?php

namespace App\Notifications\Match;

use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class SetResultCompetitionNotification extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;


    public $text;
    public $title;
    public $type;


    public $match;
    public Competition $competition;
    private $host;
    private $guest;
    private bool $shouldSendSms;

    public function __construct(Competition $competition, $match, bool $shouldSendSms = true)
    {
        $this->competition   = $competition;
        $this->shouldSendSms = $shouldSendSms;
        $this->match         = $match;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */

    public function via($notifiable)
    {
        $Channels = ["database"];
        if ($this->shouldSendSms && $this->senderAllowsSms()) {
            $Channels[] = SmsChannel::class;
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
        return (new MailMessage())
                    ->line('The introduction to the notification.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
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
            "pattern"        => $this->getPattern("setResult"),
            "receiverNumber" => $this->getReceiverNumber(),
            "patternValues"  => [
                "tornument" => Str::limit($this->competition->title(), 40),
            ],
        ];
    }

    public function toArray($notifiable)
    {
        $title = "ثبت نتیجه بازی در مسابقه " . $this->competition->displayNameWithLink();

        $text = "در مسابقه {$this->competition->displayNameWithLink()} " . $this->getResultText($this->match);
        $type = NotificationTypes::MATCHRESUALT;
        return [
            'title' => $title,
            'text'  => $text,
            'type'  => $type,
        ];
    }

    private function getResultText($match)
    {
        $hostUser = $guestUser = " - ";
        if ($match->has_host()) {
            $hostUser = $match->host->displayNameWithlink();
        }
        if ($match->has_guest()) {
            $guestUser = $match->guest->displayNameWithlink();
        }
        $result = "$hostUser ({$match->host_score}) -  $guestUser ({$match->guest_score})";

        return "مسابقه بین  میزبان : $hostUser و  مهمان : $guestUser ثبت شد. نتیجه: $result";
    }
}
