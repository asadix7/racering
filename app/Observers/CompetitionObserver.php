<?php

namespace App\Observers;

use App\Events\Competition\CompetitionUpdated;
use App\Models\Competition\Competition;

class CompetitionObserver
{
    /**
     * Handle the Competition "created" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function created(Competition $competition)
    {
        //New Competition Tweet
        $user = $competition->creator();

        $user->tweets()->create([
            'from_id' => $user->id,
            'to_id'   => $user->id,
            'title'   => 'مسابقه جدید ایجاد شد',
            'type'    => 'competition',
            'publish' => 1,
            'content' => [
                'competition_id' => $competition->id,
            ],
        ]);
    }

    /**
     * Handle the Competition "updated" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function updated(Competition $competition)
    {
        event(new CompetitionUpdated($competition, $competition->getChanges()));
    }




    /**
     * Handle the Competition "deleted" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function deleted(Competition $competition)
    {
        //
    }

    /**
     * Handle the Competition "restored" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function restored(Competition $competition)
    {
        //
    }

    /**
     * Handle the Competition "force deleted" event.
     *
     * @param  \App\Models\Competition\Competition  $competition
     * @return void
     */
    public function forceDeleted(Competition $competition)
    {
        //
    }
}
