<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

class ActiveUserAfterLogin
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
     * @param  object  $event
     * @return void
     */
    public function handle(Login $event)
    {
        $user           = $event->user;
        $user->inactive = 0;
        $user->save();
    }
}
