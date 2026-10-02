<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;

class WithdrawFailed extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    public $text;
    public $title;
    public $type;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($checkout)
    {
        $amount = number_format($checkout->amount);

        $this->title = "برداشت ناموفق";
        $this->text  = "درخواست واریز مبلغ {$amount} در تاریخ " . verta($checkout->created_at)->format('Y-n-j H:i') . " ناموفق بود و مبلغ به حساب شما برگشت داده شد";
        $this->type  = "نتیجه برداشت";
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return [SmsChannel::class,'database'];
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
            'text'  => $this->text,
            'type'  => $this->type,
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
            "pattern"        => $this->getPattern("WithdrawFailed"),
            "receiverNumber" => $this->getReceiverNumber(),
            "senderData" => $this->getSenderData(),
            "patternValues"  =>
                ["name-and-lastname"=>$notifiable->UserRealName()],

        ];
    }
}
