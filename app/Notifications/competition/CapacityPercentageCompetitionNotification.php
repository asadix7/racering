<?php

namespace App\Notifications\competition;

use App\Enums\CompetitionLogStatus;
use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CapacityPercentageCompetitionNotification extends Notification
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
    public User $user;

    private Competition $competition;
    private string $percent;

    public function __construct(Competition $competition, string $percent)
    {
        $this->competition = $competition;
        $this->percent     = $percent;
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
        $this->generateText($notifiable);

        return [
            'title' => $this->title,
            'text'  => $this->text,
            'type'  => $this->type,
        ];
    }

    private function generateText($notifiable)
    {
        $this->title = CompetitionLogStatus::getStatusName(CompetitionLogStatus::CapacityPercentage);
        $this->text  = $this->percent . "از ظرفیت شرکت کنندهای مسابقه {$this->competition->displayNameWithLink()} پر شده است";
        $this->type  = NotificationTypes::COMPETITION;
    }
}
