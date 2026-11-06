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
    public function resultOffer(User $user, $match): ?array
    {
        /** @var MatchModelTrait $match */
        if (!$match || !$match->isPlayerOfMatch($user->id)) {
            return null;
        }
        $proposal = $match->pendingResultProposal();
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
        if (!$this->resultOffer($user, $match)) {
            throw new Exception('این نتیجه دیگر در انتظار پاسخ شما نیست');
        }
        $proposal    = $match->pendingResultProposal();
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
