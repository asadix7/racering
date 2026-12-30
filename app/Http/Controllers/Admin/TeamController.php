<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamLifecycle;
use App\Services\Team\TeamSettings;
use App\Services\Team\TeamUsernameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use App\Support\AsyncFormResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    private function actor(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('manageSettings', Team::class);

        return $actor;
    }

    public function index(Request $request): Response
    {
        $this->actor($request);
        $search = ($request->query('q') ?? '');
        $game = ($request->query('game') ?? '');
        $status = ($request->query('status') ?? '');
        abort_unless(is_string($search) && mb_strlen($search) <= 100
            && is_string($game) && ($game === '' || preg_match('/^[1-9][0-9]{0,18}$/D', $game))
            && in_array($status, ['', 'active', 'suspended', 'dissolved'], true), 404);
        $search = trim($search);
        $query = Team::query()->with('game:id,name,faName', 'owner:id,username')->withCount('members');
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '\\%_').'%')
                ->orWhere('username', $search)->orWhere('public_id', $search));
        }
        if ($game !== '') {
            $query->where('game_id', $game);
        }
        if ($status !== '') {
            $query->where('lifecycle_status', $status);
        }
        $teams = $query->orderByDesc('id')->paginate(30)->withQueryString();
        $games = Game::query()->orderBy('name')->get(['id', 'name', 'faName']);
        $counts = Team::query()->selectRaw('lifecycle_status, COUNT(*) as total')->groupBy('lifecycle_status')->pluck('total','lifecycle_status');
        $memberCount = DB::table('team_memberships')->count();

        return $this->page($request,'modern.teams.admin.index',compact('teams','games','search','game','status','counts','memberCount'));
    }

    public function show(Request $request, string $publicId, TeamUsernameService $usernames): Response
    {
        $this->actor($request);
        $team = Team::query()->with('game:id,name,faName', 'owner:id,username', 'creator:id,username')
            ->where('public_id', $publicId)->firstOrFail();
        $usernames->ensure($team);
        $members = DB::table('team_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.team_id', $team->id)->orderBy('m.id')
            ->paginate(30, ['u.username', 'm.user_id', 'm.captain_priority', 'm.may_publish'], 'members_page')->withQueryString();
        $history = DB::table('team_lifecycle_revisions as r')->join('users as u', 'u.id', '=', 'r.actor_id')
            ->where('r.team_id', $team->id)->orderByDesc('r.id')
            ->paginate(20, ['u.username', 'r.previous_status', 'r.new_status', 'r.reason', 'r.created_at'], 'history_page')->withQueryString();
        $membership = DB::table('team_membership_events as e')->join('users as u', 'u.id', '=', 'e.user_id')
            ->join('users as a', 'a.id', '=', 'e.actor_id')->where('e.team_id', $team->id)->orderByDesc('e.id')
            ->paginate(20, ['u.username', 'a.username as actor', 'e.event', 'e.created_at'], 'events_page')->withQueryString();

        $captains = DB::table('team_captain_revisions as r')->join('users as u', 'u.id', '=', 'r.actor_id')
            ->where('r.team_id', $team->id)->orderByDesc('r.id')
            ->paginate(20, ['u.username', 'r.old_values', 'r.new_values', 'r.created_at'], 'captains_page')->withQueryString();
        // Only audit metadata: never load phone digests, OTPs, attempts or private request details.
        $ownership = DB::table('team_ownership_transfers as t')->join('users as o', 'o.id', '=', 't.owner_id')
            ->join('users as n', 'n.id', '=', 't.recipient_id')
            ->where('t.team_id', $team->id)->orderByDesc('t.id')
            ->paginate(20, ['o.username as former_owner', 'n.username as recipient', 't.status', 't.created_at', 't.updated_at'], 'ownership_page')->withQueryString();

        $limits = app(TeamSettings::class)->forGame($team->game()->firstOrFail());
        $wallet = DB::table('team_wallets')->where('team_id',$team->id)->first(['available','reserved']);
        $clearance = [
            'available'=>(int) ($wallet->available ?? 0),
            'reserved'=>(int) ($wallet->reserved ?? 0),
            'reservations'=>DB::table('team_wallet_reservations')->where('team_id',$team->id)->where('status','reserved')->count(),
            'rosters'=>DB::table('team_roster_locks')->where('team_id',$team->id)->whereNull('released_at')->count(),
            'periods'=>DB::table('team_membership_periods as p')->join('team_memberships as m','m.id','=','p.membership_id')
                ->where('p.team_id',$team->id)->where('m.team_id',$team->id)->where('p.ends_at','>',now())->count(),
        ];
        return $this->page($request,'modern.teams.admin.show',compact('team','members','history','membership','captains','ownership','limits','clearance'));
    }

    public function lifecycle(Request $request, string $publicId, TeamLifecycle $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['action' => ['required', 'in:suspend,restore,dissolve'], 'reason' => ['required', 'string', 'max:2000'], 'acknowledge' => ['accepted']]);
        $team = Team::query()->where('public_id', $publicId)->firstOrFail();
        if ($data['action'] === 'suspend') {
            $service->suspend($actor, $team, $data['reason']);
        } elseif ($data['action'] === 'restore') {
            $service->restore($actor, $team, $data['reason']);
        } else {
            $request->validate(['confirm_team'=>['required','string','in:'.$team->public_id]]);
            $service->dissolve($actor,$team,$data['reason']);
        }

        return AsyncFormResponse::success($request,redirect()->route('admin.teams.show',$team->public_id)->with('team_notice','وضعیت تیم ثبت شد.'));
    }

    public function settings(Request $request, TeamSettings $service): Response
    {
        $this->actor($request);
        $gameId = ($request->query('game') ?? '');
        abort_unless(is_string($gameId) && ($gameId === '' || preg_match('/^[1-9][0-9]{0,18}$/D', $gameId)), 404);
        $games = Game::query()->orderBy('name')->get(['id', 'name', 'faName']);
        $game = $gameId === '' ? null : Game::query()->findOrFail($gameId);
        $defaults = $service->defaults();
        $overrides = $game ? $service->overridesForGame($game) : [];
        $effective = $game ? $service->forGame($game) : $defaults;
        $scope = $game ? 'teams.settings.game.'.$game->id : 'teams.settings.defaults';
        $history = DB::table('team_setting_revisions as r')->join('users as u', 'u.id', '=', 'r.actor_id')
            ->where('r.scope', $scope)->orderByDesc('r.id')
            ->paginate(20, ['u.username', 'r.old_values', 'r.new_values', 'r.created_at'])->withQueryString();
        $revision = $service->revision($game);

        return $this->page($request,'modern.teams.admin.settings',compact('games','game','defaults','overrides','effective','history','revision'));
    }

    public function saveSettings(Request $request, TeamSettings $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'game_id' => ['nullable', 'integer', 'min:1'],
            'revision' => ['required', 'integer', 'min:0'],
            'settings' => ['required', 'array:max_teams_created,max_members,renewal_grace_days,annual_fee_min,annual_fee_max,competition_refund_percentage'],
            'settings.max_teams_created' => ['nullable', 'integer', 'min:1'],
            'settings.max_members' => ['nullable', 'integer', 'min:1'],
            'settings.renewal_grace_days' => ['nullable', 'integer', 'min:1'],
            'settings.annual_fee_min' => ['nullable', 'integer', 'min:1'],
            'settings.annual_fee_max' => ['nullable', 'integer', 'min:1'],
            'settings.competition_refund_percentage' => ['sometimes', 'required', 'integer', 'between:0,100'],
        ]);
        $game = isset($data['game_id']) ? Game::query()->findOrFail($data['game_id']) : null;
        $changes = array_filter($data['settings'], fn ($value) => $value !== null && $value !== '');
        if ($game) {
            $service->setGameOverrides($actor, $game, $changes, (int) $data['revision']);
        } else {
            $service->updateDefaults($actor, $changes, (int) $data['revision']);
        }

        return AsyncFormResponse::success($request,redirect()->route('admin.teams.settings',$game ? ['game'=>$game->id] : [])->with('team_notice','تنظیمات ثبت شد.'));
    }
    private function page(Request $request,string $view,array $data): Response
    {
        return response()->view($view,$data)->header('Cache-Control','private, no-store')->header('Vary','X-Async-Fragment')
            ->header('X-Async-Fragment',$request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }
}
