<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TeamCaptainPermission;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamCaptainService;
use Illuminate\Http\RedirectResponse;
use App\Support\AsyncFormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TeamCaptainController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        return $actor;
    }

    private function owned(User $actor, string $publicId): Team
    {
        $team = Team::query()->where('public_id', $publicId)->where('owner_id', $actor->id)->firstOrFail();
        Gate::authorize('manageCaptains', $team);

        return $team;
    }

    public function index(Request $request, TeamCaptainService $service): Response
    {
        $actor = $this->actor($request);
        $id = $request->query('team');
        abort_unless(is_string($id), 404);
        $team = $this->owned($actor, $id);
        // Read revision first: if a concurrent mutation happens during the read,
        // submission will safely fail rather than overwrite newer assignments.
        $revision = $service->revision($team);
        $members = $team->members()->where('users.id', '!=', $team->owner_id)
            ->orderBy('users.username')->get(['users.id', 'users.username', 'users.inactive']);
        $slots = DB::table('team_memberships')->where('team_id', $team->id)
            ->whereNotNull('captain_priority')->get()->keyBy('captain_priority');
        $permissions = TeamCaptainPermission::cases();

        return response()->view('modern.teams.captains', compact('team', 'members', 'slots', 'revision', 'permissions'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function update(Request $request, TeamCaptainService $service): RedirectResponse|JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'team' => ['required', 'string', 'size:26'],
            'revision' => ['required', 'integer', 'min:0'],
            'slots' => ['required', 'array:1,2,3', 'size:3'],
            'slots.*' => ['required', 'array:user_id,permissions'],
            'slots.*.user_id' => ['present', 'nullable', 'integer', 'min:1'],
            'slots.*.permissions' => ['sometimes', 'array', 'list'],
            'slots.*.permissions.*' => ['required', 'string', Rule::enum(TeamCaptainPermission::class)],
        ]);
        $team = $this->owned($actor, $data['team']);
        $assignments = [];
        foreach ($data['slots'] as $priority => $slot) {
            if ($slot['user_id'] === null) {
                continue;
            }
            $assignments[] = [
                'user_id' => (int) $slot['user_id'],
                'priority' => (int) $priority,
                'permissions' => $slot['permissions'] ?? [],
            ];
        }
        $service->replace($actor, $team, $assignments, (int) $data['revision']);

        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.captains.index', ['team' => $team->public_id])
            ->with('team_notice', 'ترکیب کاپیتان‌ها ذخیره شد.'));
    }
}
