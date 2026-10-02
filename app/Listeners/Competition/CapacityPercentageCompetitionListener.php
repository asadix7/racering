<?php

namespace App\Listeners\Competition;

use App\Enums\CompetitionLogStatus;
use App\Events\Competition\RegisterCompetition;
use App\Models\Competition\Competition;
use App\Notifications\Channels\LogChannel;
use App\Notifications\competition\CapacityPercentageCompetitionNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CapacityPercentageCompetitionListener
{
    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\RegisterCompetition  $event
     * @return void
     */
    public function handle(RegisterCompetition $event)
    {
        $competition = $event->competition;
        $percent     = $competition->checkPercentageOfCapacity();

        if ($percent) {
            try {
                $this->setCompetitionLogChanges($competition, $percent);
                $this->sendNotification($competition, $percent);
            } catch (\Exception $e) {
                Log::channel('debug')->error('Competition CapacityPercentageCompetitionListener:', $e->getMessage());
            }
        }
    }
    protected function setCompetitionLogChanges(Competition $competition, $percent)
    {
        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::CapacityPercentage,
            'data'           => $percent . ' از ظرفیت شرکت کننده پر شده است ',
        ]);
    }

    private function sendNotification(Competition $competition, string $percent)
    {
        $followers        = $competition->followers()->get();
        $participants     = $competition->participants()->with("user")->get();
        $followerUsers    = $followers->pluck('user');
        $participantUsers = $participants->pluck('user');

        $allUsers = $followerUsers->merge($participantUsers);
        // حذف کاربران تکراری (با توجه به id)
        $uniqueUsers = $allUsers->unique('id');

        Notification::send($uniqueUsers, new CapacityPercentageCompetitionNotification($competition, $percent));
    }
}
