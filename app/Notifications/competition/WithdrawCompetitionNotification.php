<?php

namespace App\Notifications\competition;

use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use App\Models\User;
use App\Notifications\Channels\LogChannel;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class WithdrawCompetitionNotification extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $text;
    public $title;
    public $type;
    public User $user;

    public Competition $competition;

    public function __construct(Competition $competition)
    {
        $this->competition = $competition;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */

    public function via($notifiable)
    {
        $Channels = [LogChannel::class];

        if ($this->senderAllowsSms()) {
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

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'title'     => $this->title,
            'text'      => $this->text,
            'type'      => $this->type,
            'invite_id' => $this->invite_id,
        ];
    }


    public function toLog($notifiable)
    {
        return [
            'competition_id' => $this->competition->id,
            'type'           => CompetitionLogStatus::WithdrawCompetition,
            'data'           => 'کاربر ' . $notifiable->displayNameWithlink() . ' از  مسابقه انصراف داد ',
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
            "pattern"        => $this->getPattern("withdrawCompetition"),
            "receiverNumber" => $this->getReceiverNumber(),
            "patternValues"  => [
                "tornument" => Str::limit($this->competition->title(), 40),
            ],
        ];
    }
}
