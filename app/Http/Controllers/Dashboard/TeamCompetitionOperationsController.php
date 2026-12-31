<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\CompetitionAdminPermission;
use App\Enums\CompetitionStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Team;
use App\Models\User;
use App\Services\Competition\TeamCompetitionOperationsView;
use App\Services\Competition\TeamCompetitionAwardFunding;
use App\Services\Competition\TeamCompetitionAwardDistribution;
use App\Services\Competition\TeamCompetitionCancellation;
use App\Services\Competition\TeamCompetitionDraw;
use App\Services\Competition\TeamCompetitionCycle;
use App\Services\Competition\TeamCompetitionSettlement;
use App\Services\Competition\TeamCompetitionRoster;
use App\Support\AsyncFormResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class TeamCompetitionOperationsController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'),404);
        $actor = $request->user();
        abort_unless($actor instanceof User,403);
        Gate::forUser($actor)->authorize('accessDashboard',Team::class);
        return $actor;
    }

    public function index(Request $request)
    {
        $actor = $this->actor($request);
        $selectedTeam = null;
        $selected = $request->query('team');
        if ($selected !== null) {
            abort_unless(is_string($selected) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $selected), 404);
            $selectedTeam = Team::query()->where('public_id', $selected)
                ->where(fn ($q) => $q->where('owner_id', $actor->id)
                    ->orWhereHas('members', fn ($members) => $members->where('users.id', $actor->id)))->firstOrFail();
            Gate::forUser($actor)->authorize('viewDashboard', $selectedTeam);
        }
        $filter = $request->query('status', 'all');
        abort_unless(is_string($filter), 404);
        $data = app(\App\Services\Competition\TeamCompetitionDashboard::class)->read($actor, $selectedTeam, $filter);
        $calendarMode = $request->query('calendar', 'week');
        $calendarDate = $request->query('date', now()->toDateString());
        $calendar = app(\App\Services\Competition\TeamCompetitionCalendar::class)->read($actor,$selectedTeam,$calendarMode,$calendarDate);
        return $this->page($request,'modern.teams.competitions.index', $data + compact('selectedTeam','calendar'));
    }

    public function show(Request $request, int $competitionId, TeamCompetitionOperationsView $read)
    {
        $actor = $this->actor($request);
        $competition = $read->competitions($actor)->findOrFail($competitionId);
        $matchFilter = $request->query('matches', 'all');
        abort_unless(in_array($matchFilter, ['all','upcoming','results','pending'], true), 404);
        $contextId = $request->query('team');
        $selectedTeam = null;
        if ($contextId !== null) {
            abort_unless(is_string($contextId),404);
            $selectedTeam = Team::query()->where('public_id',$contextId)
                ->where(fn ($q) => $q->where('owner_id',$actor->id)
                    ->orWhereHas('members',fn ($m) => $m->where('users.id',$actor->id)))->firstOrFail();
            Gate::forUser($actor)->authorize('viewDashboard', $selectedTeam);
            abort_unless($competition->participants()->where('participant_type',$selectedTeam->getMorphClass())
                ->where('participant_id',$selectedTeam->id)->exists(),404);
        }
        $data = $read->detail($actor,$competition,$matchFilter,$selectedTeam);
        $data['selectedTeam'] = $selectedTeam;
        $data['exceptionTeams'] = null;
        $data['exceptionRoster'] = null;
        $selected = $request->query('roster');
        if ($selected !== null) {
            abort_unless($data['permissions']['roster_exception'],403);
            abort_unless(is_string($selected) && preg_match('/\\A[0-9a-f-]{36}\\z/iD',$selected),404);
        }
        if ($data['permissions']['roster_exception'] && $read->exceptionOpen($competition)) {
            $data['exceptionTeams'] = $read->exceptionParticipants($competition)->with('team')
                ->orderBy('id')->paginate(15,['*'],'roster_page')->withQueryString();
            if ($selected !== null) {
                $participant = $read->exceptionParticipants($competition)->findOrFail($selected);
                $data['exceptionRoster'] = $read->exceptionDetails($competition,$participant);
            }
        }
        return $this->page($request,'modern.teams.competitions.operations',['competition'=>$competition]+$data);
    }

    public function update(Request $request, int $competitionId, TeamCompetitionOperationsView $read)
    {
        $actor = $this->actor($request);
        abort_if($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK),403);
        $competition = $read->competitions($actor)->findOrFail($competitionId);
        $permissions = $read->permissions($actor,$competition);
        $input = $request->validate(['operation'=>['required','in:draw,advance,cancel,fund,award,return,revenue,roster_exception'],
            'consent'=>['accepted'],'theme'=>['nullable','in:light,dark']]);
        $operation = $input['operation'];
        abort_unless($permissions[$operation] ?? false,403);
        if ($operation === 'roster_exception') {
            $roster = $request->validate([
                'participant'=>['required','uuid'],
                'revision'=>['required','integer','min:1'],
                'reason'=>['required','string','max:2000'],
                'starters'=>['required','array','list','max:65535'],
                'starters.*'=>['required','integer','min:1','distinct'],
                'reserves'=>['sometimes','array','list','max:65535'],
                'reserves.*'=>['required','integer','min:1','distinct'],
            ]);
            $participant = $read->exceptionParticipants($competition)->findOrFail($roster['participant']);
            $team = $participant->team;
            abort_unless($team instanceof Team,404);
            app(TeamCompetitionRoster::class)->replaceException($actor,$team,$competition,$participant,
                array_map('intval',$roster['starters']),array_map('intval',$roster['reserves'] ?? []),
                (int) $roster['revision'],$roster['reason']);
            return AsyncFormResponse::success($request,redirect()->route('dashboard.teams.competitions.operations',[
                'competitionId'=>$competition->id,'roster'=>$participant->id,'theme'=>$input['theme'] ?? 'light'])
                ->with('team_notice','تغییر استثنایی ترکیب ثبت شد.'));
        }
        if (in_array($operation,['cancel','return','revenue'],true)) {
            $reason = $request->validate(['reason'=>['required','string','max:2000']])['reason'];
            match ($operation) {
                'cancel'=>app(TeamCompetitionCancellation::class)->cancel($actor,$competition,$reason),
                'return'=>app(TeamCompetitionSettlement::class)->returnToOrigin($actor,$competition,$reason),
                'revenue'=>app(TeamCompetitionSettlement::class)->distributeRevenue($actor,$competition,$reason),
            };
        } elseif ($operation === 'award') {
            $data = $request->validate(['allocation'=>['required','array'],'allocation.*'=>['required','array:mode,shares'],
                'allocation.*.mode'=>['required','in:team,players'],'allocation.*.shares'=>['sometimes','array'],
                'allocation.*.shares.*'=>['nullable','integer','min:0','max:9999999999999']]);
            $allocation = [];
            foreach ($data['allocation'] as $rank=>$choice) {
                $shares = [];
                if ($choice['mode'] === 'team' && collect($choice['shares'] ?? [])->contains(fn ($amount)=>(int) $amount > 0)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['allocation'=>'برای جایزه تیمی سهم شخصی وارد نکنید.']);
                }
                if ($choice['mode'] === 'players') {
                    foreach ($choice['shares'] ?? [] as $id=>$amount) {
                        if ((int) $amount > 0) {
                            $shares[$id] = (int) $amount;
                        }
                    }
                }
                $allocation[$rank] = ['mode'=>$choice['mode'],'shares'=>$shares];
            }
            app(TeamCompetitionAwardDistribution::class)->distribute($actor,$competition,$allocation);
        } elseif ($operation === 'draw') {
            app(TeamCompetitionDraw::class)->draw($actor,$competition);
        } elseif ($operation === 'advance') {
            app(TeamCompetitionCycle::class)->advance($actor,$competition);
        } else {
            app(TeamCompetitionAwardFunding::class)->fund($actor,$competition);
        }
        return AsyncFormResponse::success($request,redirect()->route('dashboard.teams.competitions.operations',[
            'competitionId'=>$competition->id,'theme'=>$input['theme'] ?? 'light'])->with('team_notice','عملیات با موفقیت ثبت شد.'));
    }

    private function page(Request $request,string $view,array $data)
    {
        return response()->view($view,$data)->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment')
            ->header('X-Async-Fragment',$request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
