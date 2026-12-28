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

    public function index(Request $request, TeamCompetitionOperationsView $read)
    {
        $actor = $this->actor($request);
        $competitions = $read->competitions($actor)->orderByDesc('id')->paginate(15)->withQueryString();
        return $this->page($request,'modern.teams.competitions.index',compact('competitions'));
    }

    public function show(Request $request, int $competitionId, TeamCompetitionOperationsView $read)
    {
        $actor = $this->actor($request);
        $competition = $read->competitions($actor)->findOrFail($competitionId);
        $data = $read->detail($actor,$competition);
        return $this->page($request,'modern.teams.competitions.operations',['competition'=>$competition]+$data);
    }

    public function update(Request $request, int $competitionId, TeamCompetitionOperationsView $read)
    {
        $actor = $this->actor($request);
        abort_if($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK),403);
        $competition = $read->competitions($actor)->findOrFail($competitionId);
        $permissions = $read->permissions($actor,$competition);
        $input = $request->validate(['operation'=>['required','in:draw,advance,cancel,fund,award,return,revenue'],
            'consent'=>['accepted'],'theme'=>['nullable','in:light,dark']]);
        $operation = $input['operation'];
        abort_unless($permissions[$operation] ?? false,403);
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
