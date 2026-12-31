<?php

namespace App\Services\Team;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class TeamRecommendations
{
    private const MAX_RESULTS = 12;
    private const CANDIDATE_LIMIT = 120;

    public function __construct(
        private TeamMembershipConditions $conditions,
        private TeamSettings $settings,
    ) {}

    /** Advisory only: admission must still run the transactional membership service. */
    public function read(User $actor, int $limit = 6): Collection
    {
        if (!config('teams.public_enabled') || !Gate::forUser($actor)->allows('accessDashboard', Team::class)) {
            return collect();
        }
        $limit = max(1, min(self::MAX_RESULTS, $limit));
        $games = Game::query()->where('teams_enabled', true)->where('publish', 1)->get();
        if ($games->isEmpty()) {
            return collect();
        }

        $favorite = array_values(array_intersect($actor->favoriteGameIds(), $games->modelKeys()));
        $history = $actor->participations()->join('competitions as c', 'c.id', '=', 'participants.competition_id')
            ->whereIn('participants.status', [ParticipantStatus::IN_PROGRESS, ParticipantStatus::FINISHED])
            ->where('c.is_fake', 0)->where('c.publish', 1)->where('c.approval_status', 1)
            ->whereIn('c.game_id', $games->modelKeys())->distinct()->pluck('c.game_id')->all();
        $followed = $actor->liked()->where('likeable_type', (new Team())->getMorphClass())
            ->where('action', 'follow')->select('likeable_id');

        $limits = $this->settings->publicMemberLimits($games);
        $memberGames = DB::table('team_memberships')->where('user_id', $actor->id)->pluck('game_id')->map(fn ($id) => (int) $id)->all();
        $lockedGames = DB::table('team_roster_locks')->where('user_id', $actor->id)->whereNull('released_at')->pluck('game_id')->map(fn ($id) => (int) $id)->all();
        $pendingTeams = DB::table('team_membership_requests')->where('user_id', $actor->id)
            ->whereIn('status', ['pending', 'transfer_ready'])->where('expires_at', '>', now())->pluck('team_id')->map(fn ($id) => (int) $id)->all();

        $query = Team::query()->publiclyVisible()->where('teams.owner_id', '!=', $actor->id)
            ->whereNotIn('teams.id', DB::table('team_memberships')->where('user_id', $actor->id)->select('team_id'))
            ->select('teams.*')->with('game:id,name,faName,team_membership_conditions')
            ->selectSub(DB::table('team_memberships')->whereColumn('team_id', 'teams.id')->selectRaw('COUNT(*)'), 'roster_count')
            ->selectSub(DB::table('participants as p')->join('competitions as c', 'c.id', '=', 'p.competition_id')
                ->whereColumn('p.participant_id', 'teams.id')->whereColumn('c.game_id', 'teams.game_id')
                ->where('p.participant_type', (new Team())->getMorphClass())
                ->whereIn('p.status', [ParticipantStatus::IN_PROGRESS, ParticipantStatus::FINISHED])
                ->where('c.is_team', 1)->where('c.is_fake', 0)->where('c.is_public', 1)->where('c.publish', 1)
                ->where('c.approval_status', 1)->whereIn('c.status', [CompetitionStatus::IN_PROGRESS, CompetitionStatus::FINISHED])
                ->whereBetween('c.start_at', [now()->subDays(90), now()])->selectRaw('COUNT(DISTINCT c.id)'), 'recent_activity')
            ->selectRaw('CASE WHEN teams.id IN ('.$followed->toSql().') THEN 1 ELSE 0 END AS followed_by_actor', $followed->getBindings());

        // Rank in SQL before the bounded eligibility pass; never load the entire directory.
        $score = 'CASE WHEN teams.membership_mode = ? THEN 5 ELSE 0 END';
        $bindings = ['open'];
        foreach ([[$favorite, 40], [$history, 25]] as [$ids, $weight]) {
            if ($ids !== []) {
                $score .= ' + CASE WHEN teams.game_id IN ('.implode(',', array_fill(0, count($ids), '?')).') THEN '.$weight.' ELSE 0 END';
                array_push($bindings, ...$ids);
            }
        }
        $query->selectRaw('('.$score.') AS preference_score', $bindings);
        // Use the same score for SQL candidate selection and presentation.
        $candidates = Team::query()->fromSub($query->toBase(), 'teams')
            ->with('game:id,name,faName,team_membership_conditions')
            ->orderByRaw('preference_score + 15 * followed_by_actor + CASE WHEN recent_activity >= 5 THEN 10 ELSE recent_activity * 2 END DESC')
            ->orderBy('teams.id')->limit(self::CANDIDATE_LIMIT)->get();

        $results = collect();
        foreach ($candidates as $team) {
            $gameId = (int) $team->game_id;
            $hasCapacity = (int) $team->getAttribute('roster_count') < ($limits[$gameId] ?? 0);
            $joinable = $hasCapacity && in_array($team->membership_mode, ['open', 'approval'], true)
                && !in_array($gameId, $memberGames, true) && !in_array($gameId, $lockedGames, true)
                && !in_array((int) $team->id, $pendingTeams, true);
            if ($joinable) {
                try {
                    $this->conditions->assertEligible($actor, $team->game, $team, false);
                } catch (ValidationException | \JsonException | \TypeError) {
                    $joinable = false;
                }
            }
            $followedByActor = (int) $team->getAttribute('followed_by_actor');
            $recentActivity = (int) $team->getAttribute('recent_activity');
            $preferenceScore = (int) $team->getAttribute('preference_score');
            $reasons = [];
            if (in_array((int) $team->game_id, $favorite, false)) $reasons[] = 'favorite_game';
            if (in_array((int) $team->game_id, $history, false)) $reasons[] = 'competition_history';
            if ($followedByActor) $reasons[] = 'followed_team';
            if ($recentActivity > 0) $reasons[] = 'recent_activity';
            if ($hasCapacity) $reasons[] = 'available_capacity';
            if ($reasons === []) $reasons[] = 'public_team';
            $results->push(['team'=>$team, 'score'=>$preferenceScore + 15 * $followedByActor + min(10, $recentActivity * 2),
                'reasons'=>$reasons, 'joinable'=>$joinable]);
        }

        return $results->sortBy([['joinable','desc'],['score','desc'],['team.id','asc']])->take($limit)->values();
    }
}
