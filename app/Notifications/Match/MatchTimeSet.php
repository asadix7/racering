<?php

namespace App\Notifications\Match;

use App\Models\Competition\Competition;
use App\Models\Traits\MatchModelTrait;
use App\Notifications\Channels\SmsChannel;
use App\Traits\NotifiableSmsTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MatchTimeSet extends Notification
{
    use Queueable;
    use NotifiableSmsTrait;

    public const SMSPattern = "i0ke9mc9f91aiwr";
    public $text;
    public $title;
    public $type;


    public Competition $competition;
    public $matchTime;
    public $matchable;


    /**
     * Create a new notification instance.
     *
     * @return void
     *
     * @var Competition $competition
     */


    public function __construct($competition, $matchTime, $matchable)
    {
        $this->competition = $competition;
        $this->matchable   = $matchable;
        $this->matchTime   = $matchTime;
    }



    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        $Channels = ['database'];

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
        $MatchTitle   = $this->matchable->getNameOfStep();
        $persianDate  = Pdate($this->matchTime);
        $matchListUrl = route('dashboard.matches', ['type' => $this->competition->type]);
        /** @var MatchModelTrait $matchable */
        $matchLink    = $this->matchable->getMatchLink();


        $this->type = "زمان  بازی مشخص شد ";
        $this->text = "
          زمان بازی برای مسابقه 
               <a href='{$this->competition->url()}'>{$this->competition->title} - {$MatchTitle}</a>
             مشخص شد. 
             زمان بازی  
                <a href='{$matchLink}'>{$persianDate}</a>
                میباشد 
            ";
        $this->title = " زمان   بازی  مسابقه " . Str::limit($this->competition->title, 20);

        return [
            'title' => $this->title,
            'text'  => $this->text,
            'type'  => $this->type,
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


        $v = verta($this->matchTime);


        return [
            "pattern"        => self::SMSPattern,
            "receiverNumber" => $this->getReceiverNumber(),
            "patternValues"  => [
                "tornument" => Str::limit($this->competition->title(), 40),
                "date"      => $v->format("Y-m-d"),
                "time"      => $v->format("H:i"),
            ],
        ];
    }
}
