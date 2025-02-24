<?php

namespace App\Listeners\User;

use App\Events\User\ChangeSettings;
use App\Events\User\ChangeTicketStatusEvent;
use App\Models\User;
use App\Notifications\User\TicketChangedNotification;
use Illuminate\Support\Facades\Notification;

class TicketUpdateListener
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
     * @param  ChangeTicketStatusEvent  $event
     * @return void
     */
    public function handle(ChangeTicketStatusEvent $event)
    {
        /** @var User $currentUser */

        $currentUser = Auth()->user();
        $ticket = $event->ticket;
        /** @var User $user */

        $user   = $ticket->user()->first();



        Notification::send($user, new TicketChangedNotification($ticket, $event->changes));

        // دریافت لیست ادمین‌ها
        $adminUsers = getAdminUsers();

        // ارسال نوتیفیکیشن به ادمین‌ها
        if (!empty($adminUsers)  && !$currentUser->isAdmin() ) {
            $adminUsersCollection = \App\Models\User::whereIn('id', array_column($adminUsers, 'id'))->get();
            Notification::send($adminUsersCollection, new TicketChangedNotification($ticket, $event->changes));
        }

    }
}
