<?php

namespace App\Notifications\Match;

use App\Enums\NotificationTypes;
use App\Models\Competition\Competition;
use App\Models\MatchTimeConversation;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class SetMatchStartTimeByOwnerNotification extends Notification
{
    use Queueable;

    public $text;
    public $title;
    public $type;
    /**
     * Create a new notification instance.
     *
     * @return void
     *
     * @var Competition $competition
     */


    public function __construct($competition, $match ,Collection $matchTimeConversation)
    {
        /** @var MatchModelTrait $match */
        /** @var MatchTimeConversation $matchTimeConversation */



        $this->type = NotificationTypes::MATCHRESUALT;
        $this->title = " تعیین زمان نهایی مسابقه " . Str::limit($competition->title, 20);


        // the organizer sets the time on the competition management page
        $matchLink    = route('dashboard.competitions.edit', $competition->id);
        $MatchTitle   = $match->getNameOfStep();

        $hostUser = $guestUser = " - ";
        if ($match->has_host()) {
            $hostUser = $match->host->displayNameWithlink();
        }
        if ($match->has_guest()) {
            $guestUser = $match->guest->displayNameWithlink();
        }
       $players =   "مسابقه بین  میزبان : $hostUser و  مهمان : $guestUser";


        $this->text  = "
          زمان بازی برای مسابقه  
               <a href='{$competition->url()}'>{$competition->title} - {$MatchTitle}</a>
               باید توسط شما تعیین گردد
              <a href='{$matchLink}'>{$players}</a>";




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
            'title' => $this->title,
            'text'  => $this->text,
            'type'  => $this->type,
        ];
    }
}
