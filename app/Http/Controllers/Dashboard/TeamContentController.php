<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TeamCaptainPermission;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamContent;
use Illuminate\Http\RedirectResponse;
use App\Support\AsyncFormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TeamContentController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        return $actor;
    }

    private function team(string $publicId): Team
    {
        return Team::query()->where('public_id', $publicId)->where('lifecycle_status', 'active')
            ->whereHas('game', fn ($q) => $q->where('teams_enabled', true)->where('publish', 1))->firstOrFail();
    }

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $id = $request->query('team');
        if ($id === null) {
            // The standalone content route is a read-only, permission-scoped team picker.
            $teams = Team::query()->where('lifecycle_status', 'active')
                ->whereHas('game', fn ($q) => $q->where('teams_enabled', true)->where('publish', 1))
                ->where(fn ($q) => $q->where('owner_id', $actor->id)
                    ->orWhereHas('members', fn ($members) => $members->where('users.id', $actor->id)))
                ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

            return response()->view('modern.teams.content-manage', compact('teams'))
                ->header('Cache-Control', 'private, no-store')
                ->header('Vary', 'X-Async-Fragment')
                ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
        }
        abort_unless(is_string($id), 404);
        $team = $this->team($id);
        Gate::authorize('viewDashboard', $team);
        $canPublish = Gate::allows('publishContent', $team);
        $canManage = Gate::allows('hasCaptainCapability', [$team, TeamCaptainPermission::ManageContent]);
        $canGrant = Gate::allows('update', $team);
        $members = $canGrant ? DB::table('team_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.team_id', $team->id)->where('m.user_id', '!=', $team->owner_id)
            ->whereNull('m.captain_priority')->whereNull('u.deleted_at')->where('u.inactive', 0)
            ->orderBy('m.id')->paginate(30, ['m.user_id', 'm.may_publish', 'u.username'], 'members_page')->withQueryString() : null;
        $posts = DB::table('team_posts')->where('team_id', $team->id)->whereNull('removed_at')
            ->orderByDesc('id')->paginate(20, ['id', 'body', 'created_at'], 'posts_page')->withQueryString();

        return response()->view('modern.teams.content-manage', compact('team', 'canPublish', 'canManage', 'canGrant', 'members', 'posts'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function publish(Request $request, TeamContent $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26'], 'body' => ['required', 'string', 'max:5000']]);
        $team = $this->team($data['team']);
        $service->publish($actor, $team, $data['body']);

        return AsyncFormResponse::success($request, $this->backToTeam($team));
    }

    public function remove(Request $request, TeamContent $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26'], 'post_id' => ['required', 'integer', 'min:1'], 'acknowledge' => ['accepted']]);
        $team = $this->team($data['team']);
        $service->remove($actor, $team, (int) $data['post_id']);

        return AsyncFormResponse::success($request, $this->backToTeam($team));
    }

    public function grant(Request $request, TeamContent $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['team' => ['required', 'string', 'size:26'], 'member_id' => ['required', 'integer', 'min:1'], 'allow' => ['required', 'boolean']]);
        $team = $this->team($data['team']);
        $service->grant($actor, $team, (int) $data['member_id'], (bool) $data['allow']);

        return AsyncFormResponse::success($request, $this->backToTeam($team));
    }

    private function backToTeam(Team $team): RedirectResponse
    {
        return redirect()->route('dashboard.teams.content.index', ['team' => $team->public_id])->with('team_notice', 'عملیات ثبت شد.');
    }
}
