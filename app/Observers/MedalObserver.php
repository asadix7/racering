<?php

namespace App\Observers;

use App\Models\Invite;
use App\Models\Medal;

class MedalObserver
{
    /**
     * Handle the Invite "created" event.
     *
     * @param  \App\Models\Medal  $medal
     * @return void
     */
    public function created(Medal $medal)
    {
    }
}
