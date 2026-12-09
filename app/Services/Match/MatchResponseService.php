<?php

namespace App\Services\Match;

use App\Competition\CompetitionStrategyFactory;
use App\Competition\Commands\SetResultCompetitionCommand;
use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Competition\Leauge\LeagueWeek;
use App\Models\MatchResultProposal;
use App\Models\MatchTimeConversation;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Notifications\Match\MatchResultAnswered;
use App\Notifications\Match\MatchTimeSet;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Answers the two things a player is asked by the opponent: a proposed start time and a submitted result.
 * Used by the notification lists, the site-wide time popup and the matches page.
 */
class MatchResponseService
{
    use CompetitionMatchesTrait;

    public function findMatch(int $type, $matchId)
    {
        $model = match ($type) {
            CompetitionStrategyFactory::LEAGUE_TYPE_NUMBER => LeagueMatch::class,
            CompetitionStrategyFactory::GROUP_TYPE_NUMBER  => GroupMatch::class,
            default                                        => Matches::class,
        };

        return $model::find($matchId);
    }

    // The opponent's proposed start time that $user still has to answer, or null
    public function timeOffer(User $user, $match): ?array
    {
        /** @var MatchModelTrait $match */
        if (!$match || !$match->isPlayerOfMatch($user->id) || $match->haveStartTime() || $match->isEnd()) {
            return null;
        }
        $competition = $match->competition()->first();
        if (!$competition || !$competition->is_online) {
            return null;
        }

        $rows   = $match->getMatchTimeConversation()->whereNotNull('start_at')->get();
        $latest = $rows->first();
        // a third row means the organizer was asked to decide
        if (!$latest || $rows->count() > 2 || (int) $latest->user_id === (int) $user->id || (int) $latest->status !== 0) {
            return null;
        }

        return [
            'kind'        => 'time',
            'matchId'     => (string) $match->id,
            'type'        => (int) $match->getMatchTypeID(),
            'competition' => ['title' => $competition->title . ' ' . $match->getNameOfStep(), 'url' => $competition->url()],
            'opponent'    => $this->opponent($match, $user),
            'proposal'    => $this->dateParts($latest->start_at),
            // each player proposes once; after that only the organizer can decide
            'canPropose'  => !$rows->contains('user_id', $user->id),
            'matchesUrl'  => route('dashboard.matches', ['matchId' => $match->id, 'type' => $match->getMatchTypeID(), 'open' => 'time']),
        ];
    }

    // The first time offer waiting for $user in any of their matches (site-wide popup)
    public function firstPendingTimeOffer(User $user): ?array
    {
        $participantIds = $user->participations()->pluck('id');
        if ($participantIds->isEmpty()) {
            return null;
        }

        foreach (array_column(config('app.competitionTypesSlug'), 'type_id') as $type) {
            $matches = $this->ListOfMatchesWithParticipationIds($type, $participantIds)
                ->whereNull('start_at')
                ->whereHas('matchTimeConversations', function ($query) use ($user) {
                    $query->where('status', 0)->where('user_id', '!=', $user->id)->where('start_at', '>', Carbon::now());
                })
                ->reorder('created_at')
                ->take(50)
                ->get();

            foreach ($matches as $match) {
                if (!$this->isTooEarlyToSchedule($match, $participantIds) && ($offer = $this->timeOffer($user, $match))) {
                    return $offer;
                }
            }
        }

        return null;
    }

    // Every site-wide popup the user owes an answer to; the popup script shows one, by its own priority
    public function pendingActions(User $user): array
    {
        $participantIds = $user->participations()->pluck('id');
        $actions        = [
            'offer'               => null,
            'resultOffer'         => null,
            'organizerTask'       => $this->pendingOrganizerTimeTasks($user),
            'organizerResultTask' => $this->pendingOrganizerResultTasks($user),
            'timeTask'            => null,
            'resultTask'          => null,
        ];
        if ($participantIds->isEmpty()) {
            return $actions;
        }

        return array_merge($actions, [
            'offer'       => $this->firstPendingTimeOffer($user),
            'resultOffer' => $this->firstPendingResultOffer($user, $participantIds),
            'timeTask'    => $this->pendingTimeTasks($user, $participantIds),
            'resultTask'  => $this->pendingResultTasks($user, $participantIds),
        ]);
    }

