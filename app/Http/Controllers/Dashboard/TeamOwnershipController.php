<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamOwnershipTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TeamOwnershipController extends Controller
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
        Gate::authorize('transferOwnership', $team);

        return $team;
    }

    private function assertParticipant(User $actor, int $id): void
    {
        abort_unless(DB::table('team_ownership_transfers')->where('id', $id)
            ->where(fn ($q) => $q->where('owner_id', $actor->id)->orWhere('recipient_id', $actor->id))->exists(), 404);
    }

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $team = null;
        $members = collect();
        $selected = $request->query('team');
        if ($selected !== null) {
            abort_unless(is_string($selected), 404);
            $team = $this->owned($actor, $selected);
            $members = $team->members()->where('users.id', '!=', $actor->id)
                ->where('users.inactive', 0)->whereNotNull('users.phone_verified_at')
                ->orderBy('users.username')->get(['users.id', 'users.username']);
        }
        // Never select phone numbers, OTP digests or the other participant's attempts.
        $pending = DB::table('team_ownership_transfers as tr')->join('teams as t', 't.id', '=', 'tr.team_id')
            ->join('users as o', 'o.id', '=', 'tr.owner_id')->join('users as n', 'n.id', '=', 'tr.recipient_id')
            ->where(fn ($q) => $q->where('tr.owner_id', $actor->id)->orWhere('tr.recipient_id', $actor->id))
            ->where('tr.status', 'pending')->where('tr.expires_at', '>', now())
            ->orderByDesc('tr.id')->select('tr.id', 't.name', 'tr.owner_id', 'tr.recipient_id',
                'o.username as owner_name', 'n.username as recipient_name', 'tr.owner_confirmed_at', 'tr.recipient_confirmed_at', 'tr.expires_at')
            ->selectRaw('CASE WHEN tr.owner_id = ? THEN tr.owner_attempts ELSE tr.recipient_attempts END as my_attempts', [$actor->id])
            ->paginate(20)->withQueryString();
        $verified = $actor->hasVerifiedPhone();

        return response()->view('modern.teams.ownership', compact('actor', 'team', 'members', 'pending', 'verified'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function issue(Request $request, TeamOwnershipTransfer $service): RedirectResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'team' => ['required', 'string', 'size:26'],
            'recipient_id' => ['required', 'integer', 'min:1'],
            'acknowledge' => ['accepted'],
        ]);
        $team = $this->owned($actor, $data['team']);
        $recipient = $team->members()->where('users.id', $data['recipient_id'])->firstOrFail();
        $service->issue($actor, $recipient, $team);

        return redirect()->route('dashboard.teams.ownership.index')->with('team_notice', 'کدهای مستقل برای هر دو طرف ارسال شدند.');
    }

    public function confirm(Request $request, TeamOwnershipTransfer $service): RedirectResponse
    {
        $actor = $this->actor($request);
        $validator = Validator::make($request->only(['transfer_id', 'code']), [
            'transfer_id' => ['required', 'integer', 'min:1'],
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('dashboard.teams.ownership.index')->withErrors($validator);
        }
        $data = $validator->validated();
        $id = (int) $data['transfer_id'];
        $this->assertParticipant($actor, $id);
        try {
            $service->confirm($actor, $id, $data['code']);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->route('dashboard.teams.ownership.index')->withErrors($exception->errors());
        }
        $completed = DB::table('team_ownership_transfers')->where('id', $id)->where('status', 'completed')->exists();

        return redirect()->route('dashboard.teams.ownership.index')->with('team_notice',
            $completed ? 'انتقال مالکیت تکمیل شد.' : 'تأیید شما ثبت شد؛ در انتظار تأیید طرف دیگر.');
    }

    public function reject(Request $request, TeamOwnershipTransfer $service): RedirectResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate(['transfer_id' => ['required', 'integer', 'min:1']]);
        $id = (int) $data['transfer_id'];
        $this->assertParticipant($actor, $id);
        $service->reject($actor, $id);

        return redirect()->route('dashboard.teams.ownership.index')->with('team_notice', 'درخواست انتقال مالکیت لغو شد.');
    }
}
