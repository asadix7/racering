<?php

namespace App\Observers;

use App\Events\User\ChangeSettings;
use App\Models\User;

class UserObserver
{
    /**
     * Handle the Card "created" event.
     *
     * @param  \App\Models\Card  $card
     * @return void
     */
    public function created(User $card)
    {
        //
    }

    /**
     * Handle the Card "updated" event.
     *
     * @param  \App\Models\User  $card
     * @return void
     */
    public function updated(User $user)
    {
        $changes  = $user->getChanges();
        $original = $user->getOriginal();


        // فقط در صورتی که فیلدهای phone یا password تغییر کرده باشند
        if (array_key_exists('phone', $changes) || array_key_exists('password', $changes)) {
            event(new ChangeSettings($user, $changes, $original));
        }



    }
}