    // Matches of the organizer's competitions that only the organizer can schedule now: the players asked
    // for it (a third time conversation row), or the stage ends soon and nothing can be confirmed automatically
    public function pendingOrganizerTimeTasks(User $user): ?array
    {
        $competitionIds = $this->managedCompetitionIds($user, CompetitionAdminPermission::SET_TIME->value);
        if ($competitionIds->isEmpty()) {
            return null;
        }

        $tasks = [];
        foreach ($this->competitionTypeIds() as $type) {
            $matches = $this->openMatches($type)
                ->whereIn('competition_id', $competitionIds)
                ->whereNull('start_at')
                ->get();

            foreach ($matches as $match) {
                /** @var MatchModelTrait $match */
                $competition = $match->competition;
                if (!$competition || !$match->has_host() || !$match->has_guest()) {
                    continue;
                }

                $reason = $this->organizerTimeReason($competition, $match);
                if (!$reason) {
                    continue;
                }
                $tasks[] = $this->organizerTask('organizer-time-task', 'time', $match) + ['reason' => $reason];
            }
        }

        return $tasks ? $tasks[0] + ['count' => count($tasks)] : null;
    }

    // Matches whose stage is over and where neither player submitted a result (a rejected one is left to the complaint)
    public function pendingOrganizerResultTasks(User $user): ?array
    {
        $competitionIds = $this->managedCompetitionIds($user, CompetitionAdminPermission::SET_RESULT->value);
        if ($competitionIds->isEmpty()) {
            return null;
        }

        $overdue = [];
        foreach ($this->competitionTypeIds() as $type) {
            $matches = $this->openMatches($type)
                ->whereIn('competition_id', $competitionIds)
                ->whereDoesntHave('resultProposals', function ($query) {
                    $query->whereIn('status', [MatchResultProposal::PENDING, MatchResultProposal::REJECTED]);
                })
                ->get();

            foreach ($matches as $match) {
                /** @var MatchModelTrait $match */
                $competition = $match->competition;
                if (!$competition || !$this->followsDeadlines($competition) || !$match->isPastDeadline()
                    || !$match->has_host() || !$match->has_guest()) {
                    continue;
                }
                $overdue[] = ['deadline' => Carbon::parse($match->getEndTime())->timestamp, 'match' => $match];
            }
        }
        if (!$overdue) {
            return null;
        }
        // oldest stage first: league results have to be entered week by week
        usort($overdue, fn ($a, $b) => $a['deadline'] <=> $b['deadline']);

        return $this->organizerTask('organizer-result-task', 'result', $overdue[0]['match']) + ['count' => count($overdue)];
    }

    // Official online competitions that are still running are the ones stage deadlines are enforced on
    public function followsDeadlines(Competition $competition): bool
    {
        return $competition->is_online && !$competition->is_fake && !$competition->isEnd();
    }

    // The time proposal to confirm on its own: only one player proposed (in time), the other never answered,
    // and less than an hour is left of the stage
    public function autoConfirmableTimeProposal($match): ?MatchTimeConversation
    {
        /** @var MatchModelTrait $match */
        $deadline = $match->getEndTime();
        if (is_null($deadline) || $match->haveStartTime() || $match->isEnd() || !$match->has_host() || !$match->has_guest()) {
            return null;
        }
        $deadline = Carbon::parse($deadline);
        $cutoff   = $deadline->copy()->subMinutes(static::timeConfirmMinutes());
        if (Carbon::now()->lessThan($cutoff)) {
            return null;
        }

        $rows = $match->getMatchTimeConversation()->whereNotNull('start_at')->get();
        if ($rows->pluck('user_id')->unique()->count() !== 1) {
            return null;
        }
        $proposal = $rows->first();
        if ((int) $proposal->status !== 0 || $proposal->created_at->greaterThan($cutoff)
            || Carbon::parse($proposal->start_at)->greaterThan($deadline)) {
            return null;
        }

        return $proposal;
    }

