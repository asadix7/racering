<?php

namespace App\Services\Match;

use App\Competition\CompetitionStrategyFactory;
use App\Competition\Commands\SetResultCompetitionCommand;
use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\MatchResultProposal;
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
                ->take(10)
                ->get();

            foreach ($matches as $match) {
                if ($offer = $this->timeOffer($user, $match)) {
                    return $offer;
                }
            }
        }

        return null;
    }

    // Every site-wide popup the user owes an answer to, most urgent first:
    // answer a time offer, confirm a result, set a time, submit a result
    public function pendingActions(User $user): array
    {
        $participantIds = $user->participations()->pluck('id');
        $actions        = ['offer' => null, 'resultOffer' => null, 'organizerTask' => $this->pendingOrganizerTimeTasks($user),
                           'timeTask' => null, 'resultTask' => null];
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

    // Matches of the organizer's competitions where the players could not agree on a time
    // and asked the organizer to set it (a third time conversation row)
    public function pendingOrganizerTimeTasks(User $user): ?array
    {
        $competitionIds = Competition::where('user_id', $user->id)
            ->orWhereHas('competitionAdmins', function ($query) use ($user) {
                $query->active()
                    ->where('user_id', $user->id)
                    ->where(function ($query) {
                        $query->whereJsonContains('permissions', \App\Enums\CompetitionAdminPermission::SET_TIME->value)
                            ->orWhereJsonContains('permissions', \App\Enums\CompetitionAdminPermission::FULL->value);
                    });
            })
            ->pluck('id');
        if ($competitionIds->isEmpty()) {
            return null;
        }

        $tasks = [];
        foreach ($this->competitionTypeIds() as $type) {
            $matches = $this->ListOfAllMatches($type)
                ->whereIn('competition_id', $competitionIds)
                ->whereNull('start_at')
                ->whereNull('end_at')
                ->has('matchTimeConversations', '>=', 3)
                ->take(50)
                ->get();

            foreach ($matches as $match) {
                /** @var MatchModelTrait $match */
                $competition = $match->competition()->first();
                if (!$competition || $competition->isEnd() || !$match->has_host() || !$match->has_guest()) {
                    continue;
                }
                $tasks[] = [
                    'kind'        => 'organizer-time-task',
                    'matchId'     => (string) $match->id,
                    'type'        => (int) $match->getMatchTypeID(),
                    'competition' => $this->competitionLink($match),
                    'host'        => $match->host->displayName(false),
                    'guest'       => $match->guest->displayName(false),
                    'players'     => [$this->playerCard($match->host), $this->playerCard($match->guest)],
                    'matchesUrl'  => route('dashboard.competitions.edit', ['id' => $competition->id, 'open' => 'time', 'matchId' => $match->id]),
                ];
            }
        }

        return $tasks ? $tasks[0] + ['count' => count($tasks)] : null;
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
                ->take(50)
                ->get();

            foreach ($matches as $match) {
                if ($task = $this->timeTask($user, $match)) {
                    $tasks[] = $task;
                }
            }
        }

        return $tasks ? $tasks[0] + ['count' => count($tasks)] : null;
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
                ->take(50)
                ->get();

            foreach ($matches as $match) {
                /** @var MatchModelTrait $match */
                $competition = $match->competition()->first();
                if (!$competition || !$competition->is_online || $competition->isEnd()
                    || !$match->isPlayerOfMatch($user->id) || $match->pendingResultProposal() || $match->disputedResultProposal() || !$match->canSetResult()) {
                    continue;
                }
                $tasks[] = [
                    'kind'        => 'result-task',
                    'matchId'     => (string) $match->id,
                    'type'        => (int) $match->getMatchTypeID(),
                    'competition' => $this->competitionLink($match),
                    'opponent'    => $this->opponent($match, $user),
                    'matchesUrl'  => $this->matchesUrl($match),
                ];
            }
        }

        return $tasks ? $tasks[0] + ['count' => count($tasks)] : null;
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

        DB::transaction(function () use ($match, $offer) {
            $match->start_at = $offer->start_at;
            $match->save();

            $offer->status = 1;
            $offer->save();
        });

        optional($offer->user)->notify(new MatchTimeSet($competition, $offer->start_at, $match));

        return 'زمان بازی تایید و ثبت شد';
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

        DB::transaction(function () use ($competition, $match, $proposal, $user) {
            // invokeSetResult reads the scores from the request for its tie check
            request()->merge(['host_score' => $proposal->host_score, 'guest_score' => $proposal->guest_score]);
            app(SetResultCompetitionCommand::class)->invokeSetResult(
                $competition, $match, true, $proposal->winner, $proposal->host_score, $proposal->guest_score
            );
            $proposal->update(['status' => MatchResultProposal::ACCEPTED, 'responder_id' => $user->id]);
        });

        optional($proposal->user)->notify(new MatchResultAnswered($competition, $match, true, $user->displayName()));

        return 'نتیجه بازی تایید و ثبت شد';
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
