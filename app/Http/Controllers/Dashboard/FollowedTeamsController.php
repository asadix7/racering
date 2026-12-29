<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\TeamFollowService;
use App\Services\Team\TeamUsernameService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class FollowedTeamsController extends Controller
{
    public function index(Request $request, TeamFollowService $follows, TeamUsernameService $usernames): Response
    {
        abort_unless(config('teams.dashboard_enabled') && config('teams.public_enabled'), 404);
        $viewer = $request->user();
        abort_unless($viewer instanceof User, 403);
        Gate::forUser($viewer)->authorize('accessDashboard', Team::class);
        $search = $request->query('q', '');
        $game = $request->query('game', '');
        abort_unless(is_string($search) && mb_strlen($search) <= 100 && is_string($game)
            && ($game === '' || preg_match('/^[1-9][0-9]{0,18}$/D', $game)), 404);
        $search = trim($search);
        $query = $follows->followedTeams($viewer);
        $games = Game::query()->where('teams_enabled', true)->where('publish', 1)
            ->orderBy('name')->get(['id','name','faName']);
        if ($search !== '') {
            $pattern = '%'.addcslashes($search, '\\%_').'%';
            $query->where(fn ($match) => $match->where('name','like',$pattern)->orWhere('username','like',$pattern));
        }
        if ($game !== '') {
            $query->where('game_id',$game);
        }
        $columns = ['id','public_id','game_id','name','username','tagline','region','avatar_path','cover_path','membership_mode'];
        $query->with('game:id,name,faName,gamePictures')->orderBy('name')->orderBy('id');
        $teams = (clone $query)->paginate(24,$columns)->appends($request->only(['q','game','theme']));
        // Removing the final card on a later page still shows the previous valid page.
        if ($teams->currentPage() > $teams->lastPage()) {
            $teams = (clone $query)->paginate(24,$columns,'page',$teams->lastPage())->appends($request->only(['q','game','theme']));
        }
        $usernames->ensureMany($teams->getCollection());
        $annualFees = app(TeamMembershipTariff::class)->publicAmounts($teams->getCollection());
        $followStates = $follows->states($teams->getCollection(),$viewer);

        return response()->view('modern.teams.followed', compact('teams','games','search','game','annualFees','followStates'))
            ->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment')
            ->header('X-Async-Fragment',$request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
