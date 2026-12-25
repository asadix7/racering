<?php

namespace App\Listeners\Match;

use App\Enums\CompetitionLogStatus;
use App\Events\Match\SetFinalTimeForMatchEvent;
use App\Notifications\Channels\LogChannel;
use App\Notifications\Match\MatchTimeSet;

class SendNotificationAndSelCompetitionLogToParticipants
{
    protected $matchTime;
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
     * @param    $event
     * @return void
     */
    public function handle(SetFinalTimeForMatchEvent $event)
    {
        $matchable       = $event->match;
        $competition = $matchable->competition()->first();
        if ($competition?->is_team) {
            app(\App\Services\Competition\TeamMatchNotifications::class)->send($competition, $matchable, 'time');
            return;
        }
        $originalStartAt = $event->originalStartAt;
        $newStartAt      = $event->newStartAt;
        $this->matchTime = $matchable->start_at;

        $updateTime = false;

        // بررسی اینکه آیا مقدار اولیه null بوده و مقدار جدید null نیست
        if (!is_null($originalStartAt) && $originalStartAt !== $newStartAt) {
            $updateTime = true;
        }

        $this->invokeCompetitionLog($matchable, $updateTime, $event);

        $this->SendNotify($matchable, $updateTime);
    }

    private function SendNotify($matchable, $updateTime)
    {
        $competition = $matchable->competition()->first();

        foreach ($matchable->getParticipantUsers() as $participant) {
            $participant->user->notify(new MatchTimeSet($competition, $this->matchTime, $matchable));
        }
    }

    private function invokeCompetitionLogold($match, bool $updateTime, $event)
    {
        $competition     = $match->competition()->first();
        $originalStartAt = $event->originalStartAt;
        $newStartAt      = $event->newStartAt;

        if ($match->has_host()) {
            $hostUser = $match->host->displayNameWithlink();
        }
        if ($match->has_guest()) {
            $guestUser = $match->guest->displayNameWithlink();
        }
        $updateTimeText = $updateTime ? "تغییر" : " ست شد ";
        $v              = verta($newStartAt);
        $newDate        = $v->format("Y-m-d");
        $newTime        = $v->format("H:i");


        if (!is_null($originalStartAt)) {
            $v    = verta($originalStartAt);
            $date = $v->format("Y-m-d");
            $time = $v->format("H:i");
            $text = "مسابقه بین $hostUser و $guestUser از $date و $time. به $newDate و $newTime $updateTimeText کرد";
        } else {
            $text = "مسابقه بین $hostUser و $guestUser  درتایخ  $newDate و ساعت$newTime $updateTimeText ";
        }

        //  $result = $hostUser." ".$match->host_score . ' - ' . $guestUser." ".$match->guest_score;


        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::SetTimeForMatch,
            'data'           => $text,
        ]);
    }

    private function invokeCompetitionLog($match, bool $updateTime, $event)
    {
        $competition     = $match->competition()->first();
        $originalStartAt = $event->originalStartAt;
        $newStartAt      = $event->newStartAt;

        // بررسی وجود host و guest
        $hostUser = $match->has_host() && $match->host
            ? $match->host->displayNameWithlink()
            : 'بدون میزبان';

        $guestUser = $match->has_guest() && $match->guest
            ? $match->guest->displayNameWithlink()
            : 'بدون مهمان';

        $updateTimeText = $updateTime ? "تغییر" : " ست شد ";
        $v              = verta($newStartAt);
        $newDate        = $v->format("Y-m-d");
        $newTime        = $v->format("H:i");

        if (!is_null($originalStartAt)) {
            $v    = verta($originalStartAt);
            $date = $v->format("Y-m-d");
            $time = $v->format("H:i");
            $text = "مسابقه بین $hostUser و $guestUser از $date و $time به $newDate و $newTime $updateTimeText.";
        } else {
            $text = "مسابقه بین $hostUser و $guestUser در تاریخ $newDate و ساعت $newTime $updateTimeText.";
        }

        // ذخیره در لاگ
        $log = new LogChannel();
        $log->invokeStoreLog([
            'competition_id' => $competition->id,
            'type'           => CompetitionLogStatus::SetTimeForMatch,
            'data'           => $text,
        ]);
    }


}
