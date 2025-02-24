<?php

namespace App\Notifications\Admin;

use App\Enums\NotificationTypes;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WithdrawRequest extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $frozenAsset;
    public $user;
    public function __construct($frozenAsset, $user)
    {
        $this->frozenAsset = $frozenAsset;
        $this->user        = $user;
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
        return [
            'title'     => NotificationTypes::WITHDRAW_WALLET,
            'type'      => NotificationTypes::WITHDRAW_WALLET,
            'text'      => "کاربر <a href='{$this->user->url()}'>{$this->user->displayName()}</a> درخواست تسویه ای به مبلغ {$this->frozenAsset->amount()} ثبت کرد",
            'user_id'   => $this->user->id,
            'freeze_id' => $this->frozenAsset->id,
        ];
    }
}
