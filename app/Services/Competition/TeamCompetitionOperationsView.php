<?php

namespace App\Services\Competition;

use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Team;
use App\Models\Participant;
use Illuminate\Support\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TeamCompetitionOperationsView
{
    private function teams(User $actor)
    {
        return Team::query()->where(fn ($q)=>$q->where('owner_id',$actor->id)
            ->orWhereHas('members',fn ($members)=>$members->where('users.id',$actor->id)));
    }

    public function competitions(User $actor)
    {
        $query = Competition::query()->where('is_team',1)->where('is_fake',0);
        if ($actor->isSuperAdmin()) {
            return $query;
        }
        $ids = $this->teams($actor)->select('teams.id');
        return $query->where(function ($q) use ($actor,$ids) {
            $q->where('user_id',$actor->id)->orWhereHas('competitionAdmins',fn ($admins)=>$admins->active()->where('user_id',$actor->id))
                ->orWhere(fn ($visible)=>$visible->visible()->whereHas('participants',fn ($p)=>$p
                    ->where('participant_type',(new Team())->getMorphClass())->whereIn('participant_id',$ids)));
        });
    }

    public function permissions(User $actor,Competition $competition): array
    {
        $owner = (int) $actor->id === (int) $competition->user_id;
        $delegate = $competition->competitionAdmins()->active()->where('user_id',$actor->id)->first();
        $allowed = !$actor->inactive && !$actor->isFullyBlocked() && !$actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK);
        return [
            'draw'=>$allowed && ($owner || $delegate?->hasPermission(CompetitionAdminPermission::DRAW->value)),
            'advance'=>$allowed && ($owner || $delegate?->hasPermission(CompetitionAdminPermission::START_END->value)),
            'result'=>$allowed && ($owner || $delegate?->hasPermission(CompetitionAdminPermission::SET_RESULT->value)),
            'roster_exception'=>$allowed && $owner,
            'cancel'=>$allowed && $owner,'fund'=>$allowed && $owner,'award'=>$allowed && $owner,
            'return'=>$allowed && $actor->isSuperAdmin() && config('teams.competition_full_return_settlement'),
            'revenue'=>$allowed && $actor->isSuperAdmin() && is_int(config('teams.competition_revenue_platform_bps'))
                && config('teams.competition_revenue_platform_bps') >= 0 && config('teams.competition_revenue_platform_bps') <= 10000,
        ];
    }

    public function exceptionParticipants(Competition $competition)
    {
        return $competition->participants()->where('participant_type',(new Team())->getMorphClass())
            ->where('status',1)->whereHas('team',fn ($query)=>$query->where('lifecycle_status','active')
                ->where('game_id',$competition->game_id));
    }

    public function exceptionOpen(Competition $competition): bool
    {
        return $competition->is_team && !$competition->is_fake && $competition->isVisible()
            && !$competition->end_at && $competition->start_at && $competition->registration_deadline
            && Carbon::parse($competition->registration_deadline)->lte(now())
            && in_array((int) $competition->status,[CompetitionStatus::SIGNING_UP,CompetitionStatus::IN_PROGRESS,CompetitionStatus::BREAK_TIME],true)
            && $competition->gameRelation()->where('teams_enabled',1)->where('publish',1)->exists();
    }

    public function exceptionDetails(Competition $competition, Participant $participant): array
    {
        $team = $participant->team;
        abort_unless($team instanceof Team,404);
        $revision = DB::table('team_competition_roster_revisions')->where('participant_id',$participant->id)->orderByDesc('revision')->first();
        abort_unless($revision,404);
        return [
            'team'=>$team,'participant'=>$participant,'revision'=>$revision,
            'members'=>app(TeamEnrollmentView::class)->eligibleMembers($team),
            'starters'=>json_decode($revision->starters,true,512,JSON_THROW_ON_ERROR),
            'reserves'=>json_decode($revision->reserves,true,512,JSON_THROW_ON_ERROR),
        ];
    }

    public function detail(User $actor,Competition $competition, string $matchFilter = 'all', ?Team $selectedTeam = null): array
    {
        $permissions = $this->permissions($actor,$competition);
        $participants = $competition->participants()->where('participant_type',(new Team())->getMorphClass())->with('team')->get();
        $myTeams = $this->teams($actor)->whereIn('id',$participants->pluck('participant_id'))->get()->keyBy('id');
        $mine = $participants->filter(fn ($p)=>$myTeams->has($p->participant_id));
        $represented = $mine->filter(fn ($p)=>in_array((int) $p->getRawOriginal('status'),[1,2,3],true)
            && Gate::forUser($actor)->allows('hasCaptainCapability',[$myTeams->get($p->participant_id),TeamCaptainPermission::ManageMatchResults]))->pluck('id')->all();
        $matches = collect();
        $matchPages = [];
        $hasMatches = false;
        foreach (['elimination'=>$competition->CompetitionEliminationMatches(),'group'=>$competition->CompetitionGroupMatches(),'league'=>$competition->CompetitionLeagueMatches()] as $kind=>$query) {
            $hasMatches = $hasMatches || (clone $query)->exists();
            if (!$permissions['result'] && (int) $actor->id !== (int) $competition->user_id && !$actor->isSuperAdmin()) {
                $ids = $mine->pluck('id')->all();
                $query->where(fn ($q)=>$q->whereIn('host_id',$ids)->orWhereIn('guest_id',$ids));
            }
            if ($selectedTeam) {
                $selectedIds = $mine->where('participant_id', $selectedTeam->id)->pluck('id')->all();
                $query->where(fn ($q) => $q->whereIn('host_id', $selectedIds)->orWhereIn('guest_id', $selectedIds));
            }
            match ($matchFilter) {
                'upcoming' => $query->whereNull('end_at')->where('start_at', '>', now())
                    ->whereIn('status', [MatchStatus::SCHEDULE_PENDING->value, MatchStatus::STARTING->value, MatchStatus::WAITING_TO_START->value]),
                'results' => $query->where('status', MatchStatus::FINISHED->value)->whereNotNull('end_at'),
                'pending' => $query->where('status', MatchStatus::RESULT_PENDING->value),
                default => $query,
            };
            $page = $query->with(['host.participant','guest.participant'])->orderBy('start_at')->orderBy('id')->paginate(15,['*'],$kind.'_page')->withQueryString();
            $matchPages[$kind] = $page;
            foreach ($page as $match) {
                $both = $match->host && $match->guest && $match->host->isTeam() && $match->guest->isTeam();
                $count = count(array_intersect([$match->host_id,$match->guest_id],$represented));
                $matches->push(['kind'=>$kind,'match'=>$match,'operate'=>$both && ($permissions['result'] || $count === 1)
                    && !$actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)]);
            }
        }
        $financial = (int) $actor->id === (int) $competition->user_id || $actor->isSuperAdmin();
        $fund = $financial ? DB::table('team_competition_award_funds')->where('competition_id',$competition->id)->first() : null;
        $settlement = $financial ? DB::table('team_competition_settlements')->where('competition_id',$competition->id)->first() : null;
        $awards = [];
        if ($permissions['award'] && $fund && $fund->status === 'held' && (int) $competition->status === CompetitionStatus::FINISHED) {
            foreach ($competition->normalizedPrizes() as $index=>$prize) {
                $winner = $participants->first(fn ($p)=>(int) $p->placement === $index+1 && (int) $p->getRawOriginal('status') !== 4);
                if (!$winner) {
                    $awards = [];
                    break;
                }
                $ids = DB::table('team_match_appearances as a')->join('team_competition_roster_revisions as r','r.id','=','a.roster_revision_id')
                    ->where('r.participant_id',$winner->id)->pluck('a.player_ids')->flatMap(fn ($value)=>json_decode($value,true,512,JSON_THROW_ON_ERROR))->unique()->values();
                $awards[] = ['rank'=>$index+1,'amount'=>(int) $prize['amount'],'team'=>$winner->displayName(),
                    'players'=>User::withTrashed()->whereIn('id',$ids)->orderBy('username')->get(['id','username'])];
            }
        }
        return compact('permissions','mine','myTeams','matches','financial','fund','settlement','awards','matchPages','hasMatches');
    }
}
