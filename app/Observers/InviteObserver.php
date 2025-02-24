<?php

namespace App\Observers;

use App\Enums\UserRestrictionType;
use App\Events\Competition\InvitedToCompetitionEvent;
use App\Models\Invite;
use App\Models\Tweet;
use App\Notifications\InvitedNotifications;

class InviteObserver
{

    public function creating(Invite $invite)
    {

        //dd($invite);



    }


    /**
     * Handle the Invite "created" event.
     *
     * @param  \App\Models\Invite  $invite
     * @return void
     */
    public function created(Invite $invite)
    {

        //$invite->invited()->first()->notify(new InvitedNotifications($invite));
        event(new InvitedToCompetitionEvent($invite));
    }

    /**
     * Handle the Invite "updated" event.
     *
     * @param  \App\Models\Invite  $invite
     * @return void
     */
    public function updated(Invite $invite)
    {
        //
    }

    /**
     * Handle the Invite "deleted" event.
     *
     * @param  \App\Models\Invite  $invite
     * @return void
     */
    public function deleted(Invite $invite)
    {
        //
    }

    /**
     * Handle the Invite "restored" event.
     *
     * @param  \App\Models\Invite  $invite
     * @return void
     */
    public function restored(Invite $invite)
    {
        //
    }

    /**
     * Handle the Invite "force deleted" event.
     *
     * @param  \App\Models\Invite  $invite
     * @return void
     */
    public function forceDeleted(Invite $invite)
    {
        //
    }

}
