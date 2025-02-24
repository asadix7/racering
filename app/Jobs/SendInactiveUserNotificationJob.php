<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\InactiveUserNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class SendInactiveUserNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $inactiveUsers = User::where('last_seen', '<',Carbon::now()->subDay(7))

            ->where("id",10)->get();

        foreach ($inactiveUsers as $user) {
            /** @var User $user */
            $unreadMessages = $user->getUnreadNotifications()->count();


            if ($unreadMessages > 0) {
                $user->notify(new InactiveUserNotification($unreadMessages));
            }
        }
    }


}
