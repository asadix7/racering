<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamUsernameService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamDashboardController extends Controller
{
    public function dissolve(Request $request, string $publicId, \App\Services\Team\TeamLifecycle $service): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        abort_unless(config('teams.dashboard_enabled'),404);
        $actor = $request->user();
        abort_unless($actor instanceof User,403);
        Gate::authorize('accessDashboard',Team::class);
        $team = Team::query()->where('public_id',$publicId)->where('owner_id',$actor->id)->firstOrFail();
        Gate::authorize('dissolve',$team);
        $data = $request->validate([
            'reason'=>['required','string','max:500'],
            'confirm_team'=>['required','string','in:'.$team->public_id],
            'consent'=>['accepted'],
            'theme'=>['nullable','in:light,dark'],
        ],[
            'reason.required'=>'دلیل انحلال الزامی است.',
            'confirm_team.in'=>'تأیید شناسه تیم معتبر نیست.',
            'consent.accepted'=>'آثار انحلال را تأیید کنید.',
        ]);
        $service->dissolveAsOwner($actor,$team,$data['reason']);
        return \App\Support\AsyncFormResponse::success($request,redirect()->route('dashboard.teams.index',[
            'team'=>$team->public_id,'theme'=>$data['theme'] ?? 'light',
        ])->with('team_notice','انحلال تیم ثبت شد. سوابق تیم حفظ شده‌اند.'));
    }

    public function index(Request $request, TeamUsernameService $usernames): Response
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        $selected = $request->query('team');
        if ($selected !== null) {
            abort_unless(is_string($selected) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $selected), 404);
        }
        $search = $request->query('q') ?? '';
        $sort = $request->query('sort','oldest');
        abort_unless(is_string($search) && mb_strlen($search)<=100 && in_array($sort,['oldest','newest','name'],true),404);
        $search = trim($search);
        $filter = function ($query) use ($search,$sort) {
            if ($search !== '') {
                $pattern = '%'.addcslashes($search,'\\\\%_').'%';
                $query->where(fn ($q)=>$q->where('name','like',$pattern)->orWhere('username','like',$pattern));
            }
            if ($sort === 'name') $query->orderBy('name');
            return $query->orderBy('id',$sort === 'newest' ? 'desc' : 'asc');
        };
        $filterService = app(\App\Services\Team\DashboardTeamFilters::class);
        $dashboardFilters = $filterService->parse($request);
        $ownedQuery = Team::query()->where('owner_id', $user->id)
            ->with('game:id,name,faName,teams_enabled,publish,gamePictures')->withCount('members');
        $joinedQuery = Team::query()->where('owner_id', '!=', $user->id)->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->with('game:id,name,faName,teams_enabled,publish,gamePictures')->withCount('members');
        $gameChoices = \App\Models\Game::query()->whereIn('id', Team::query()
            ->where(fn ($q) => $q->where('owner_id', $user->id)->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id)))
            ->select('game_id'))->orderBy('name')->get(['id','name','faName']);
        if ($dashboardFilters['game'] !== '') {
            $ownedQuery->where('game_id', $dashboardFilters['game']);
            $joinedQuery->where('game_id', $dashboardFilters['game']);
        }
        if ($dashboardFilters['role'] === 'owner') {
            $joinedQuery->whereRaw('1 = 0');
        } elseif ($dashboardFilters['role'] !== '') {
            $ownedQuery->whereRaw('1 = 0');
            $joinedQuery->whereExists(function ($q) use ($user, $dashboardFilters) {
                $q->selectRaw('1')->from('team_memberships')->whereColumn('team_id', 'teams.id')->where('user_id', $user->id);
                if ($dashboardFilters['role'] === 'captain') $q->whereBetween('captain_priority', [1,3]);
                else $q->whereNull('captain_priority');
            });
        }
        $owned = $filter($ownedQuery)->paginate(15, ['*'], 'owned_page')->withQueryString();
        $joined = $filter($joinedQuery)->paginate(15, ['*'], 'joined_page')->withQueryString();
        $overview = app(\App\Services\Team\TeamDashboardOverview::class)->read($user,$owned->getCollection()->concat($joined->getCollection()));
        $ownedTotal = Team::query()->where('owner_id',$user->id)->count();

        $team = null;
        $members = collect();
        $rosterTotal = 0;
        $selectedRole = null;
        $teamChoices = collect();
        if ($selected !== null) {
            $team = Team::query()->where('public_id', $selected)
                ->where(fn ($q) => $q->where('owner_id', $user->id)
                    ->orWhereHas('members', fn ($q) => $q->where('users.id', $user->id)))
                ->with('game:id,name,faName,teams_enabled,publish,gamePictures')->firstOrFail();
            Gate::authorize('viewDashboard', $team);
            $usernames->ensure($team);
            $membership = DB::table('team_memberships')->where('team_id', $team->id)
                ->where('user_id', $user->id)->first(['captain_priority']);
            $selectedRole = (int) $team->owner_id === (int) $user->id
                ? ($membership ? 'مالک و عضو' : 'مالک (بدون عضویت)')
                : ($membership?->captain_priority ? 'کاپیتان '.$membership->captain_priority : 'عضو');
            // Independent of search/pagination; only the current user's related teams.
            $teamChoices = Team::query()->where(fn ($q) => $q->where('owner_id', $user->id)
                ->orWhereHas('members', fn ($q) => $q->where('users.id', $user->id)))
                ->orderBy('name')->orderBy('id')->get(['id', 'public_id', 'name']);
            $members = DB::table('team_memberships')
                ->join('users', 'users.id', '=', 'team_memberships.user_id')
                ->where('team_memberships.team_id', $team->id)
                ->whereNull('users.deleted_at')
                ->select(['users.username', 'team_memberships.user_id', 'team_memberships.captain_priority']);
            $rosterTotal = (clone $members)->count();
            $members = $filterService->roster($members, $dashboardFilters, $team)->paginate(30, ['*'], 'members_page')->withQueryString();
        }

        $sporting = $team ? app(\App\Services\Competition\TeamSportingRead::class)->team($user,$team) : null;
        $teamTrend = $team ? app(\App\Services\Competition\TeamSportingRead::class)->teamTrend($user,$team) : [];
        $playerSporting = $team ? app(\App\Services\Competition\TeamSportingRead::class)->player($user,(int) $team->game_id) : null;
        $playerTrend = $team ? app(\App\Services\Competition\TeamSportingRead::class)->playerTrend($user,(int) $team->game_id) : [];
        $renewal = $team ? app(\App\Services\Team\Finance\MembershipRenewalView::class)->forMember($team, $user) : null;
        $dissolution = $team && (int) $team->owner_id === (int) $user->id
            && $team->lifecycle_status !== 'dissolved' && Gate::allows('dissolve',$team)
            ? app(\App\Services\Team\TeamDissolutionGuard::class)->preview($team) : null;
        $recommendations = $team === null && $search === '' && $dashboardFilters['game'] === '' && $dashboardFilters['role'] === ''
            ? app(\App\Services\Team\TeamRecommendations::class)->read($user, 3) : collect();
        $view = $request->header('X-Team-Fragment') === '1' ? 'modern.teams.content' : 'modern.teams.index';

        return response()->view($view, compact('recommendations','rosterTotal','dashboardFilters','gameChoices','selectedRole','teamChoices','overview','ownedTotal','search','sort','owned', 'joined', 'team', 'members', 'user', 'renewal', 'sporting', 'teamTrend', 'playerSporting', 'playerTrend', 'dissolution'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Team-Fragment, X-Async-Fragment')
            ->header('X-Async-Fragment', $view !== 'modern.teams.content' && $request->header('X-Async-Fragment') === '1' ? '1' : '0')
            ->header('X-Team-Fragment', $view === 'modern.teams.content' ? '1' : '0');
    }
}
