<?php

namespace App\Listeners\User;

use App\Events\User\ChangeSettings;
use App\Events\User\ChangeTicketStatusEvent;
use App\Models\User;
use App\Notifications\User\TicketChangedNotification;
use Illuminate\Support\Facades\Log;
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


        try
        {

            // a complaint never texts the site admin; its parties are texted only if pro with SMS enabled
            $isComplaint = (bool) $ticket->complatint;

            Notification::send($user, new TicketChangedNotification($ticket, true, $isComplaint));

            // دریافت لیست ادمین‌ها
            $adminUsers = getAdminUsers();

            // ارسال نوتیفیکیشن به ادمین‌ها
            if (!$isComplaint && !empty($adminUsers) && !$currentUser->isAdmin())
            {
                $adminUsersCollection = \App\Models\User::whereIn('id', array_column($adminUsers, 'id'))->get();
                Notification::send($adminUsersCollection, new TicketChangedNotification($ticket, true));
            }
        }        catch (\Throwable $e) {
            Log::build([
                'driver' => 'single',
                'path' => storage_path('logs/AnnouncementTicketListener.log'), // مسیر فایل لاگ
            ])->error('Error: ' . $e->getMessage(),[
                    'ticket_id' => $ticket->id ?? 'N/A',
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]
            );
        }

    }
}
