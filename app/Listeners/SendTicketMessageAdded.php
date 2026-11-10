<?php

namespace App\Listeners;

use App\Notifications\ticket\MessageAddedNotification;
use App\Notifications\ticket\TicketSavedAnnouncement;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendTicketMessageAdded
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
    public function handle($event)
    {
        $announcement = $event->announcement;
        $ticket  = $event->ticket;
    if ($event->notifyUser){
        Notification::send($ticket->user, new MessageAddedNotification($announcement,$ticket, true));

    }
    elseif (!$ticket->complatint){
        // a complaint never texts the site admin
        $adminUsers = getAdminUsers();
        $adminUsersCollection = \App\Models\User::whereIn('id', array_column($adminUsers, 'id'))->get();
        try {
            Notification::send($adminUsersCollection, new MessageAddedNotification($announcement,$ticket, true));
        }
        catch (\Throwable $e) {
            Log::build([
                'driver' => 'single',
                'path' => storage_path('logs/AnnouncementTicketListener.log'), // مسیر فایل لاگ
            ])->error('Error: ' . $e->getMessage(),[
                    'announcement' => $announcement,
                    'ticket_id' => $ticket->id ?? 'N/A',
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
            );
        }
    }

    }
}