    // A one-sided time proposal is confirmed this many minutes before the stage ends
    public static function timeConfirmMinutes(): int
    {
        return 60;
    }

    // The result to confirm on its own: submitted before the stage ended and never answered
    public function autoConfirmableResultProposal($match): ?MatchResultProposal
    {
        /** @var MatchModelTrait $match */
        if ($match->isEnd() || !$match->isPastDeadline() || $match->disputedResultProposal()) {
            return null;
        }
        $proposal = $match->pendingResultProposal();
        // one sent (or edited) after the deadline still waits for the opponent
        if (!$proposal || $proposal->updated_at->greaterThan(Carbon::parse($match->getEndTime()))) {
            return null;
        }

        return $proposal;
    }

    // Why the organizer has to set the time of this match, or null when it is not their turn
    private function organizerTimeReason(Competition $competition, $match): ?string
    {
        /** @var MatchModelTrait $match */
        if ($competition->isEnd()) {
            return null;
        }
        if ($match->matchTimeConversations()->count() >= 3) {
            return 'referred';
        }

        $deadline = $match->getEndTime();
        if (!$this->followsDeadlines($competition) || is_null($deadline)
            || Carbon::now()->lessThan(Carbon::parse($deadline)->subMinutes(static::timeConfirmMinutes()))
            || $this->autoConfirmableTimeProposal($match)) {
            return null;
        }

        $proposers = $match->getMatchTimeConversation()->whereNotNull('start_at')->get()->pluck('user_id')->unique()->count();

        return match (true) {
            $proposers === 0 => 'none',
            $proposers === 1 => 'unconfirmed',
            default          => 'disagreed',
        };
    }

    // Running competitions the user organizes, or administers with $permission
    private function managedCompetitionIds(User $user, string $permission)
    {
        return Competition::whereNotIn('status', [CompetitionStatus::FINISHED, CompetitionStatus::CANCELED])
            ->where(function ($query) use ($user, $permission) {
                $query->where('user_id', $user->id)
                    ->orWhereHas('competitionAdmins', function ($query) use ($user, $permission) {
                        $query->active()
                            ->where('user_id', $user->id)
                            ->where(function ($query) use ($permission) {
                                $query->whereJsonContains('permissions', $permission)
                                    ->orWhereJsonContains('permissions', CompetitionAdminPermission::FULL->value);
                            });
                    });
            })
            ->pluck('id');
    }

    // Unfinished matches with both sides known
    private function openMatches(int $type)
    {
        return $this->ListOfAllMatches($type)
            ->with('competition')
            ->whereNull('end_at')
            ->whereNotNull('host_id')
            ->whereNotNull('guest_id');
    }

    private function organizerTask(string $kind, string $open, $match): array
    {
        /** @var MatchModelTrait $match */
        return [
            'kind'        => $kind,
            'matchId'     => (string) $match->id,
            'type'        => (int) $match->getMatchTypeID(),
            'competition' => $this->competitionLink($match),
            'host'        => $match->host->displayName(false),
            'guest'       => $match->guest->displayName(false),
            'players'     => [$this->playerCard($match->host), $this->playerCard($match->guest)],
            'matchesUrl'  => route('dashboard.competitions.edit', ['id' => $match->competition_id, 'open' => $open, 'matchId' => $match->id]),
        ];
    }

    // The first result the opponent submitted that $user has not answered yet
    public function firstPendingResultOffer(User $user, $participantIds): ?array
    {
        foreach ($this->competitionTypeIds() as $type) {
            $matches = $this->ListOfMatchesWithParticipationIds($type, $participantIds)
                ->whereHas('resultProposals', function ($query) use ($user) {
                    $query->where('status', MatchResultProposal::PENDING)->where('user_id', '!=', $user->id);
                })
                ->take(10)
                ->get();

            foreach ($matches as $match) {
                if ($offer = $this->resultOffer($user, $match)) {
                    return $offer + ['competition' => $this->competitionLink($match), 'matchesUrl' => $this->matchesUrl($match)];
                }
            }
        }

        return null;
    }

