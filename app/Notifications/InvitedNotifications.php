<?php

namespace App\Notifications;

use App\Enums\CompetitionLogStatus;
use App\Models\Competition\Competition;
use App\Models\Invite;
use App\Notifications\Channels\LogChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InvitedNotifications extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public $text;
    public $title;
    public $type;
    public Invite $invite;
    public Competition $competition;
    public $invite_id;
    public function __construct($invite)
    {
        $this->invite = $invite;

        $this->competition = $invite->competition()->first();
        $inviter           = $invite->inviter()->first();


        $this->invite_id = $invite->id;


        $this->text  = "شما توسط <a href=\"{$inviter->url()}\">{$inviter->displayName()}</a> به مسابقه <a href=\"{$this->competition->url()}\">{$this->competition->title}</a> دعوت شده اید لطفا از گزینه های زیر تایید و یا رد کنید";
        $this->title = "دعوت به مسابقه " . Str::limit($this->competition->title, 20);
        $this->type  = "دعوت نامه";
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */

    public function via($notifiable)
    {
        return [LogChannel::class, 'database',/* "mail"*/];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        $email = $notifiable->email;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::warning('آدرس ایمیل نامعتبر است و ایمیل ارسال نمی‌شود',
                [
                'email' => $email,
                'user_id' => $notifiable->id ?? null,
            ]);
            return;
        }else{
            try {
                return (new MailMessage())
                    ->subject($this->title)
                    ->greeting('سلام ' . $notifiable->displayName())
                    ->line($this->text)
                    ->action('ورود ', url('/login'));
            } catch (\Exception $e) {
                Log::error('خطا در ارسال ایمیل', [
                    'error' => $e->getMessage(),
                    'email' => $email,
                    'user_id' => $notifiable->id ?? null,
                ]);
                return;
            }
        }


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
            'type'           => CompetitionLogStatus::Invite,
            'data'           => 'کاربر ' . $notifiable->displayNameWithlink() . ' به مسابقه دعوت شد ',
        ];
    }
}
