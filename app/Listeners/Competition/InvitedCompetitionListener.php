<?php

namespace App\Listeners\Competition;

use App\Events\Competition\InvitedToCompetitionEvent;
use App\Notifications\InvitedNotifications;

class InvitedCompetitionListener
{
    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\InvitedToCompetitionEvent  $event
     * @return void
     */
    public function handle(InvitedToCompetitionEvent $event)
    {
        $user        = $event->user;
        $competition = $event->competition;
        $invite      = $event->inviteObject;
        // Notify User When Invited
        $invite->invited()->first()->notify(new InvitedNotifications($invite));
    }
}
