<?php

namespace App\Listeners\Match;

use App\Enums\CompetitionLogStatus;
use App\Events\Match\SetMatchResult;
use App\Models\Competition\Competition;
use App\Notifications\Channels\LogChannel;
use App\Notifications\Match\SetResultCompetitionNotification;
use Illuminate\Support\Facades\Notification;

class SetMatchResultListener
{
    /**
     * Handle the event.
     *
     * @param SetMatchResult $event
     * @return void
     */
    public function handle(SetMatchResult $event)
    {
        $match       = $event->match;
        $competition = $event->competition;
        if ($competition->is_team) {
            app(\App\Services\Competition\TeamMatchNotifications::class)->send($competition, $match, 'result');
            return;
        }
        $this->setCompetitionLogChanges($competition, $match);
        $this->sendNotification($competition, $match);
    }
    protected function setCompetitionLogChanges(Competition $competition, $match)
    {
        $text = $this->getResultText($match);

        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::SetResult,
            'data'           => $text,
        ]);
    }
    private function sendNotification(Competition $competition, $match)
    {
        $this->notifyParticipants($competition, $match);
        $this->notifyFollowers($competition, $match);
    }
    protected function notifyParticipants(Competition $competition, $match)
    {
        if ($match->has_host()) {
            $match->host()->first()->user->notify(new SetResultCompetitionNotification($competition, $match));
        }
        if ($match->has_guest()) {
            $match->guest()->first()->user->notify(new SetResultCompetitionNotification($competition, $match));
        }
    }
    protected function notifyFollowers(Competition $competition, $match)
    {
        $followers = $competition->followers()->get()->pluck('user');
        // حذف کاربران تکراری (با توجه به id)
        $uniqueUsers = $followers->unique('id');
        Notification::send($uniqueUsers, new SetResultCompetitionNotification($competition, $match, false));
    }
    private function getResultText($match)
    {
        $hostUser = $guestUser = " - ";
        if ($match->has_host()) {
            $hostUser = $match->host->displayNameWithlink();
        }
        if ($match->has_guest()) {
            $guestUser = $match->guest->displayNameWithlink();
        }
        $result = $hostUser . " " . $match->host_score . ' - ' . $guestUser . " " . $match->guest_score;

        return "مسابقه بین  میزبان : $hostUser و  مهمان : $guestUser ثبت شد. نتیجه: $result";
    }
}
