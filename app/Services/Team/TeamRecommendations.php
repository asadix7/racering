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
        private PublicTeamDirectoryFilters $filters,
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

        $query = Team::query()->publiclyVisible()->where('teams.owner_id', '!=', $actor->id)
            ->whereIn('teams.membership_mode', ['open', 'approval'])
            ->whereNotIn('teams.game_id', DB::table('team_memberships')->where('user_id', $actor->id)->select('game_id'))
            ->whereNotExists(function ($q) use ($actor) {
                $q->selectRaw('1')->from('team_roster_locks')->where('user_id', $actor->id)
                    ->whereColumn('game_id', 'teams.game_id')->whereColumn('team_id', '!=', 'teams.id')->whereNull('released_at');
            })
            ->whereNotIn('teams.id', DB::table('team_membership_requests')->where('user_id', $actor->id)
                ->whereIn('status', ['pending', 'transfer_ready'])->where('expires_at', '>', now())->select('team_id'))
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

        $this->filters->apply($query, ['games'=>[], 'fee'=>'', 'admission'=>'', 'capacity'=>'available', 'competition'=>'', 'sort'=>''], $games);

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
        $candidates = $query->orderByDesc('preference_score')->orderByDesc('followed_by_actor')->orderByDesc('recent_activity')->orderBy('teams.id')->limit(self::CANDIDATE_LIMIT)->get();

        $results = collect();
        foreach ($candidates as $team) {
            try {
                $this->conditions->assertEligible($actor, $team->game, $team, false);
            } catch (ValidationException) {
                continue;
            }
            $followedByActor = (int) $team->getAttribute('followed_by_actor');
            $recentActivity = (int) $team->getAttribute('recent_activity');
            $preferenceScore = (int) $team->getAttribute('preference_score');
            $reasons = [];
            if (in_array((int) $team->game_id, $favorite, false)) $reasons[] = 'favorite_game';
            if (in_array((int) $team->game_id, $history, false)) $reasons[] = 'competition_history';
            if ($followedByActor) $reasons[] = 'followed_team';
            if ($recentActivity > 0) $reasons[] = 'recent_activity';
            $reasons[] = 'available_capacity';
            $results->push(['team'=>$team, 'score'=>$preferenceScore + 15 * $followedByActor + min(10, $recentActivity * 2),
                'reasons'=>$reasons]);
        }

        return $results->sortBy([['score','desc'],['team.id','asc']])->take($limit)->values();
    }
}
