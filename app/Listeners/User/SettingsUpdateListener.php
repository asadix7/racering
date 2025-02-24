<?php

namespace App\Listeners\User;

use App\Events\User\ChangeSettings;
use App\Notifications\User\UserSettingsChangedNotification;
use Illuminate\Support\Facades\Notification;

class SettingsUpdateListener
{
    private ChangeSettings $event;

    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
    }

    /**
     * Handle the event.
     *
     * @param  ChangeSettings  $event
     * @return void
     */
    public function handle(ChangeSettings $event)
    {
        $user = $event->user;
        Notification::send($user, new UserSettingsChangedNotification($user, $event->changes, $event->original));
    }
}
