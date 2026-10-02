<?php

namespace App\Listeners\Competition;

use App\Events\Competition\RegisterCompetition;
use App\Notifications\competition\RegisteredCompetitionNotification;

class RegisterCompetitionListener
{
    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\RegisterCompetition  $event
     * @return void
     */
    public function handle(RegisterCompetition $event)
    {
        $user        = $event->user;
        $competition = $event->competition;

        $user->notify(new RegisteredCompetitionNotification($competition));
    }
}