    // Matches of $user that have no start time yet and where $user has not proposed one
    // (they are asked one after another, so only the first is returned together with the count)
    public function pendingTimeTasks(User $user, $participantIds): ?array
    {
        $tasks = [];
        foreach ($this->competitionTypeIds() as $type) {
            $matches = $this->ListOfMatchesWithParticipationIds($type, $participantIds)
                ->whereNull('start_at')
                ->whereNull('end_at')
                ->whereNotNull('host_id')
                ->whereNotNull('guest_id')
                ->reorder('created_at')
                ->take(50)
                ->get();

            foreach ($matches as $match) {
                if (!$this->isTooEarlyToSchedule($match, $participantIds) && ($task = $this->timeTask($user, $match))) {
                    $tasks[] = ['order' => $this->stageOrder($match), 'task' => $task];
                }
            }
        }

        return $this->earliestTask($tasks);
    }

    // $user still has to propose a start time for $match
    public function timeTask(User $user, $match): ?array
    {
        /** @var MatchModelTrait $match */
        if (!$match->isPlayerOfMatch($user->id) || $match->haveStartTime() || $match->isEnd()
            || !$match->has_host() || !$match->has_guest()) {
            return null;
        }
        $competition = $match->competition()->first();
        if (!$competition || !$competition->is_online || $competition->isEnd()) {
            return null;
        }

        $rows = $match->getMatchTimeConversation()->whereNotNull('start_at')->get();
        // the organizer decides after both players proposed; an opponent's offer has its own popup
        if ($rows->contains('user_id', $user->id) || $rows->count() > 1) {
            return null;
        }
        if ($rows->isNotEmpty() && (int) $rows->first()->status === 0 && $rows->first()->start_at > Carbon::now()) {
            return null;
        }

        return [
            'kind'        => 'time-task',
            'matchId'     => (string) $match->id,
            'type'        => (int) $match->getMatchTypeID(),
            'competition' => $this->competitionLink($match),
            'opponent'    => $this->opponent($match, $user),
            'matchesUrl'  => $this->matchesUrl($match, 'time'),
        ];
    }

    // Matches whose start time has passed and where no result is in yet
    public function pendingResultTasks(User $user, $participantIds): ?array
    {
        $tasks = [];
        foreach ($this->competitionTypeIds() as $type) {
            $matches = $this->ListOfMatchesWithParticipationIds($type, $participantIds)
                ->whereNotNull('start_at')
                ->where('start_at', '<=', Carbon::now())
                ->whereNull('end_at')
                ->reorder('created_at')
                ->take(50)
                ->get();

            foreach ($matches as $match) {
                /** @var MatchModelTrait $match */
                $competition = $match->competition()->first();
                if (!$competition || !$competition->is_online || $competition->isEnd()
                    || !$match->isPlayerOfMatch($user->id) || $match->pendingResultProposal() || $match->disputedResultProposal() || !$match->canSetResult()
                    // league results are entered week by week, so a later week would only be refused
                    || $this->hasEarlierUnfinishedWeek($match)) {
                    continue;
                }
                $tasks[] = ['order' => $this->stageOrder($match), 'task' => [
                    'kind'        => 'result-task',
                    'matchId'     => (string) $match->id,
                    'type'        => (int) $match->getMatchTypeID(),
                    'competition' => $this->competitionLink($match),
                    'opponent'    => $this->opponent($match, $user),
                    'matchesUrl'  => $this->matchesUrl($match),
                ]];
            }
        }

        return $this->earliestTask($tasks);
    }

    // The next stage is not asked about while the current one is still being played: an earlier league week
    // that is not over, or (a group has no weeks) another scheduled match of the player still waiting for its result
    private function isTooEarlyToSchedule($match, $participantIds): bool
    {
        if ($match instanceof LeagueMatch) {
            return $this->hasEarlierUnfinishedWeek($match, true);
        }
        if (!($match instanceof GroupMatch)) {
            return false;
        }

        return GroupMatch::where('group_competition_id', $match->group_competition_id)
            ->whereKeyNot($match->getKey())
            ->where(function ($query) use ($participantIds) {
                $query->whereIn('host_id', $participantIds)->orWhereIn('guest_id', $participantIds);
            })
            ->whereNotNull('start_at')
            ->whereNull('end_at')
            ->whereDoesntHave('resultProposals', function ($query) {
                $query->whereIn('status', [MatchResultProposal::PENDING, MatchResultProposal::REJECTED]);
            })
            ->exists();
    }

