<?php

namespace App\Listeners\Competition;

use App\Enums\CompetitionLogStatus;
use App\Enums\CompetitionStatus;
use App\Events\Competition\CompetitionUpdated;
use App\Models\Competition\Competition;
use App\Notifications\competition\CompetitionChangedNotification;
use App\Services\CompetitionLogger;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class HandleCompetitionUpdateNotification
{
    private CompetitionUpdated $event;
    private CompetitionLogger $competitionLogger;

    public const ACTIVESMSCHANCELL   = true;
    public const DEACTIVESMSCHANCELL = false;

    protected $changesForLogging = [
        'start_at', 'slug', 'content', "rules", "Prizes",
    ];
    protected $changesForNotifications = [
        "rules", "Prizes", 'start_at',
    ];



    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct(CompetitionLogger $competitionLogger)
    {
        $this->competitionLogger = $competitionLogger;
    }



    /**
     * Handle the event.
     *
     * @param  \App\Events\Competition\CompetitionUpdated  $event
     * @return void
     */
    public function handle(CompetitionUpdated $event)
    {
        $this->event = $event;
        $changes     = $event->changes;
        $competition = $event->competition;
        $this->handleStatusChanges($competition, $changes);
        $this->handleOtherChanges($competition, $changes);
    }

    private function handleStatusChanges(Competition $competition, array $changes): void
    {

      //  dd($changes);

        if (array_key_exists('status', $changes)) {
            $status = $changes['status'];

            if ($competition->isCanceled($status)) {
                $this->processChange($competition, [CompetitionLogStatus::CANCELING_KEY_ACTION => $status]);
            } elseif ($competition->isEnd($status)) {
                $this->processNotification($competition, [CompetitionLogStatus::ENDING_KEY_ACTION => $status]);
                $this->createEndTweet($competition);
            } elseif (in_array($status, [CompetitionStatus::BREAK_TIME, CompetitionStatus::IN_PROGRESS])) {
                $this->processChange($competition, ['StartGame' => $status]);
            }
        }
    }
    private function handleOtherChanges(Competition $competition, array $changes): void
    {
        $loggingChanges      = array_intersect_key($changes, array_flip($this->changesForLogging));
        $notificationChanges = array_intersect_key($changes, array_flip($this->changesForNotifications));

        if (!empty($notificationChanges)) {
            $this->processNotification($competition, $notificationChanges);
        }

        if (!empty($loggingChanges)) {
            $this->setCompetitionLogChanges($competition, $loggingChanges);
        }
    }

    private function processChange(Competition $competition, array $changes): void
    {
        $this->processNotification($competition, $changes);
        $this->setCompetitionLogChanges($competition, $changes);
    }
    private function processNotification(Competition $competition, array $changes): void
    {
        $this->notifyParticipants($competition, $changes, self::ACTIVESMSCHANCELL);
        $this->notifyFollowers($competition, $changes, self::DEACTIVESMSCHANCELL);
    }
    protected function notifyParticipants(Competition $competition, $changes)
    {
        $participants     = $competition->participants()->with('user')->get();
        $participantUsers = $participants->pluck('user')->filter();

        // لاگ کردن کاربران برای بررسی
        foreach ($participantUsers as $user) {
            Log::info('Sending notification to user:', ['id' => $user->id, 'email' => $user->email]);
        }

        Notification::send($participantUsers, new CompetitionChangedNotification($competition, $changes, self::ACTIVESMSCHANCELL));
    }


    private function notifyFollowers(Competition $competition, array $changes): void
    {
        $followers = $competition->followers()->get()->pluck('user');
        // حذف کاربران تکراری (با توجه به id)
        $uniqueUsers = $followers->unique('id');
        Notification::send($uniqueUsers, new CompetitionChangedNotification($competition, $changes, self::DEACTIVESMSCHANCELL));
    }


    protected function setCompetitionLogChanges(Competition $competition, $changes)
    {
        $this->competitionLogger->setCompetitionLogChanges($competition, $changes, $this->event->oldData);
    }

    private function createEndTweet(Competition $competition): void
    {
        $creator = $competition->creator();
        if (!$creator) return;

        $alreadyPublished = $creator->tweets()
            ->where('type', 'competition')
            ->where('content->competition_id', $competition->id)
            ->where('content->is_ended', true)
            ->exists();
        if ($alreadyPublished) return;

        $champion     = $competition->participants()->where('placement', 1)->first();
        $championName = $champion ? $champion->displayName() : null;

        $creator->tweets()->create([
            'from_id' => $creator->id,
            'to_id'   => $creator->id,
            'title'   => $championName
                ? "{$championName} قهرمان {$competition->title} شد."
                : 'مسابقه به پایان رسید',
            'type'    => 'competition',
            'publish' => 1,
            'content' => [
                'competition_id' => $competition->id,
                'is_ended'       => true,
                'champion_name'  => $championName,
            ],
        ]);
    }
}
