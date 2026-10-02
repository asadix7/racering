<?php

namespace App\Observers;

use App\Models\Competition\Elimination\Matches;

class MatchesObserver
{
    /**
     * Handle the Matches "created" event.
     *
     * @param  \App\Models\Competition\Elimination\Matches  $matches
     * @return void
     */
    public function created(Matches $matches)
    {
        //
    }

    /**
     * Handle the Matches "updated" event.
     *
     * @param  \App\Models\Competition\Elimination\Matches  $matches
     * @return void
     */
    public function updated(Matches $match)
    {
        //dd($match,$match->status);
    }

    /**
     * Handle the Matches "deleted" event.
     *
     * @param  \App\Models\Competition\Elimination\Matches  $matches
     * @return void
     */
    public function deleted(Matches $matches)
    {
        //
    }

    /**
     * Handle the Matches "restored" event.
     *
     * @param  \App\Models\Competition\Elimination\Matches  $matches
     * @return void
     */
    public function restored(Matches $matches)
    {
        //
    }

    /**
     * Handle the Matches "force deleted" event.
     *
     * @param  \App\Models\Competition\Elimination\Matches  $matches
     * @return void
     */
    public function forceDeleted(Matches $matches)
    {
        //
    }
}
