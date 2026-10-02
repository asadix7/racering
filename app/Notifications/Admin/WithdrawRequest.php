<?php

namespace App\Notifications\Admin;

use App\Enums\NotificationTypes;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WithdrawRequest extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $frozenAsset;
    public $user;
    private $userType;

    public function __construct($frozenAsset, $user,$userType)
    {
        $this->frozenAsset = $frozenAsset;
        $this->user        = $user;
        $this->userType        = $userType;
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
            'title'     => NotificationTypes::WITHDRAW_WALLET,
            'type'      => NotificationTypes::WITHDRAW_WALLET,
            'text'      => "کاربر <a href='{$this->user->url()}'>{$this->user->displayName()}</a> درخواست تسویه ای به مبلغ {$this->frozenAsset->amount()} ثبت کرد",
            'user_id'   => $this->user->id,
            'freeze_id' => $this->frozenAsset->id,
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
        if ($this->userType=='User'){
            $value = ["name-and-lastname"=>$this->user->UserRealName()];
        }
        else{
            $value = ["username"=>$this->user->username];

        }

        return [
            "pattern"        => $this->getPattern("WithdrawRequest".$this->userType),
            "receiverNumber" => $this->getReceiverNumber(),
            "senderData" => $this->getSenderData(),
            "patternValues"  =>
                $value
            ,
        ];
    }
}
