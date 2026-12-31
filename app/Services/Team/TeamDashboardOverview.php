<?php

namespace App\Services\Team;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Enums\TeamCaptainPermission;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\Finance\MembershipRenewalView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Private, read-only overview; ownership and actual membership are independent. */
final class TeamDashboardOverview
{
    /** @param iterable<Team> $pageTeams */
    public function read(User $actor, iterable $pageTeams): array
    {
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        $owned = Team::query()->where('owner_id',$actor->id)->select('teams.id');
        $memberships = DB::table('team_memberships')->where('user_id',$actor->id);
        $related = Team::query()->where(fn ($q)=>$q->where('owner_id',$actor->id)
            ->orWhereIn('id',(clone $memberships)->select('team_id')))->select('teams.id');
        $registrations = DB::table('participants as p')->join('competitions as c','c.id','=','p.competition_id')
            ->join('teams as t','t.id','=','p.participant_id')->whereColumn('t.game_id','c.game_id')
            ->where('p.participant_type',(new Team())->getMorphClass())
            ->whereIn('p.status',[ParticipantStatus::AWAITING,ParticipantStatus::IN_PROGRESS,ParticipantStatus::FINISHED])
            ->where('c.is_team',1)->where('c.is_fake',0)->where('c.publish',1)->where('c.approval_status',1);
        $active = (clone $registrations)->whereIn('c.status',[CompetitionStatus::BREAK_TIME,CompetitionStatus::IN_PROGRESS]);
        $relatedRegistrations = (clone $registrations)->whereIn('t.id',clone $related);
        $upcoming = (clone $relatedRegistrations)->where('c.status',CompetitionStatus::SIGNING_UP)->where('c.start_at','>',now());
        $honors = DB::table('team_sporting_honors as h')->where('h.subject_kind','team')
            ->whereColumn('h.subject_id','h.team_id')->whereIn('h.team_id',clone $related)
            ->whereIn('h.medal',['gold','silver','bronze']);
        $manageable = Team::query()->where('lifecycle_status','active')->where(fn ($q)=>$q->where('owner_id',$actor->id)
            ->orWhereIn('id',(clone $memberships)->whereBetween('captain_priority',[1,3])->select('team_id')))
            ->get()->filter(fn (Team $team)=>Gate::forUser($actor)->allows('hasCaptainCapability',[$team,TeamCaptainPermission::ManageMembership]));
        $pending = DB::table('team_membership_requests as r')->join('teams as t','t.id','=','r.team_id')
            ->where('r.status','pending')->where('r.expires_at','>',now())->where('t.lifecycle_status','active');
        $incoming = (clone $pending)->join('users as u','u.id','=','r.user_id')->whereNull('u.deleted_at')
            ->where('r.kind','request')->whereIn('r.team_id',$manageable->modelKeys())->count();
        $invites = (clone $pending)->where('r.kind','invite')->where('r.user_id',$actor->id)->count();
        $stats = [
            'memberships'=>(clone $memberships)->distinct()->count('team_id'),
            'owned_members'=>DB::table('team_memberships as m')->join('users as u','u.id','=','m.user_id')->whereNull('u.deleted_at')
                ->whereIn('m.team_id',clone $owned)->distinct()->count('m.user_id'),
            'active'=>(clone $active)->whereIn('t.id',clone $related)->distinct()->count('c.id'),
            'upcoming'=>$upcoming->distinct()->count('c.id'),
            'honors'=>(clone $honors)->count(),
            'championships'=>(clone $honors)->where('h.medal','gold')->count(),
            'incoming'=>$incoming,'invites'=>$invites,
        ];
        // Defense in depth: never project arbitrary caller-provided team IDs.
        $teams = collect($pageTeams)->keyBy('id');
        $allowedIds = (clone $related)->whereIn('teams.id',$teams->keys())->pluck('teams.id');
        $teams = $teams->only($allowedIds->all());
        $roles = (clone $memberships)->whereIn('team_id',$teams->keys())->get(['team_id','captain_priority'])->keyBy('team_id');
        $fees = app(TeamMembershipTariff::class)->publicAmounts($teams);
        $activeCounts = (clone $active)->whereIn('t.id',$teams->keys())->groupBy('t.id')
            ->selectRaw('t.id, count(distinct c.id) as total')->pluck('total','id');
        $cards = [];
        foreach ($teams as $team) {
            $membership = $roles->get($team->id);
            $renewal = $membership ? app(MembershipRenewalView::class)->forMember($team,$actor) : null;
            $cards[$team->id] = [
                'role'=>(int)$team->owner_id === (int)$actor->id ? ($membership ? 'مالک و عضو' : 'مالک (بدون عضویت)')
                    : ($membership?->captain_priority ? 'کاپیتان '.$membership->captain_priority : 'عضو'),
                'state'=>$renewal['state'] ?? null,'ends_at'=>$renewal['ends_at'] ?? null,
                'fee'=>$fees[$team->id] ?? 0,'active'=>(int)($activeCounts[$team->id] ?? 0),
            ];
        }
        return ['stats'=>$stats,'cards'=>$cards,'can_manage'=>$manageable->isNotEmpty()];
    }
}
