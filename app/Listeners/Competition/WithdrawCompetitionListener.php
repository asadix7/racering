<?php

namespace App\Listeners\Competition;

use App\Events\Competition\WithdrawCompetition;
use App\Notifications\competition\WithdrawCompetitionNotification;

class WithdrawCompetitionListener
{
    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\WithdrawCompetition  $event
     * @return void
     */
    public function handle(WithdrawCompetition $event)
    {
        $user        = $event->user;
        $competition = $event->competition;


        $user->notify(new WithdrawCompetitionNotification($competition));
    }
}
