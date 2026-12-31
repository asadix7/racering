<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\ParticipantStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Read-only dashboard projection; never invokes the mutating Participant status accessor. */
final class TeamCompetitionDashboard
{
    public function read(User $actor, ?Team $selectedTeam, string $filter): array
    {
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        $teams = Team::query()->where(fn ($q) => $q->where('owner_id', $actor->id)
            ->orWhereHas('members', fn ($m) => $m->where('users.id', $actor->id)));
        if ($selectedTeam) {
            Gate::forUser($actor)->authorize('viewDashboard', $selectedTeam);
            $teams->whereKey($selectedTeam->id);
        }
        $teamIds = (clone $teams)->select('teams.id');
        $morph = (new Team())->getMorphClass();
        $base = app(TeamCompetitionOperationsView::class)->competitions($actor);
        if ($selectedTeam) {
            $base->whereHas('participants', fn ($p) => $p->where('participant_type', $morph)
                ->where('participant_id', $selectedTeam->id));
        }
        $registered = fn ($p) => $p->where('participant_type', $morph)->whereIn('participant_id', clone $teamIds)
            ->whereIn('status', [ParticipantStatus::AWAITING, ParticipantStatus::IN_PROGRESS, ParticipantStatus::FINISHED]);
        $filters = [
            'all' => 'همه',
            'registration' => 'عضوگیری و بررسی',
            'registered' => 'ثبت‌نام‌شده',
            'running' => 'در حال برگزاری',
            'finished' => 'پایان‌یافته',
            'canceled' => 'لغوشده',
        ];
        abort_unless(array_key_exists($filter, $filters), 404);
        $apply = static function ($query, string $key) use ($registered) {
            return match ($key) {
                'registration' => $query->whereIn('status', [CompetitionStatus::SIGNING_UP, CompetitionStatus::DRAFT]),
                'registered' => $query->whereHas('participants', $registered),
                'running' => $query->whereIn('status', [CompetitionStatus::IN_PROGRESS, CompetitionStatus::BREAK_TIME]),
                'finished' => $query->where('status', CompetitionStatus::FINISHED),
                'canceled' => $query->where('status', CompetitionStatus::CANCELED),
                default => $query,
            };
        };
        $counts = [];
        foreach ($filters as $key => $label) {
            $counts[$key] = $apply(clone $base, $key)->count();
        }
        $competitions = $apply(clone $base, $filter)->with(['gameRelation', 'user:id,username'])
            ->orderByDesc('id')->paginate(15)->withQueryString();

        $upcoming = (clone $base)->visible()->where('status', CompetitionStatus::SIGNING_UP)
            ->whereNull('end_at')->where('start_at', '>', now())->whereHas('participants', $registered)
            ->orderBy('start_at')->orderBy('id')->limit(5)->get(['id','title','start_at']);

        $participants = DB::table('participants')->where('participant_type', $morph)
            ->whereIn('participant_id', clone $teamIds)
            ->whereIn('competition_id', $competitions->getCollection()->modelKeys())
            ->get(['id','competition_id','participant_id','status','placement'])->groupBy('competition_id');
        $myTeams = (clone $teams)->whereIn('id', $participants->flatten(1)->pluck('participant_id')->unique())
            ->get()->keyBy('id');
        $canRegister = [];
        foreach ($myTeams as $team) {
            $canRegister[$team->id] = !$actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)
                && Gate::forUser($actor)->allows('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]);
        }
        // Each match source is bounded before merging. Only active registrations
        // in the already-authorized competition scope may contribute to this schedule.
        $participantIds = DB::table('participants')->where('participant_type', $morph)
            ->whereIn('participant_id', clone $teamIds)
            ->whereIn('competition_id', (clone $base)->visible()->whereIn('status', [
                CompetitionStatus::SIGNING_UP, CompetitionStatus::BREAK_TIME, CompetitionStatus::IN_PROGRESS,
            ])->select('competitions.id'))
            ->whereIn('status', [ParticipantStatus::AWAITING, ParticipantStatus::IN_PROGRESS])
            ->select('participants.id');
        $schedule = collect();
        foreach ([
            'elimination' => new \App\Models\Competition\Elimination\Matches(),
            'group' => new \App\Models\Competition\Grouping\GroupMatch(),
            'league' => new \App\Models\Competition\Leauge\LeagueMatch(),
        ] as $kind => $model) {
            $rows = DB::table($model->getTable().' as m')->join('competitions as c','c.id','=','m.competition_id')
                ->whereIn('m.competition_id', (clone $base)->visible()->whereIn('status', [
                    CompetitionStatus::SIGNING_UP, CompetitionStatus::BREAK_TIME, CompetitionStatus::IN_PROGRESS,
                ])->select('competitions.id'))
                ->where(fn ($q) => $q->whereIn('m.host_id', clone $participantIds)->orWhereIn('m.guest_id', clone $participantIds))
                ->whereNotNull('m.host_id')->whereNotNull('m.guest_id')
                ->whereNull('m.end_at')->where('m.start_at','>',now())
                ->whereIn('m.status', [MatchStatus::SCHEDULE_PENDING->value, MatchStatus::STARTING->value, MatchStatus::WAITING_TO_START->value])
                ->orderBy('m.start_at')->orderBy('m.id')->limit(5)
                ->get(['m.id','m.competition_id','m.start_at','c.title']);
            foreach ($rows as $row) {
                $schedule->push(['kind'=>$kind,'competition_id'=>$row->competition_id,'title'=>$row->title,'start_at'=>$row->start_at,'id'=>$row->id]);
            }
        }
        $schedule = $schedule->sortBy([['start_at','asc'],['kind','asc'],['id','asc']])->take(5)->values();
        return compact('competitions','filters','counts','filter','upcoming','participants','myTeams','canRegister','schedule');
    }
}
