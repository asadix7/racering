<?php

namespace App\Listeners;

use App\Notifications\User\AuthNotifications;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class UserLoginLogoutListener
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
     * Handle user login event.
     *
     * @param  \Illuminate\Auth\Events\Login  $event
     * @return void
     */
    public function handleLogin(Login $event)
    {
        $event->user->notify(new AuthNotifications($event));
    }
    /**
     * Handle user logout event.
     *
     * @param  \Illuminate\Auth\Events\Logout  $event
     * @return void
     */
    public function handleLogout(Logout $event)
    {
        $event->user->notify(new AuthNotifications($event));
    }
}
