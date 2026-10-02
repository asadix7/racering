<?php

namespace App\Notifications\User;

use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AwardsNotifications extends Notification
{
    use Queueable;

    public $text;
    public $title;
    public $type;
    public $currentTime;
    private Competition $competition;
    private $award;

    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct(Competition $competition, $award)
    {
        $this->competition = $competition;
        $this->award       = $award;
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
        $competitionLink = $this->competition->displayNameWithLink();

        $text = " تبریک شما  موفق به کسب جایزه {$this->award} در مسابقه {$competitionLink} شدید ";
        return [
            'title' => NotificationTypes::AWARDS,
            'text'  => $text,
            'type'  => NotificationTypes::AWARDS,
        ];
    }
}
