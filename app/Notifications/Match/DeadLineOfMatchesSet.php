<?php

namespace App\Notifications\Match;

use App\Models\Competition\Competition;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class DeadLineOfMatchesSet extends Notification
{
    use Queueable;

    public $text;
    public $title;
    public $type;
    protected Competition $competition;
    protected $mustBeEndAt;
    protected $weekData;


    public function __construct($competition, $mustBeEndAt, $weekData)
    {
        $this->competition = $competition;
        $this->mustBeEndAt = $mustBeEndAt;
        $this->weekData    = $weekData;
        $this->type        = "زمان مجاز پایان بازی ها";
        $this->title       = " زمان مجاز پایان بازی های  مسابقه " . Str::limit($competition->title, 20);


        $this->generateText();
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

    private function generateText()
    {
        $persianDate = verta($this->mustBeEndAt)->format('H:i -  Y/n/j');

        $matchListUrl = route('dashboard.matches', ['type' => $this->competition->type]);



        if ($this->weekData) {
            $this->text = "
          مهلت زمان پایان بازی های مسابقه  
               <a href='{$this->competition->url()}'>{$this->competition->title}</a>

             مشخص شد. 
              باید تا {$persianDate}  
              بازی های   
              <a href='{$matchListUrl}'>هفته  {$this->weekData->week}</a>

               به اتمام رسیده باشد
            ";
        } else {
            $this->text = "
          مهلت زمان پایان بازی های مسابقه  
               <a href='{$this->competition->url()}'>{$this->competition->title}</a>
             مشخص شد. 
            
              باید تا {$persianDate}  بازی های این مرحله به اتمام رسیده باشد
                <a href='{$matchListUrl}'>  برنامه های بازی </a>

            ";
        }
    }
}
