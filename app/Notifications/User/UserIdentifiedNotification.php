<?php

namespace App\Notifications\User;

use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserIdentifiedNotification extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    public $user;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return [SmsChannel::class];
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
            //
        ];
    }
    public function toSms($notifiable)
    {
        $this->setSenderData(User::query()->where('username','admin')->first());
        $this->setReceiverData($notifiable);
        $this->checkSenderHaveBalanceWallet();



        if (
            empty($this->getReceiverNumber())
        ) {
            return  false;
        }


        return [
            "pattern"        => $this->getPattern("IdentifyRequest"),
            "receiverNumber" => $this->getReceiverNumber(),
            "senderData" => $this->getSenderData(),
            "patternValues"  =>
                ["username"=>$this->user->username],

        ];
    }

}