    // With $skipExpired a week whose deadline has passed counts as over even if some results are missing
    private function hasEarlierUnfinishedWeek($match, bool $skipExpired = false): bool
    {
        if (!($match instanceof LeagueMatch) || !$match->leagueWeeks) {
            return false;
        }

        return LeagueWeek::where('competition_id', $match->competition_id)
            ->where('week', '<', $match->leagueWeeks->week)
            ->when($skipExpired, fn ($query) => $query->where(function ($query) {
                $query->whereNull('end_at')->orWhere('end_at', '>', Carbon::now());
            }))
            ->whereHas('league_matches', fn ($query) => $query->whereNull('end_at'))
            ->exists();
    }

    // Sort key: the stage that ends first, then the earlier league week
    private function stageOrder($match): array
    {
        /** @var MatchModelTrait $match */
        $deadline = $match->getEndTime();

        return [
            $deadline ? Carbon::parse($deadline)->timestamp : PHP_INT_MAX,
            $match instanceof LeagueMatch ? (int) optional($match->leagueWeeks)->week : 0,
        ];
    }

    // The most urgent task, together with how many there are
    private function earliestTask(array $tasks): ?array
    {
        if (!$tasks) {
            return null;
        }
        usort($tasks, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $tasks[0]['task'] + ['count' => count($tasks)];
    }

    private function competitionTypeIds(): array
    {
        return array_column(config('app.competitionTypesSlug'), 'type_id');
    }

    private function competitionLink($match): array
    {
        $competition = $match->competition()->first();

        return ['title' => $competition->title . ' ' . $match->getNameOfStep(), 'url' => $competition->url()];
    }

    private function matchesUrl($match, ?string $open = null): string
    {
        return route('dashboard.matches', array_filter(['matchId' => $match->id, 'type' => $match->getMatchTypeID(), 'open' => $open]));
    }

    public function acceptTime(User $user, $match): string
    {
        /** @var MatchModelTrait $match */
        if (!$this->timeOffer($user, $match)) {
            throw new Exception('این پیشنهاد زمان دیگر در انتظار پاسخ شما نیست');
        }
        $offer       = $match->getMatchTimeConversation()->whereNotNull('start_at')->first();
        $competition = $match->competition()->first();

        if (!$this->confirmTime($match, $offer)) {
            throw new Exception('این پیشنهاد زمان دیگر در انتظار پاسخ شما نیست');
        }

        optional($offer->user)->notify(new MatchTimeSet($competition, $offer->start_at, $match));

        return 'زمان بازی تایید و ثبت شد';
    }

    // Makes a pending time proposal final; false when the match got a time or a result in the meantime
    public function confirmTime($match, MatchTimeConversation $offer): bool
    {
        return DB::transaction(function () use ($match, $offer) {
            $locked = $match->newQuery()->lockForUpdate()->find($match->getKey());
            $fresh  = MatchTimeConversation::query()->lockForUpdate()->find($offer->id);
            if (!$locked || $locked->haveStartTime() || $locked->isEnd() || !$fresh || (int) $fresh->status !== 0) {
                return false;
            }

            $locked->start_at = $fresh->start_at;
            $locked->save();

            $fresh->status = 1;
            $fresh->save();

            return true;
        });
    }

    // The result the opponent submitted that $user still has to accept or reject, or null
    public function resultOffer(User $user, $match, bool $includeRejected = false): ?array
    {
        /** @var MatchModelTrait $match */
        if (!$match || !$match->isPlayerOfMatch($user->id)) {
            return null;
        }
        $proposal = $match->pendingResultProposal();
        // a result $user rejected can still be accepted until the complaint is filed
        if (!$proposal && $includeRejected) {
            $proposal = $match->disputedResultProposal();
            if ($proposal && (int) $proposal->responder_id !== (int) $user->id) {
                $proposal = null;
            }
        }
        if (!$proposal || (int) $proposal->user_id === (int) $user->id) {
            return null;
        }

        return [
            'kind'       => 'result',
            'matchId'    => (string) $match->id,
            'type'       => (int) $match->getMatchTypeID(),
            'proposalId' => $proposal->id,
            'hostScore'  => (int) $proposal->host_score,
            'guestScore' => (int) $proposal->guest_score,
            'winner'     => $proposal->winner,
            'opponent'   => $this->opponent($match, $user),
        ];
    }

    public function acceptResult(User $user, $match): string
    {
        /** @var MatchModelTrait $match */
        if (!$this->resultOffer($user, $match, true)) {
            throw new Exception('این نتیجه دیگر در انتظار پاسخ شما نیست');
        }
        $proposal    = $match->pendingResultProposal() ?? $match->disputedResultProposal();
        $competition = $match->competition()->first();

        if (!$this->confirmResult($match, $proposal, $user)) {
            throw new Exception('این نتیجه دیگر در انتظار پاسخ شما نیست');
        }

        optional($proposal->user)->notify(new MatchResultAnswered($competition, $match, true, $user->displayName()));

        return 'نتیجه بازی تایید و ثبت شد';
    }

    // Makes a submitted result final ($responder is null when the deadline confirms it);
    // false when the match ended or the proposal changed in the meantime, so ranks are applied only once
    public function confirmResult($match, MatchResultProposal $proposal, ?User $responder = null): bool
    {
        $competition = $match->competition()->first();

        return DB::transaction(function () use ($competition, $match, $proposal, $responder) {
            $locked = $match->newQuery()->lockForUpdate()->find($match->getKey());
            $fresh  = MatchResultProposal::query()->lockForUpdate()->find($proposal->id);
            if (!$locked || $locked->isEnd() || !$fresh || (int) $fresh->status !== (int) $proposal->status) {
                return false;
            }

            // invokeSetResult reads the scores from the request for its tie check
            request()->merge(['host_score' => $fresh->host_score, 'guest_score' => $fresh->guest_score]);
            app(SetResultCompetitionCommand::class)->invokeSetResult(
                $competition, $locked, true, $fresh->winner, $fresh->host_score, $fresh->guest_score
            );
            $fresh->update(['status' => MatchResultProposal::ACCEPTED, 'responder_id' => $responder?->id]);

            return true;
        });
    }

    // Returns the complaint form address for this match
    public function rejectResult(User $user, $match): string
    {
        /** @var MatchModelTrait $match */
        if (!$this->resultOffer($user, $match)) {
            throw new Exception('این نتیجه دیگر در انتظار پاسخ شما نیست');
        }
        $proposal    = $match->pendingResultProposal();
        $competition = $match->competition()->first();

        $proposal->update(['status' => MatchResultProposal::REJECTED, 'responder_id' => $user->id]);
        optional($proposal->user)->notify(new MatchResultAnswered($competition, $match, false, $user->displayName()));

        return route('dashboard.tickets.create', ['mid' => $match->id, 'mty' => $match->getMatchTypeID(), 'cid' => $competition->id]);
    }

    private function playerCard($participant): array
    {
        $player = $participant->participant;

        return [
            'name'   => $participant->displayName(false),
            'avatar' => $player && method_exists($player, 'avatar') ? $player->avatar() : asset('assets/img/default.jpg'),
            'url'    => $participant->getPlayerProfileLink(),
        ];
    }

    private function opponent($match, User $user): ?array
    {
        /** @var MatchModelTrait $match */
        $participant = $match->getCompetitorInMatch($user->id);
        if (!$participant) {
            return null;
        }
        $player = $participant->participant;

        return [
            'name'   => $participant->displayName(false),
            'avatar' => $player && method_exists($player, 'avatar') ? $player->avatar() : asset('assets/img/default.jpg'),
            'url'    => $participant->getPlayerProfileLink(),
            'role'   => (string) $participant->id === (string) $match->host_id ? 'میزبان' : 'میهمان',
        ];
    }

    private function dateParts($date): array
    {
        $verta = verta($date);

        return [
            'date' => $verta->format('Y/n/j'),
            'time' => $verta->format('H:i'),
            'long' => $verta->format('l j F Y'),
            'ts'   => Carbon::parse($date)->timestamp,
        ];
    }
}
