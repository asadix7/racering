<?php

namespace App\Http\Controllers\Dashboard;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TeamWriteController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        return $user;
    }

    public function create(Request $request): Response
    {
        $this->actor($request);
        Gate::authorize('create', Team::class);
        $games = Game::query()->where('teams_enabled', true)->where('publish', 1)
            ->orderBy('name')->get(['id', 'name', 'faName']);

        return response()->view('modern.teams.form', ['team' => null, 'games' => $games])
            ->header('Cache-Control', 'private, no-store');
    }

 
public function store(Request $request, TeamService $service): RedirectResponse
{
    $actor = $this->actor($request);
    Gate::authorize('create', Team::class);

    $data = $request->validate([
        'game_id' => ['required', 'integer', 'exists:games,id'],
        'first_member_username' => ['nullable', 'string', 'max:255'],
        'name' => ['required', 'string', 'max:255'],
        'description' => ['nullable', 'string', 'max:5000'],
    ]);

    $game = Game::query()->findOrFail($data['game_id']);

    $username = trim($data['first_member_username'] ?? '');

    if ($username !== '') {
        $member = User::query()
            ->where('username', $username)
            ->first();

        if (!$member) {
            throw ValidationException::withMessages([
                'first_member_username' =>
                    'کاربری با این نام کاربری یافت نشد.',
            ]);
        }

        if ($member->is($actor)) {
            throw ValidationException::withMessages([
                'first_member_username' =>
                    'برای انتخاب خودتان، این فیلد را خالی بگذارید.',
            ]);
        }

        if ($member->inactive || $member->isFullyBlocked()) {
            throw ValidationException::withMessages([
                'first_member_username' =>
                    'کاربر انتخاب‌شده امکان عضویت در تیم را ندارد.',
            ]);
        }

        $service->offerCreation($actor, $member, $game, [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()
            ->route('dashboard.teams.membership.index')
            ->with('team_notice', 'پیشنهاد ایجاد تیم برای عضو اول ارسال شد.');
    }

    $team = $service->create($actor, $game, [
        'name' => $data['name'],
        'description' => $data['description'] ?? null,
    ]);

    return redirect()->route('dashboard.teams.index', [
        'team' => $team->public_id,
    ]);
}


    public function edit(Request $request, string $publicId): Response
    {
        $actor = $this->actor($request);
        $team = $this->owned($actor, $publicId);
        Gate::authorize('update', $team);

        return response()->view('modern.teams.form', ['team' => $team, 'games' => collect()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, string $publicId, TeamService $service): RedirectResponse
    {
        $actor = $this->actor($request);
        $team = $this->owned($actor, $publicId);
        Gate::authorize('update', $team);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        $service->update($actor, $team, [
            'name' => $data['name'], 'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('dashboard.teams.index', ['team' => $team->public_id]);
    }

    private function owned(User $actor, string $publicId): Team
    {
        return Team::query()->where('public_id', $publicId)->where('owner_id', $actor->id)->firstOrFail();
    }
}
