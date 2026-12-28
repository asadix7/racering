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
        $owned = Team::query()->where('owner_id', $user->id)
            ->with('game:id,name,faName,teams_enabled,publish')->withCount('members')
            ->orderBy('id')->paginate(15, ['*'], 'owned_page')->withQueryString();
        $joined = Team::query()->where('owner_id', '!=', $user->id)->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->with('game:id,name,faName,teams_enabled,publish')->withCount('members')
            ->orderBy('id')->paginate(15, ['*'], 'joined_page')->withQueryString();

        $team = null;
        $members = collect();
        if ($selected !== null) {
            $team = Team::query()->where('public_id', $selected)
                ->where(fn ($q) => $q->where('owner_id', $user->id)
                    ->orWhereHas('members', fn ($q) => $q->where('users.id', $user->id)))
                ->with('game:id,name,faName,teams_enabled,publish')->firstOrFail();
            Gate::authorize('viewDashboard', $team);
            $usernames->ensure($team);
            $members = DB::table('team_memberships')
                ->join('users', 'users.id', '=', 'team_memberships.user_id')
                ->where('team_memberships.team_id', $team->id)
                ->whereNull('users.deleted_at')
                ->orderBy('team_memberships.id')
                ->select(['users.username', 'team_memberships.user_id', 'team_memberships.captain_priority'])
                ->paginate(30, ['*'], 'members_page')->withQueryString();
        }

        $sporting = $team ? app(\App\Services\Competition\TeamSportingRead::class)->team($user,$team) : null;
        $teamTrend = $team ? app(\App\Services\Competition\TeamSportingRead::class)->teamTrend($user,$team) : [];
        $playerSporting = $team ? app(\App\Services\Competition\TeamSportingRead::class)->player($user,(int) $team->game_id) : null;
        $playerTrend = $team ? app(\App\Services\Competition\TeamSportingRead::class)->playerTrend($user,(int) $team->game_id) : [];
        $renewal = $team ? app(\App\Services\Team\Finance\MembershipRenewalView::class)->forMember($team, $user) : null;
        $dissolution = $team && (int) $team->owner_id === (int) $user->id
            && $team->lifecycle_status !== 'dissolved' && Gate::allows('dissolve',$team)
            ? app(\App\Services\Team\TeamDissolutionGuard::class)->preview($team) : null;
        $view = $request->header('X-Team-Fragment') === '1' ? 'modern.teams.content' : 'modern.teams.index';

        return response()->view($view, compact('owned', 'joined', 'team', 'members', 'user', 'renewal', 'sporting', 'teamTrend', 'playerSporting', 'playerTrend', 'dissolution'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Team-Fragment, X-Async-Fragment')
            ->header('X-Async-Fragment', $view !== 'modern.teams.content' && $request->header('X-Async-Fragment') === '1' ? '1' : '0')
            ->header('X-Team-Fragment', $view === 'modern.teams.content' ? '1' : '0');
    }
}
