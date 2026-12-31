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

    private function totals(int $gameId, ?int $teamId = null): Builder
    {
        $home = $this->results($gameId)->selectRaw('s.host_team_id as team_id, s.host_score as scored, s.guest_score as conceded');
        $away = $this->results($gameId)->selectRaw('s.guest_team_id as team_id, s.guest_score as scored, s.host_score as conceded');
        if ($teamId !== null) {
            $home->where('s.host_team_id',$teamId);
            $away->where('s.guest_team_id',$teamId);
        }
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
        $row = $this->totals((int) $team->game_id,(int) $team->id)->first();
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

    /** A public registration projection matching the follower event visibility rules.
     * Raw participant rows avoid the legacy Participant status accessor's writes.
     */
    private function publicRegistrations(): Builder
    {
        return DB::table('participants as p')->join('competitions as c','c.id','=','p.competition_id')
            ->join('teams as t','t.id','=','p.participant_id')->whereColumn('c.game_id','t.game_id')
            ->where('p.participant_type',(new Team())->getMorphClass())
            ->whereIn('p.status',[\App\Enums\ParticipantStatus::AWAITING,\App\Enums\ParticipantStatus::IN_PROGRESS,\App\Enums\ParticipantStatus::FINISHED])
            ->where('c.is_team',1)->where('c.is_fake',0)->where('c.is_public',1)
            ->where('c.publish',1)->where('c.approval_status',1)
            ->whereIn('c.status',[\App\Enums\CompetitionStatus::SIGNING_UP,\App\Enums\CompetitionStatus::BREAK_TIME,\App\Enums\CompetitionStatus::IN_PROGRESS,\App\Enums\CompetitionStatus::FINISHED]);
    }

    /** @param iterable<Team> $teams */
    public function directoryFacts(iterable $teams): array
    {
        $ids = collect($teams)->pluck('id')->all();
        if ($ids === []) return [];
        $registrations = $this->publicRegistrations()->whereIn('t.id',$ids)
            ->selectRaw('t.id as team_id, COUNT(DISTINCT c.id) as total')->groupBy('t.id')->pluck('total','team_id');
        $honors = DB::table('team_sporting_honors as h')->join('competitions as c','c.id','=','h.competition_id')
            ->join('teams as t','t.id','=','h.team_id')->whereColumn('c.game_id','t.game_id')
            ->whereIn('h.team_id',$ids)->where('h.subject_kind','team')->whereColumn('h.subject_id','h.team_id')
            ->where('c.is_team',1)->where('c.is_fake',0)->where('c.is_public',1)->where('c.publish',1)
            ->where('c.approval_status',1)->where('c.status',\App\Enums\CompetitionStatus::FINISHED)
            ->whereIn('h.medal',['gold','silver','bronze'])->groupBy('h.team_id')
            ->selectRaw('h.team_id, COUNT(*) as total')->pluck('total','team_id');
        $facts = [];
        foreach ($ids as $id) {
            $facts[$id] = ['competitions'=>(int)($registrations[$id] ?? 0),'honors'=>(int)($honors[$id] ?? 0)];
        }
        return $facts;
    }

    public function competitions(Team $team): LengthAwarePaginator
    {
        $registrations = $this->publicRegistrations()->where('t.id',$team->id)->where('c.game_id',$team->game_id)
            ->select('c.id')->distinct();
        return DB::table('competitions as c')->whereIn('c.id',$registrations)
            ->orderByRaw('CASE WHEN c.status IN (1,2,3) THEN 0 ELSE 1 END')
            ->orderByDesc('c.start_at')->orderByDesc('c.id')
            ->paginate(10,['c.id','c.title','c.slug','c.status','c.start_at'],'competitions_page')->withQueryString();
    }

    private function honorQuery(Team $team): Builder
    {
        return DB::table('team_sporting_honors as h')->join('competitions as c','c.id','=','h.competition_id')
            ->where('h.subject_kind','team')->where('h.subject_id',$team->id)->where('h.team_id',$team->id)
            ->where('c.game_id',$team->game_id)->where('c.is_team',1)->where('c.is_fake',0)
            ->where('c.is_public',1)->where('c.publish',1)->where('c.approval_status',1)
            ->where('c.status',\App\Enums\CompetitionStatus::FINISHED);
    }

    public function honors(Team $team): array
    {
        abort_unless(config('teams.public_enabled'),404);
        $query = $this->honorQuery($team);
        return ['counts'=>(clone $query)->whereIn('h.medal',['gold','silver','bronze'])->groupBy('h.medal')
                ->selectRaw('h.medal, COUNT(*) as total')->pluck('total','medal')->all(),
            'history'=>$query->orderByDesc('h.id')->paginate(10,['c.title','c.slug','h.placement','h.medal','h.created_at'],'honors_page')->withQueryString()];
    }

    public function compare(Team $first,Team $second): array
    {
        abort_unless(config('teams.public_enabled') && $first->id !== $second->id && (int) $first->game_id === (int) $second->game_id,404);
        $visible = Team::query()->publiclyVisible()->whereKey([$first->id,$second->id])->count();
        abort_unless($visible === 2,404);
        $query = $this->results((int) $first->game_id)->where(function ($q) use ($first,$second) {
            $q->where(fn ($side)=>$side->where('s.host_team_id',$first->id)->where('s.guest_team_id',$second->id))
                ->orWhere(fn ($side)=>$side->where('s.host_team_id',$second->id)->where('s.guest_team_id',$first->id));
        });
        $totals = (clone $query)->selectRaw('COUNT(*) as played,
            SUM(CASE WHEN (s.host_team_id = ? AND s.host_score > s.guest_score) OR (s.guest_team_id = ? AND s.guest_score > s.host_score) THEN 1 ELSE 0 END) as first_wins,
            SUM(CASE WHEN s.host_score = s.guest_score THEN 1 ELSE 0 END) as draws',[$first->id,$first->id])->first();
        $played = (int) $totals->played;
        $wins = (int) $totals->first_wins;
        $draws = (int) $totals->draws;
        return ['first'=>$this->summary($first),'second'=>$this->summary($second),
            'played'=>$played,'firstWins'=>$wins,'draws'=>$draws,'secondWins'=>$played-$wins-$draws,
            'matches'=>$query->orderByDesc('s.id')->paginate(10,['c.title','s.host_team_id','s.host_score','s.guest_score','s.created_at'],'matches_page')->withQueryString()];
    }
}
