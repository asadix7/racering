<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Models\Competition\Competition;
use App\Models\Enums\CompetitionApprovalStatus;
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
        $competitions = $apply(clone $base, $filter)->with(['gameRelation:id,name,faName', 'user:id,username'])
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
        return compact('competitions','filters','counts','filter','upcoming','participants','myTeams','canRegister');
    }
}
