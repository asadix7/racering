<?php

namespace App\Services\Competition;

use App\Models\Team;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Read-side contracts for package C; private results never enter the public history projection. */
final class TeamSportingRead
{
    public function leaderboard(int $gameId, int $perPage = 20): LengthAwarePaginator
    {
        abort_unless(config('teams.public_enabled'), 404);
        // Skill ratings include private competitions: expose this ladder only to authorized administrators.
        abort_unless(auth()->user() instanceof User && auth()->user()->isSuperAdmin(),403);
        return DB::table('team_sporting_ratings as r')
            ->join('teams as t', 't.id', '=', 'r.subject_id')
            ->join('games as g', 'g.id', '=', 't.game_id')
            ->where('r.game_id', $gameId)->whereColumn('t.game_id', 'r.game_id')
            ->where('r.subject_kind', 'team')->where('t.lifecycle_status', 'active')
            ->where('g.teams_enabled', true)->where('g.publish', 1)
            ->orderByDesc('r.rating')->orderBy('t.id')
            ->paginate($this->size($perPage), ['t.public_id', 't.username', 't.name', 'r.rating', 'r.played', 'r.wins', 'r.draws', 'r.losses']);
    }

    /** Member/owner-only full sporting summary; historical opponent IDs are not financial data. */
    public function team(User $viewer, Team $team, int $perPage = 20): array
    {
        Gate::forUser($viewer)->authorize('viewDashboard', $team);
        return [
            'rating' => DB::table('team_sporting_ratings')->where([
                'game_id' => $team->game_id, 'subject_kind' => 'team', 'subject_id' => $team->id,
            ])->first(['rating', 'played', 'wins', 'draws', 'losses']),
            'results' => DB::table('team_sporting_results')->where('game_id', $team->game_id)
                ->where(fn ($q) => $q->where('host_team_id', $team->id)->orWhere('guest_team_id', $team->id))
                ->orderByDesc('id')->paginate($this->size($perPage), [
                    'competition_id', 'match_kind', 'match_id', 'host_team_id', 'guest_team_id',
                    'host_score', 'guest_score', 'created_at',
                ], 'results_page'),
            'honors' => DB::table('team_sporting_honors')->where('subject_kind', 'team')
                ->where('subject_id', $team->id)->orderByDesc('id')
                ->paginate($this->size($perPage), ['competition_id', 'placement', 'medal', 'created_at'], 'honors_page'),
            'medals' => DB::table('team_sporting_honors')->where('subject_kind','team')->where('subject_id',$team->id)
                ->whereIn('medal',['gold','silver','bronze'])->groupBy('medal')->selectRaw('medal, COUNT(*) as total')->pluck('total','medal')->all(),
        ];
    }

    /** The subject is the authenticated viewer; no arbitrary user identifier is accepted. */
    public function player(User $viewer, int $gameId, int $perPage = 20): array
    {
        Gate::forUser($viewer)->authorize('accessDashboard', Team::class);
        $ratings = DB::table('team_sporting_ratings')->where([
            'subject_kind' => 'player', 'subject_id' => $viewer->id, 'game_id' => $gameId,
        ]);
        return [
            'rating' => (clone $ratings)->first(['rating', 'played', 'wins', 'draws', 'losses']),
            'history' => DB::table('team_sporting_rating_events as e')
                ->join('team_sporting_ratings as r', 'r.id', '=', 'e.rating_id')
                ->join('team_sporting_results as s', 's.id', '=', 'e.result_id')
                ->where('r.subject_kind', 'player')->where('r.subject_id', $viewer->id)
                ->where('r.game_id', $gameId)->whereColumn('s.game_id', 'r.game_id')
                ->orderByDesc('e.id')->paginate($this->size($perPage), [
                    's.competition_id', 's.match_kind', 's.match_id', 's.created_at',
                    'e.rating_before', 'e.rating_after', 'e.points',
                ], 'history_page'),
            'honors' => DB::table('team_sporting_honors as h')->join('competitions as c', 'c.id', '=', 'h.competition_id')
                ->where('h.subject_kind', 'player')->where('h.subject_id', $viewer->id)
                ->where('c.game_id', $gameId)->orderByDesc('h.id')
                ->paginate($this->size($perPage), ['h.competition_id', 'h.team_id', 'h.placement', 'h.medal', 'h.created_at'], 'player_honors_page'),
            'medals' => DB::table('team_sporting_honors as h')->join('competitions as c','c.id','=','h.competition_id')
                ->where('h.subject_kind','player')->where('h.subject_id',$viewer->id)->where('c.game_id',$gameId)
                ->whereIn('h.medal',['gold','silver','bronze'])->groupBy('h.medal')->selectRaw('h.medal, COUNT(*) as total')->pluck('total','medal')->all(),
        ];
    }

    /** Bounded chronological official rating history; caller cannot choose another player. */
    public function teamTrend(User $viewer, Team $team): array
    {
        Gate::forUser($viewer)->authorize('viewDashboard', $team);
        return $this->trend('team',(int) $team->id,(int) $team->game_id);
    }

    public function playerTrend(User $viewer, int $gameId): array
    {
        Gate::forUser($viewer)->authorize('accessDashboard',Team::class);
        return $this->trend('player',(int) $viewer->id,$gameId);
    }

    private function trend(string $kind,int $id,int $gameId): array
    {
        return DB::table('team_sporting_rating_events as e')
            ->join('team_sporting_ratings as r','r.id','=','e.rating_id')
            ->join('team_sporting_results as s','s.id','=','e.result_id')
            ->where('r.subject_kind',$kind)->where('r.subject_id',$id)
            ->where('r.game_id',$gameId)->whereColumn('s.game_id','r.game_id')
            ->orderByDesc('e.id')->limit(30)->get(['e.rating_after','s.created_at'])
            ->reverse()->values()->map(fn ($row,$index)=>[
                'label'=>($index+1).' · '.($row->created_at ? verta($row->created_at)->format('Y/n/j') : '—'),
                'value'=>round((float) $row->rating_after,2),
            ])->all();
    }

    private function size(int $size): int
    {
        return max(1, min(50, $size));
    }
}
