<?php

namespace App\Notifications;

use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class SetMatchStartTimeByCompetitor extends Notification
{
    use Queueable;

    public $text;
    public $title;
    public $type;
    public $matchData;
    /**
     * Create a new notification instance.
     *
     * @return void
     *
     * @var Competition $competition
     */


    public function __construct($competition, $mustBeEndAt, $senderName, $match)
    {
        /** @var MatchModelTrait $match */
        $MatchTitle   = $match->getNameOfStep();
        // lets the notification lists and the site-wide popup offer accept / reject for this match
        $this->matchData = [
            'match_id'       => (string) $match->id,
            'match_type'     => (int) $match->getMatchTypeID(),
            'competition_id' => $competition->id,
        ];
        $matchLink    = $match->getMatchLink();
        $matchListUrl = route('dashboard.matches', ['type' => $competition->type]);

        $persianDate = verta($mustBeEndAt)->format('H:i-Y/n/j');
        $this->type  = "زمان بازی توسط حریف اعلام شد";
        $this->text  = "
          زمان بازی برای مسابقه  
               <a href='{$competition->url()}'>{$competition->title} - {$MatchTitle}</a>
               بین   
               شما
               و
              <a href='{$matchListUrl}'>{$senderName}</a>

             توسط حریف شما
              در تاریخ 
               <a href='{$matchLink}'>{$persianDate}</a>
              پیشنهاد   شد. 
                    در صورت عدم تایید یا مشخص نکردن یک زمان پیشنهادی دیگر 
                   ,بازیکنی که زمان رو تایید نکرده باشد بازنده حساب میشود.
                     حتما و حتما با حریف خود در چت به توافق زمانی برسید .  هرشخص فقط یکبار فرصت مشخص کردن زمان دارد وبعد از آن توسط برگزارکننده مشخص میشود. 
                   تنها یک  فرصت تغییر زمان باقیست 
            ";
        $this->title = " زمان بازی توسط حریف اعلام شد " . Str::limit($competition->title, 20);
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
        ] + $this->matchData;
    }
}
