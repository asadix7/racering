<?php

namespace App\Models\Traits;

use App\Competition\CompetitionStrategyFactory;
use App\Enums\MatchStatus;
use App\Events\Match\SetFinalTimeForMatchEvent;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Elimination\MatchesDeadLine;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Complaint;
use App\Models\MatchResultProposal;
use App\Models\MatchTimeConversation;
use App\Models\Participant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait MatchModelTrait
{
    protected static function booted()
    {
        static::updated(function (Model $model) {
            if ($model->isDirty('start_at')) {
                $originalStartAt = $model->getOriginal('start_at');
                $newStartAt      = $model->start_at;
                event(new SetFinalTimeForMatchEvent($model, $originalStartAt, $newStartAt));
            }
        });
    }


    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

    public function participant()
    {
        // ایجاد ارتباط با جدول participants بر اساس شرایط مشخص
        return $this->belongsTo(Participant::class, 'participant_id')->where('participant_type', 'User');
    }


    public function canSetTime(): bool
    {
        if (isAdmin()) {
            return true;
        }

        return $this->isEditable()
            && ($this->competition()->first()->canManage('set_time') || $this->hasValidStartTime());
    }


    private function competitionNotEnded(): bool
    {
        /** @var Competition $competition */
        $competition = $this->competition()->first();
        return $competition->isNotEnded();
    }


    private function hasValidStartTime(): bool
    {
        return is_null($this->start_at) || (int) Carbon::now()->diffInMinutes(Carbon::parse($this->start_at), false) >= 0;
    }

    private function competitionHasEnded(): bool
    {
        /** @var Competition $competition */

        $competition = $this->competition()->first();
        return $competition->isEnd();
    }




    public function matchTimeConversations()
    {
        return $this->morphMany(MatchTimeConversation::class, 'matchable');
    }

    public function resultProposals()
    {
        return $this->morphMany(MatchResultProposal::class, 'matchable');
    }

    // The result a player submitted that still waits for the opponent's answer
    public function pendingResultProposal(): ?MatchResultProposal
    {
        return $this->resultProposals()->where('status', MatchResultProposal::PENDING)->latest('id')->first();
    }

    // A rejected result stays under review (no new result for either player) until the match is settled
    public function disputedResultProposal(): ?MatchResultProposal
    {
        if ($this->isEnd()) {
            return null;
        }

        return $this->resultProposals()->where('status', MatchResultProposal::REJECTED)->latest('id')->first();
    }







    //public function IsActive


    public function status(): string
    {
        $statusLabel = MatchStatus::tryFrom($this->status)?->label() ?? 'وضعیت نامعتبر';

        if (MatchStatus::isWinnerStatus($this->status)) {
            $winner = $this->winner();
            if (!is_null($winner)) {
                $winnerText = $this->formatWinnerText($winner);
                return "{$statusLabel} {$winnerText}";
            }
        }

        return $statusLabel;
    }

    private function formatWinnerText($winner): string
    {

        if ($winner === 'tie') {
            return 'مساوی';
        }
        $url = $winner->isTeam() ? e($winner->getPlayerProfileLink()) : (optional($this->participant)?->url() ?? '#');
        $displayName = Str::limit($winner->displayName(false), 20);
        if ($winner->isTeam()) {
            $displayName = e($displayName);
        }
        return "<span class='d-block'>(<a class=\"winner-name\" href=\"{$url}\"> <i class=\"icon-crown\"></i> {$displayName} </a>)</span>";
    }

    public function getStatusAttribute(): int
    {
        $currentStatus = $this->attributes['status'];

        if ((int)$currentStatus !== MatchStatus::CANCELED->value) {

            $newStatus = $this->determineStatus();

            if ($newStatus !== $currentStatus) {
                $this->status = $newStatus;
                $this->save();
            }

            return $newStatus;
        }

        return $currentStatus;
    }

    private function determineStatus(): int
    {
        if ($this->isEnd()) {
            return MatchStatus::FINISHED->value;
        }

        if (is_null($this->start_at)) {
            return MatchStatus::SCHEDULE_PENDING->value;
        }

        if (!$this->has_host() || !$this->has_guest()) {
            return MatchStatus::BREAK->value;
        }

        $diff = (int) Carbon::now()->diffInMinutes(Carbon::parse($this->start_at), false);

        if ($diff > 0) {
            return $diff < 30
                ? MatchStatus::STARTING->value
                : MatchStatus::WAITING_TO_START->value;
        }

        return $diff <= -180
            ? MatchStatus::RESULT_PENDING->value
            : MatchStatus::ONGOING->value;
    }


    public function isRunning(): bool
    {
        return $this->status === MatchStatus::ONGOING->value;
    }


    public function winner()
    {
        if ($this->winner !== 'tie') {
            return $this->belongsTo(Participant::class, 'winner')->with('participant')->first();
        }
        return $this->winner;
    }


    public function IsCountableWinne()
    {
       return     ( $this->has_host() && $this->has_guest() ) ;
    }



    public function loser()
    {
        if ($this->winner == 'tie') {
            return null;
        }
        $participantData      = array_column($this->getParticipantData(), null, "participant_id");
        $hostId               = optional($this->host)->id;
        $guestId              = optional($this->guest)->id;
        $loserParticipantUUID = array_diff([$hostId, $guestId], [$this->winner]);

        $loserParticipantUUID = array_filter($loserParticipantUUID);
        if (empty($loserParticipantUUID)) {
            return null;
        }

        $loserParticipantUUID = reset($loserParticipantUUID);  // Get the first element
        return $participantData[$loserParticipantUUID] ?? null;
    }


    public function isEnd()
    {
        return !is_null($this->end_at);
    }

    public function isNotEnded()
    {
        return is_null($this->end_at);
    }

    public function haveStartTime()
    {
        return !is_null($this->start_at);
    }

    public function timestamp()
    {
        return Carbon::parse($this->start_at)->timestamp;
    }
    public function time()
    {
        return is_null($this->start_at) ? '-' : verta($this->start_at)->format('Y-n-j H:i');
    }
    public function result()
    {
        $data = [];

        if ($data['host']['exists'] = $this->has_host()) {
            /** @var Participant $host */
            $host = $this->host()->first();

            if ($host) {
                $data['host']['displayName']     = $host->displayName(false)         ?? "";
                $data['host']['displayNameLink'] = $host->displayNameWithlink() ?? "";
                $data['host']['PlayerGameID']    = $this->playerGameId($host);
                $data['host']['url']             = $host->getPlayerProfileLink() ?? '';
                $data['host']['score']           = is_null($this->host_score) ? 0 : (int)$this->host_score;
            } else {
                // مقداردهی پیش‌فرض یا هندل کردن نبودن `host`
                $data['host']['displayName']     = "";
                $data['host']['displayNameLink'] = "";
                $data['host']['PlayerGameID']    = "";
                $data['host']['url']             = '';
                $data['host']['score']           = 0;
            }
        }
        if ($data['guest']['exists'] = $this->has_guest()) {
            /** @var Participant $guest */
            $guest = $this->guest()->first();

            if ($guest) {
                $data['guest']['displayName']     = $guest->displayName(false)         ?? "";
                $data['guest']['displayNameLink'] = $guest->displayNameWithlink() ?? "";
                $data['guest']['PlayerGameID']    = $this->playerGameId($guest);
                $data['guest']['url']             = $guest->getPlayerProfileLink() ?? '';
                $data['guest']['score']           = is_null($this->guest_score) ? 0 : (int)$this->guest_score;
            } else {
                // مقداردهی پیش‌فرض یا هندل کردن نبودن `host`
                $data['guest']['displayName']     = "";
                $data['guest']['displayNameLink'] = "";
                $data['guest']['PlayerGameID']    = "";
                $data['guest']['url']             = '';
                $data['guest']['score']           = 0;
            }
        }

        //Winner
        $data['winner'] = $this->winner;
        $data['status'] = [
            'code'    => $this->status,
            'message' => $this->status(),
        ];
        return $data;
    }


    public function getParticipantUsers()
    {
        $data = [];

        if ($this->has_host()) {
            $data['host'] = $this->host()->first();

        }
        if ($this->has_guest()) {
            $data['guest'] = $this->guest()->first();

        }

        return $data;
    }

    public function getPlayerUserIDs()
    {
        $data = [];
        $host = $this->host()->first();
        if ($host && $host->user) {
            $data[] = $host->user->id;
        }

        $guest = $this->guest()->first();
        if ($guest && $guest->user) {
            $data[] = $guest->user->id;
        }
        return $data;
    }

    public function getParticipantData()
    {
        $data = [];
        // Host
        if ($data['host']['exists'] = $this->has_host()) {
            /** @var Participant $host */
            $host                           = $this->host()->first();
            $data['host']['user_id']        = $this->playerUserId($host);
            $data['host']['participant_id'] = $host->id;
        }
        //Guest
        if ($data['guest']['exists'] = $this->has_guest()) {
            /** @var Participant $guest */
            $guest                           = $this->guest()->first();
            $data['guest']['PlayerGameID']   = $this->playerGameId($guest);
            $data['guest']['participant_id'] = $guest->id;
            $data['guest']['user_id']        = $this->playerUserId($guest);
        }

        return $data;
    }

    public function getCurrentUserParticipantID($curren_user_id)
    {
        $array = $this->getParticipantData();

        $host =$array['host'] ?? false;
        $guest = $array['guest'] ?? false;

        if($host && ($host['user_id'] ?? false) === $curren_user_id){
            $participant_id = $array['host']['participant_id'] ?? "";
        }else if($guest && ($guest['user_id'] ?? false) === $curren_user_id){
            $participant_id = $array['guest']['participant_id'] ?? "";
        }else {
            $participant_id = false;
        }


        return $participant_id;
    }
    public function getUserRoleInMatch($curren_user_id)
    {
        $array = $this->getParticipantData();
        // چک کردن در بخش host
        if (($array['host']['user_id'] ?? null) === $curren_user_id) {
            return 'host';
        } elseif (($array['guest']['user_id'] ?? null) === $curren_user_id) {
            return 'guest';
        } else {
            return false;
        }
    }
    public function getCompetitorInMatch($curren_user_id)
    {
        $array = $this->getParticipantData();
        // چک کردن در بخش host
        if (($array['host']['user_id'] ?? null) === $curren_user_id) {
            return $this->guest;
        } elseif (($array['guest']['user_id'] ?? null) === $curren_user_id) {
            return $this->host;
        } else {
            return false;
        }
    }


    public function hasUserParticipation($user_id = 0)
    {
        return(
            $this->competition->caneEdit() || in_array($user_id, $this->getPlayerUserIDs())
        );
    }




    public function has_host()
    {
        return !is_null($this->host_id)&& !empty($this->host()->first());
    }
    public function has_guest()
    {
        return  (!is_null($this->guest_id) && !empty($this->guest()->first()));
    }


    public function playerGameId($participant, $gameID = null)
    {
        //  $gameID = empty($gameID) ? $this->competition->game()->id : $gameID;

        $gameID = empty($gameID) ? optional($this->competition->game())->id : $gameID;

        $competition_consoles = $this->competition->consoles()->get()->pluck("id");

        if ($participant->participant_type != "User") {
            return  "";
        }
        /** @var Participant $participant */
        return $participant->getPlayerGameIdForGame($competition_consoles);
    }

    public function playerUserId(Participant $participant)
    {
        if ($participant->participant_type != "User") {
            return  "";
        }
        return optional($participant->user)->id ?? "";
    }




    public function canSetResult(): bool
    {
        if(isAdmin()){
            return  true;
        }

        /** @var Competition $competition */

        $competition = $this->competition()->first();

        // once the stage deadline is over the organizer can record a result even if no time was ever set
        if ($competition->canManage('set_result') && $this->isPastDeadline() && $this->isEditable()) {
            return true;
        }

        return $this->isEditable() &&
               $this->hasStarted() &&
            (
                !is_null($this->start_at)
                || !($this->isCurrentStepOfCompetition($competition))
            );
    }

    private function hasStarted(): bool
    {
        return !is_null($this->start_at)
            && (int) Carbon::now()->diffInMinutes(Carbon::parse($this->start_at), false) <= 0;
    }

    private function isCurrentStepOfCompetition($competition): bool
    {
        return $competition->currentStep() === $this->step();
    }

    public function isEditable(): bool
    {
        if(isAdmin()){
            return  true;
        }

        /** @var Competition $competition */

        $competition = $this->competition()->first();
        return (
                $this->isNotEnded() &&
                $this->notCanceled() &&
                $competition->isNotEnded());
    }

    public function notCanceled(){
        return (int)$this->status !== MatchStatus::CANCELED->value;
    }




    public function getHostName()
    {
        if ($this->host?->isTeam()) {
            return $this->host->displayName();
        }
        return $this->host->user()->first("username")->username ?? '';
    }
    public function getGuestName()
    {
        if ($this->guest?->isTeam()) {
            return $this->guest->displayName();
        }
        return $this->guest->user()->first("username")->username ?? '';
    }



    public function filled()
    {
        return (!is_null($this->host_id) && !is_null($this->guest_id));
    }


    public function getEndTime()
    {
        if ($this->group_competition_id ?? 0) {
            return is_null($this->competitionGroup->end_at) ? null : $this->competitionGroup->end_at;
        } elseif ($this->league_weeks_id) {
            return is_null($this->LeagueWeeks->end_at) ? null : $this->LeagueWeeks->end_at;
        } else {
            $MatchesDeadLine = $this->stepDeadLine((int) $this->step);
            // the third-place match is played alongside the final, whose step holds the deadline
            if (is_null($MatchesDeadLine) && $this->is_third_place) {
                $MatchesDeadLine = $this->stepDeadLine((int) $this->step + 1);
            }
            return is_null($MatchesDeadLine) ? null : $MatchesDeadLine->end_at;
        }
    }

    private function stepDeadLine(int $step): ?MatchesDeadLine
    {
        return MatchesDeadLine::query()
            ->where(['competition_id' => $this->competition_id, 'step' => $step])
            ->first();
    }

    // The stage (round, group or week) this match belongs to is over
    public function isPastDeadline(): bool
    {
        $deadline = $this->getEndTime();

        return !is_null($deadline) && Carbon::now()->greaterThanOrEqualTo(Carbon::parse($deadline));
    }

    public function getMatchIsOnline()
    {
        return $this->competition()->first()->is_online;
    }

    public function allowSetTime()
    {
        if (isAdmin()) {
            return  true;
        }

        if (!($this->getMatchIsOnline())) {
            return false;
        }


        if (
            ($this->checkCountUserSetEndTime() && !$this->checkLoginUserAllowSetTime())
            || $this->isEnd()
        ) {
            return false;
        }

        return true;
    }




    public function checkLoginUserAllowSetTime()
    {
        if (isAdmin()) {
            return  true;
        }
        $currentUser_ID = auth()->user()->id;


        return !$this->matchTimeConversations()->where(['user_id' => $currentUser_ID])->exists();
    }

    public function getMatchTimeConversationTable()
    {
        return $this->matchTimeConversations;
    }

    public function countUserSetEndTime()
    {
        return   $this->getMatchTimeConversationTable()->count();
    }

    public function checkCountUserSetEndTime()
    {
        return  ($this->getMatchTimeConversationTable()->count() < 2 && !isAdmin()) ? true : false;
    }

    public function getMatchTimeConversation()
    {
        $PlayerIds = $this->getPlayerUserIDs();
        return  $this->matchTimeConversations()->whereIn('user_id', $PlayerIds)->latest();
    }

    public function getMatchTimeConversationActionState($currentUserID)
    {
        $rows = $this->getMatchTimeConversation()->get();

        $count = $rows->count();

        if (isAdmin()) {
            return  $state = 0;
        }


        switch ($count) {
            case 1:
                if ($this->checkLoginUserAllowSetTime()) {
                    $state = 1;
                }//Time and Message
                else {
                    $state = 2;
                }//Just see the text and waiting competitor
                break;
            case 2:
                if ($this->checkLoginUserAllowSetTime()) {
                    $state = 3; //Time and Message
                } else {
                    $lastSenderID = $rows->first()->user_id;
                    if ($lastSenderID != $currentUserID) {
                        $state = 4; //Time and Message
                    } else {
                        $state = 2;//Just see the text and admin request
                    }
                }
                break;
            case 3:
                $state = 5;//  waiting admin set
                break;

            default:
                $state = 0;//Time and Message
        }




        return $state;
    }


    public function getWhenMatchMustFinished()
    {
        return  $this->getEndTime();
    }


    public function getNameOfStep()
    {
        if (!is_null($this->group_competition_id)) {
            return "گروه " . ($this->competitionGroup->group_name);
        } elseif (!is_null($this->league_weeks_id)) {
            return  "هفته " . ($this->LeagueWeeks->week);
        } else {
            return "مرحله " . $this->step();
        }
    }


    public function complaints(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Complaint::class, 'matchable');
    }

    // The newest complaint (ticket) filed for this match, optionally only one filed by $userId
    public function latestComplaint($userId = null): ?Complaint
    {
        $query = $this->complaints();
        if ($userId) {
            $query->where('user_id', $userId);
        }

        return $query->latest('id')->first();
    }

    // A rejected result with a filed complaint, shown to the organizer next to the result button
    public function disputeComplaint(): ?Complaint
    {
        return $this->disputedResultProposal() ? $this->latestComplaint() : null;
    }

    public function isPlayerOfMatch($userId): bool
    {
        $PlayerIds = $this->getPlayerUserIDs();
        return in_array($userId, $PlayerIds);
    }

    // A player may complain once the match is over, or after rejecting the result the opponent submitted
    public function canUserComplain($userId): bool
    {
        if (!$this->isPlayerOfMatch($userId)) {
            return false;
        }
        if ($this->isEnd()) {
            return !$this->complaintDeadlinePassed();
        }
        // no deadline while the match has no final result: the complaint is the only way to settle a rejected one
        return $this->resultProposals()
            ->where(['status' => MatchResultProposal::REJECTED, 'responder_id' => $userId])->exists();
    }

    // Complaints close this many minutes before the next stage starts
    public static function complaintCloseMinutes(): int
    {
        return 30;
    }

    public function complaintDeadline(): ?Carbon
    {
        $start = $this->nextStageStartAt();
        return $start ? $start->copy()->subMinutes(static::complaintCloseMinutes()) : null;
    }

    public function complaintDeadlinePassed(): bool
    {
        $deadline = $this->complaintDeadline();
        return $deadline !== null && Carbon::now()->greaterThanOrEqualTo($deadline);
    }

    // Earliest scheduled start of the stage that follows this match; null while it is not scheduled (or there is none)
    public function nextStageStartAt(): ?Carbon
    {
        $start = null;

        if ($this instanceof Matches) {
            // the third-place match is played alongside the final, so the final is not a "next stage" for it
            $start = Matches::where('competition_id', $this->competition_id)
                ->where('step', '>', $this->step + ($this->is_third_place ? 1 : 0))
                ->whereNotNull('start_at')
                ->min('start_at');
        } elseif ($this instanceof GroupMatch) {
            // the group stage is followed by the knockout bracket
            $start = Matches::where('competition_id', $this->competition_id)
                ->whereNotNull('start_at')
                ->min('start_at');
        } elseif ($this instanceof LeagueMatch) {
            $week = $this->leagueWeeks;
            if ($week) {
                $next = $week->newQuery()
                    ->where('competition_id', $week->competition_id)
                    ->where('week', '>', $week->week)
                    ->orderBy('week')
                    ->first();
                if ($next) {
                    $start = collect([$next->start_at, $next->league_matches()->whereNotNull('start_at')->min('start_at')])
                        ->filter()
                        ->map(fn ($t) => Carbon::parse($t))
                        ->min();
                }
            }
        }

        return $start ? Carbon::parse($start) : null;
    }

    public function getMatchTypeID(): string
    {
        switch ($this) {
            case $this instanceof Matches:
                $type = CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER;
                break;
            case $this instanceof LeagueMatch:
                $type = CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER;
                break;
            case $this instanceof GroupMatch:
                $type = CompetitionStrategyFactory::GROUP_TYPE_NUMBER;
                break;
            default:
                $type = CompetitionStrategyFactory::ELIMINATION_TYPE_NUMBER;
        }
        return $type;
    }

    public function getMatchLink()
    {
        $matchTypeID = $this->getMatchTypeID();
        return route("dashboard.matches", ["matchId" => $this->id, "type" => $matchTypeID]);
    }




    public function statusOld()
    {
        $statuses = [
            'کنسل شده',
            'در انتظار زمانبندی',
            'در حال شروع ...',
            'در حال برگزاری',
            'در حال استراحت',
            'تمام شده',
            'در انتظار تعیین نتیجه',
            'در انتظار شروع',

        ];
        if (in_array($this->status, [3, 5])) {
            $winner = $this->winner();
            if (!is_null($winner)) {
                if ($winner == 'tie') {
                    $winnerText = "مساوی";
                } else {
                    $url         = optional($this->participant)->url() ?? '#';
                    $displayName = Str::limit($winner->displayName(false), 20);
                    $winnerText  = "<span class='d-block'>(<a class=\"winner-name\" href=\"{$url}\"> <i class=\"icon-crown\"></i> {$displayName} </a>)</span>";
                }
                return "{$statuses[$this->status]} {$winnerText}";
            }
        }
        return @$statuses[$this->status];
    }

}
