<?php

namespace App\Competition\Commands;

use App\Competition\Commands\Traits\CompetitionMatchesTrait;
use App\Competition\CompetitionStrategyFactory;
use App\Competition\Interfaces\Command;
use App\Events\Match\SetMatchResult;
use App\Models\Competition\Competition;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Competition\Leauge\LeagueWeek;
use App\Exceptions\MatchOrderException;
use App\Models\MatchResultProposal;
use App\Models\Participant;
use App\Models\Traits\MatchModelTrait;
use App\Models\User;
use App\Notifications\Match\MatchResultProposed;
use App\Rules\Winner;
use App\Services\RankingService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\UniversalRanking\GameConfig;

class SetResultCompetitionCommand implements Command
{
    use CompetitionMatchesTrait;
    public const TIE = 'tie';
    /**
     * @var mixed
     */

    protected $user;
    protected $request;
    private Competition $competition;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }
    /**
     * @param  Competition $competition
     * @return array
     */
    public function execute($competition)
    {
        $this->user        = Auth()->user();
        $this->competition = $competition;
        if ($competition->is_team) {
            throw new Exception('ثبت نتیجه تیمی از مسیر اختصاصی انجام می‌شود.');
        }


        /** @var MatchModelTrait $match */
        $match = $this->getMatch($competition, $this->request->get('match_id'));

        if (!$match->canSetResult()) {
            throw new Exception('در حال حاضر این امکان وجود ندارد');
        }


        $this->ensurePreviousWeeksFinished($competition, $match);

        if ($match->isEnd() && !($competition->canSetMatchesResult())) {
            throw new Exception('نتیجه قبلا ثبت شده است ');
        }

        $isManager = $competition->canManage(\App\Enums\CompetitionAdminPermission::SET_RESULT->value);
        if (!$match->hasUserParticipation($this->user->id)
            || (!$isManager && !in_array($this->user->id, $match->getPlayerUserIDs()))) {
            throw new Exception('شما مجوز این کار را ندارید ');
        }


        // Scores are optional: an empty field means "not entered" and the chosen winner decides the result
        $host_score  = $this->normalizeScore($this->request->get('host_score'));
        $guest_score = $this->normalizeScore($this->request->get('guest_score'));

        $winner = $this->request->get('winner');


        $isEnd = (bool)$this->request->get('is_end');

        // A player's result only becomes final once the opponent accepts it
        $competitor = $match->getCompetitorInMatch($this->user->id);
        if (!$isManager && $competitor && $competitor->user) {
            return $this->proposeResult($competition, $match, $competitor, $winner, $host_score, $guest_score);
        }

        $this->invokeSetResult($competition, $match, $isEnd, $winner, $host_score, $guest_score);
        return [
            'ok'     => true,
            'msg'    => 'نتیجه با موفقیت ثبت شد',
            'data'   => [
                'match_id'   => $match->id,
                'statusText' => $match->status,
                            'result' => $match->result(),
                'winner' => ($match->winner() === 'tie') ? 'مساوی' : $match->winner()->displayName(),

                'is_end'     => $isEnd,
                // اگر دکمه‌ها تغییر میکنند، HTML جدید دکمه را هم بفرستید
                // 'newResultBtn' => view('components.match-btn', ['match' => $match])->render()
            ]
        ];
//        $results = [
//            'ok'     => true,
//            'msg'    => 'نتیجه با موفقیت ثبت شد',
//            'result' => $match->result(),
//        ];
//        return $results;
    }



    /**
     * League weeks are played in order: a week's results can't be entered while an earlier week still has unfinished matches.
     */
    private function ensurePreviousWeeksFinished(Competition $competition, $match): void
    {
        if (!($match instanceof LeagueMatch) || !$match->leagueWeeks) {
            return;
        }

        $current = $match->leagueWeeks;
        $blocking = LeagueWeek::where('competition_id', $competition->id)
            ->where('week', '<', $current->week)
            ->whereHas('league_matches', fn ($q) => $q->whereNull('end_at'))
            ->orderBy('week')
            ->first();

        if ($blocking) {
            throw new MatchOrderException(
                'تا زمانی که مسابقات هفته ' . $blocking->week . ' به پایان نرسیده، امکان ثبت نتیجه هفته ' . $current->week . ' وجود ندارد. با تایید به هفته ' . $blocking->week . ' منتقل می‌شوید.',
                ['tab' => 'matches', 'week_id' => $blocking->id]
            );
        }
    }

    private function proposeResult(Competition $competition, $match, Participant $competitor, $winner, $host_score, $guest_score): array
    {
        /** @var MatchModelTrait $match */
        $pending = $match->pendingResultProposal();
        if ($pending && (int) $pending->user_id !== (int) $this->user->id) {
            throw new Exception('حریف شما نتیجه این بازی را ثبت کرده است؛ ابتدا آن را تایید یا رد کنید');
        }
        if ($match->disputedResultProposal()) {
            throw new Exception('نتیجه قبلی این بازی رد شده و در حال بررسی است؛ ثبت نتیجه جدید امکان‌پذیر نیست');
        }
        $this->canHaveTieResult($competition, $winner);

        $proposal = $pending ?: new MatchResultProposal([
            'competition_id' => $competition->id,
            'user_id'        => $this->user->id,
        ]);
        $proposal->fill([
            'host_score'  => $match->has_host() ? $host_score : null,
            'guest_score' => $match->has_guest() ? $guest_score : null,
            'winner'      => $this->isTieResult($host_score, $guest_score, $winner) ? self::TIE : (string) $winner,
            'status'      => MatchResultProposal::PENDING,
        ]);
        $match->resultProposals()->save($proposal);

        $sender = $match->getCompetitorInMatch($competitor->participant_id);
        $competitor->user->notify(new MatchResultProposed(
            $competition, $match, $proposal, $sender ? $sender->displayName(false) : $this->user->displayName()
        ));

        return [
            'ok'      => true,
            'pending' => true,
            'msg'     => 'نتیجه ثبت شد و پس از تایید حریف نهایی می‌شود',
        ];
    }

    private function validator(Competition $competition)
    {
        $validator = Validator::make($this->request->all(), [
            'match_id'    => ['required', 'string'],
            'host_score'  => ['nullable', 'integer', 'max:255'],
            'guest_score' => ['nullable', 'integer', 'max:255'],
            'winner'      => ['required', 'string', new Winner($competition)],
        ]);
        $validator->setAttributeNames([
            'match_id' => 'شناسه مسابقه',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        if (
            !($competition->is_online)
            && $competition->canSetMatchesResult()) {
            throw new Exception("شما مجاز به ثبت نتیجه نیسستید ");
        }
    }



    public function invokeSetResult($competition, $match, $isEnd, $winner, $host_score, $guest_score)
    {
        if ($competition->is_team || $match->competition()->where('is_team', 1)->exists()) {
            throw new Exception('ثبت نتیجه تیمی از مسیر اختصاصی انجام می‌شود.');
        }
        $this->canHaveTieResult($competition, $winner, $host_score, $guest_score);

        /** @var MatchModelTrait $match */

        if ($host_score !== null && $guest_score !== null && $host_score !== $guest_score) {
            // Both scores entered and different: the higher score wins
            if ($host_score > $guest_score && $match->has_host()) {
                $match->winner = $match->host_id;
            } elseif ($guest_score > $host_score && $match->has_guest()) {
                $match->winner = $match->guest_id;
            } else {
                $match->winner = self::TIE;
            }
        } elseif ($host_score !== null && $host_score === $guest_score) {
            $match->winner = $winner ?: self::TIE; // اگر winner در request نباشد، مساوی (TIE) تنظیم می‌شود.
        } elseif ($winner === 'host' && $match->has_host()) {
            // Scores not entered: use the selected winner
            $match->winner = $match->host_id;
        } elseif ($winner === 'guest' && $match->has_guest()) {
            $match->winner = $match->guest_id;
        } else {
            $match->winner = self::TIE;
        }

    /*
        if ($winner == 'host' && $match->has_host()) {
            $match->winner = $match->host_id;
        } elseif ($winner == 'guest' && $match->has_guest()) {
            $match->winner = $match->guest_id;
        } else {
            $match->winner = self::TIE;
        }*/

        $match->status = 3;

        if ($match->has_host()) {
            $match->host_score = $host_score;
        }
        if ($match->has_guest()) {
            $match->guest_score = $guest_score;
        }

        $match->end_at = null;

        if ($isEnd) {
            $match->status = 5;
            $match->end_at = Carbon::now();
        }

        if (is_null($match->start_at)) {
            $match->start_at = Carbon::now();
        }


        if ($match->has_host() and $match->has_guest() and $isEnd)
        {
            // Compute 3/1/0 points based on the final score
            if ($match->winner == $match->host_id)
            {
                $pointsHost = 3;
                $pointsGuest = 0;
            } elseif ($match->winner == $match->guest_id)
            {
                $pointsHost = 0;
                $pointsGuest = 3;
            } else
            {
                $pointsHost = 1;
                $pointsGuest = 1;
            }

            if ($match->host->user== $match->guest->user){
                $user = $match->host->user;
                $user->update(['rank' => $user->rank+2]);
                $meta = $user->meta()->firstOrNew(['key' => "Game_Rank_{$competition->game_id}"]);
                $meta->value = round($user->rank+2);
                $meta->save();
            }
            else if ($match->third){
                // change placement
            }
            else
            {
                // Build Universal Ranking match and state from current system models
                $urMatch = $this->buildUniversalMatchFromSystem($competition, $match, $pointsHost, $pointsGuest, (int)$host_score, (int)$guest_score);
                [$ratings, $games, $gains, $levels, $histories] = $this->buildUniversalStateFromSystem($competition, $match);
                // Process Universal Ranking and persist per-user state
                $out = \App\UniversalRanking\Facades\UniversalRanking::processMatch($urMatch, $ratings, $games, $gains, $levels, $histories);
                foreach ([$match->host->user, $match->guest->user] as $u)
                {
                    $pid = (string)$u->id;
                    $u->update(['rank' => $out['ratings'][$pid]]);
                    $meta = $u->meta()->firstOrNew(['key' => "Game_Rank_{$competition->game_id}"]);
                    $meta->value = round($out['ratings'][$pid]);
                    $meta->save();
                }
            }
        }
        $match->save();
        $this->invokeEvent($match);
    }


    private function normalizeScore($score): ?int
    {
        return ($score === null || trim((string) $score) === '') ? null : (int) $score;
    }

    private function canHaveTieResult(Competition $competition, $winner, $host_score = null, $guest_score = null)
    {
        if (
            $competition->WhatTypeOfMatchingIs() == CompetitionStrategyFactory::EliminationMatches
            &&
            $this->isTieResult($host_score, $guest_score, $winner)
        ) {
            throw new Exception("شما در این مرحله مجاز به ثبت نتیجه  مساوی نیستید ");
        }
    }

    private function invokeEvent($match)
    {
        SetMatchResult::dispatch($match->competition()->first(), $match);
    }

    private function isTieResult($host_score, $guest_score, $winner): bool
    {
        if ($host_score !== null && $guest_score !== null) {
            return $host_score === $guest_score;
        }
        return $winner === self::TIE;
    }

    // ===== Universal Ranking adapters =====
    private function buildUniversalMatchFromSystem(Competition $competition, $match, int $pointsHost, int $pointsGuest, int $hostScore, int $guestScore): \App\UniversalRanking\GameMatch
    {
        $hostUser = $match->host->user;
        $guestUser = $match->guest->user;

        $repeats = $this->countPairRepeatsToday($match);
        $rep = max(0, $repeats - 1);

        $cfg = GameConfig::fromArray([]);

        switch($competition->type) {
            case 1:
                $type =  'h2h';
                break;
            case 2: // league — each match is 1v1, treat as h2h
                $type =  'h2h';
                break;
            case 3:
                $type =  'team';
                break;

        }
        return new \App\UniversalRanking\GameMatch(
            $type,
            [
                new \App\UniversalRanking\Participant((string)$hostUser->id, $match->host->competition_groups()->where('competition_id',$competition->id)->first(), $pointsHost, $hostUser->placement(), $rep),
                new \App\UniversalRanking\Participant((string)$guestUser->id, $match->guest->competition_groups()->where('competition_id',$competition->id)->first(), $pointsGuest, $guestUser->placement(), $rep),
            ],
            config: $cfg,
            prizeLocked: true,
            prizeAmount: (float)$competition->totalPrizesAmount(),
            meta: [
                'mov' => abs($hostScore - $guestScore),
                'pointsA' => $pointsHost,
                'pointsB' => $pointsGuest,
            ]
        );
    }

    private function countPairRepeatsToday($match): int
    {
        $todayRange = [now()->startOfDay(), now()->endOfDay()];
        $pairCount = function($model) use ($match, $todayRange) {
            return $model::query()
                ->whereBetween('end_at', $todayRange)
                ->where(function($q) use ($match) {
                    $q->where(function($q2) use ($match) {
                        $q2->where('host_id', $match->host_id)->where('guest_id', $match->guest_id);
                    })->orWhere(function($q2) use ($match) {
                        $q2->where('host_id', $match->guest_id)->where('guest_id', $match->host_id);
                    });
                })->count();
        };
        return $pairCount(Matches::class) + $pairCount(GroupMatch::class) + $pairCount(LeagueMatch::class);
    }

    private function buildUniversalStateFromSystem(Competition $competition, $match): array
    {
        $hostUser = $match->host->user;
        $guestUser = $match->guest->user;

        $histories = [
            (string)$hostUser->id => $this->buildHistoryFromLogs($hostUser, (int)$competition->game_id),
            (string)$guestUser->id => $this->buildHistoryFromLogs($guestUser, (int)$competition->game_id),
        ];

        $ratings = [
            (string)$hostUser->id => (float)($hostUser->rank ?? 0),
            (string)$guestUser->id => (float)($guestUser->rank ?? 0),
        ];

        $games = [
            (string)$hostUser->id => (int)$this->getGamesCount($hostUser) ?? 0,
            (string)$guestUser->id => (int)$this->getGamesCount($guestUser) ?? 0,
        ];


        $gains = [
            (string)$hostUser->id => $this->getUserGain($hostUser),
            (string)$guestUser->id => $this->getUserGain($guestUser)
        ];
        $levels = [
            (string)$hostUser->id => (string)($hostUser->placement() ?? ''),
            (string)$guestUser->id => (string)($guestUser->placement() ?? ''),
        ];

        return [$ratings, $games, $gains, $levels, $histories];
    }

    private function buildHistoryFromLogs(User $user, int $gameId): array
    {
        $meta = $user->meta()->firstWhere(['key' => "Log_Game_Rank_{$gameId}"]); 
        if (!$meta || !$meta->value) return [];
        $logs = json_decode($meta->value, true) ?: [];
        $wins = 0; $draws = 0;
        foreach ($logs as $entry) {
            $d = $entry['details'] ?? null;
            if (is_array($d)) {
                $wins += (int)($d['win'] ?? 0);
                $draws += (int)($d['draw'] ?? 0);
            }
        }
        return array_merge(
            array_fill(0, $wins, ['points' => 3]),
            array_fill(0, $draws, ['points' => 1])
        );
    }

    private function getUserMeta(User $user, string $key, $default = null)
    {
        $m = $user->meta()->firstWhere(['key' => $key]);
        return $m ? $m->value : $default;
    }

    private function getGamesCount($user)
    {
        $participantIds = Participant::where('participant_type', morphName(User::class))
            ->where('participant_id', $user->id)
            ->pluck('id');

        return
            Matches::whereIn('host_id', $participantIds)->orWhereIn('guest_id', $participantIds)->count()
            + GroupMatch::whereIn('host_id', $participantIds)->orWhereIn('guest_id', $participantIds)->count()
            + LeagueMatch::whereIn('host_id', $participantIds)->orWhereIn('guest_id', $participantIds)->count();
    }

    private function getUserGain($user)
    {
        return Competition::whereHas('participants', function ($q) use ($user) {
            $q->where('participant_type', morphName(User::class))
                ->where('participant_id', $user->id);
        })
            ->whereBetween('end_at', [now()->startOfDay(), now()->endOfDay()])
            ->get()
            ->sum(function ($competition) use ($user) {
                $data = $competition->getRankForParticipants();
                return (int)($data[$user->id]['sum'] ?? 0);
            });

    }
}
