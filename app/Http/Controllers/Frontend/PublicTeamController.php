<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PublicTeamController extends Controller
{
    /** @return Builder<Team> */
    private function visible(): Builder
    {
        abort_unless(config('teams.public_enabled'), 404);

        return Team::query()->where('lifecycle_status', 'active')
            ->whereHas('game', fn ($query) => $query->where('teams_enabled', true)->where('publish', 1));
    }

    public function index(Request $request): Response
    {
        $query = $this->visible();
        $search = ($request->query('q') ?? '');
        $game = ($request->query('game') ?? '');
        abort_unless(is_string($search) && mb_strlen($search) <= 100 && is_string($game)
            && ($game === '' || preg_match('/^[1-9][0-9]{0,18}$/D', $game)), 404);
        $search = trim($search);
        if ($search !== '') {
            $query->where('name', 'like', '%'.addcslashes($search, '\\%_').'%');
        }
        if ($game !== '') {
            $query->where('game_id', $game);
        }
        $games = Game::query()->where('teams_enabled', true)->where('publish', 1)->orderBy('name')->get(['id', 'name', 'faName']);
        $teams = $query->with('game:id,name,faName')->orderBy('name')->orderBy('id')
            ->paginate(24, ['id', 'public_id', 'game_id', 'name', 'tagline', 'region', 'avatar_path', 'membership_mode'])->withQueryString();

        return response()->view('modern.teams.public.index', compact('teams', 'games', 'search', 'game'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $publicId): Response
    {
        $query = $this->visible();
        abort_unless(preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $publicId), 404);
        $team = $query->with('game:id,name,faName')->where('public_id', $publicId)
            ->firstOrFail(['id', 'public_id', 'game_id', 'owner_id', 'name', 'description', 'tagline', 'region', 'avatar_path', 'membership_mode']);
        // Explicit public projection: no contact, condition, audit, financial or transfer data.
        $members = DB::table('team_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.team_id', $team->id)->whereNull('u.deleted_at')->where('u.inactive', 0)
            ->orderBy('m.id')->paginate(30, ['u.username', 'm.user_id', 'm.captain_priority'], 'members_page')->withQueryString();
        $owner = DB::table('users')->where('id', $team->owner_id)->whereNull('deleted_at')->where('inactive', 0)->value('username');

        $posts = DB::table('team_posts')->where('team_id', $team->id)->whereNull('removed_at')
            ->orderByDesc('id')->paginate(20, ['body', 'created_at'], 'posts_page')->withQueryString();

        // Only the signed-in visitor's own unexpired request; never expose other requests.
        $membershipState = null;
        $visitor = $request->user();
        if ($visitor instanceof User && config('teams.dashboard_enabled') && Gate::forUser($visitor)->allows('accessDashboard', Team::class)) {
            if (Gate::forUser($visitor)->allows('viewDashboard', $team)) {
                $membershipState = 'member';
            } else {
                $pending = DB::table('team_membership_requests')->where('team_id', $team->id)
                    ->where('user_id', $visitor->id)->whereIn('status', ['pending', 'transfer_ready'])
                    ->where('expires_at', '>', now())->orderByDesc('id')->first(['kind', 'status']);
                $membershipState = $pending
                    ? ($pending->status === 'transfer_ready' ? 'transfer_ready' : ($pending->kind === 'invite' ? 'invited' : 'pending'))
                    : 'eligible';
            }
        }

        return response()->view('modern.teams.public.show', compact('team', 'members', 'owner', 'posts', 'membershipState'))
            ->header('Cache-Control', 'private, no-store');
    }
}
