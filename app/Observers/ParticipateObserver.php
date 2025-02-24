<?php

namespace App\Observers;

use App\Events\CreateEliminationMatches;
use App\Models\Competition\Competition;
use App\Models\Participant;

class ParticipateObserver
{
    /**
     * Handle the Participant "created" event.
     *
     * @param  \App\Models\Participant  $participant
     * @return void
     */
    public function created(Participant $participant)
    {
        //Create Match

        /** @var Competition $competition */

        // فعال کردن رویداد StatusUpdatedToActive
      //  event(new CreateParticipants($participant, 'observer'));

        //new Participant Log

        //$user = $participant->participant();
        //$competition->notify(new CompetitionLog("<",$user->username()));
    }

    /**
     * Handle the Participant "updated" event.
     *
     * @param  \App\Models\Participant  $participant
     * @return void
     */
    public function updated(Participant $participant)
    {
        //
    }

    /**
     * Handle the Participant "deleted" event.
     *
     * @param  \App\Models\Participant  $participant
     * @return void
     */
    public function deleted(Participant $participant)
    {
        //
    }

    /**
     * Handle the Participant "restored" event.
     *
     * @param  \App\Models\Participant  $participant
     * @return void
     */
    public function restored(Participant $participant)
    {
        //
    }

    /**
     * Handle the Participant "force deleted" event.
     *
     * @param  \App\Models\Participant  $participant
     * @return void
     */
    public function forceDeleted(Participant $participant)
    {
        //
    }
}
