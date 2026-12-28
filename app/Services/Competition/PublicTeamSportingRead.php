<?php

namespace App\Services\Competition;

use App\Models\Team;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Public sporting projection, deliberately independent from private-result rating events. */
final class PublicTeamSportingRead
{
    private function results(int $gameId): Builder
    {
        return DB::table('team_sporting_results as s')
            ->join('competitions as c','c.id','=','s.competition_id')
            ->where('s.game_id',$gameId)->whereColumn('c.game_id','s.game_id')
            ->where('c.is_team',1)->where('c.is_fake',0)->where('c.is_public',1)
            ->where('c.publish',1)->where('c.approval_status',1)->whereIn('c.status',[2,3,4]);
    }

    private function totals(int $gameId): Builder
    {
        $home = $this->results($gameId)->selectRaw('s.host_team_id as team_id, s.host_score as scored, s.guest_score as conceded');
        $away = $this->results($gameId)->selectRaw('s.guest_team_id as team_id, s.guest_score as scored, s.host_score as conceded');
        return DB::query()->fromSub($home->unionAll($away),'sides')->select('team_id')
            ->selectRaw('COUNT(*) as played, SUM(CASE WHEN scored > conceded THEN 1 ELSE 0 END) as wins,
                SUM(CASE WHEN scored = conceded THEN 1 ELSE 0 END) as draws,
                SUM(CASE WHEN scored < conceded THEN 1 ELSE 0 END) as losses,
                SUM(CASE WHEN scored > conceded THEN 3 WHEN scored = conceded THEN 1 ELSE 0 END) as points')
            ->groupBy('team_id');
    }

    public function leaderboard(int $gameId): LengthAwarePaginator
    {
        abort_unless(config('teams.public_enabled'),404);
        $visible = Team::query()->publiclyVisible()->where('teams.game_id',$gameId)
            ->select(['teams.id','teams.public_id','teams.username','teams.name','teams.avatar_path']);
        return DB::query()->fromSub($visible,'t')->joinSub($this->totals($gameId),'s','s.team_id','=','t.id')
            ->orderByDesc('s.points')->orderByDesc('s.wins')->orderBy('t.id')
            ->paginate(20,['t.public_id','t.username','t.name','t.avatar_path','s.played','s.wins','s.draws','s.losses','s.points'])->withQueryString();
    }

    public function summary(Team $team): array
    {
        $row = $this->totals((int) $team->game_id)->where('team_id',$team->id)->first();
        return [
            'played'=>(int) ($row->played ?? 0),'wins'=>(int) ($row->wins ?? 0),
            'draws'=>(int) ($row->draws ?? 0),'losses'=>(int) ($row->losses ?? 0),'points'=>(int) ($row->points ?? 0),
        ];
    }

    /** Per-match points, not cumulative rating: public results cannot reveal private events. */
    public function trend(Team $team): array
    {
        return $this->results((int) $team->game_id)
            ->where(fn ($q)=>$q->where('s.host_team_id',$team->id)->orWhere('s.guest_team_id',$team->id))
            ->orderByDesc('s.id')->limit(30)->get(['s.host_team_id','s.host_score','s.guest_score','s.created_at'])
            ->reverse()->values()->map(function ($row,$index) use ($team) {
                $home = (int) $row->host_team_id === (int) $team->id;
                $scored = (int) ($home ? $row->host_score : $row->guest_score);
                $conceded = (int) ($home ? $row->guest_score : $row->host_score);
                return ['label'=>($index+1).' · '.($row->created_at ? verta($row->created_at)->format('Y/n/j') : '—'),
                    'value'=>$scored > $conceded ? 3 : ($scored === $conceded ? 1 : 0)];
            })->all();
    }

    public function history(Team $team): LengthAwarePaginator
    {
        return $this->results((int) $team->game_id)
            ->where(fn ($q)=>$q->where('s.host_team_id',$team->id)->orWhere('s.guest_team_id',$team->id))
            ->leftJoinSub(Team::query()->publiclyVisible()->select(['teams.id','teams.name']),'host','host.id','=','s.host_team_id')
            ->leftJoinSub(Team::query()->publiclyVisible()->select(['teams.id','teams.name']),'guest','guest.id','=','s.guest_team_id')
            ->orderByDesc('s.id')->paginate(10,[
                'c.title','c.slug','s.created_at','s.host_score','s.guest_score','host.name as host_name','guest.name as guest_name'
            ],'results_page')->withQueryString();
    }
}
