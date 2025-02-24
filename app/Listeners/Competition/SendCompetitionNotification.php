<?php

namespace App\Listeners\Competition;

use App\Events\Competition\CompetitionSaved;
use App\Notifications\competition\CreateCompetition;

class SendCompetitionNotification
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\CompetitionSaved  $event
     * @return void
     */
    public function handle(CompetitionSaved $event)
    {
        $user = $event->user;

        $user->notify(new CreateCompetition($event->competition));
    }
}
