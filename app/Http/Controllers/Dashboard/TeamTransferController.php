<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipTransfer;
use App\Services\Team\Finance\TeamMembershipTariff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TeamTransferController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('accessDashboard', Team::class);

        return $actor;
    }

    /** Resolve only the actor's consent or an open destination. Never trust a source team supplied by a browser. */
    private function destination(User $actor, ?string $publicId, ?int $consent): Team
    {
        $query = Team::query()->where('lifecycle_status', 'active')
            ->whereHas('game', fn ($q) => $q->where('teams_enabled', true)->where('publish', 1));
        if ($consent !== null) {
            $row = DB::table('team_membership_requests')->where('id', $consent)->where('user_id', $actor->id)
                ->where('status', 'transfer_ready')->where('expires_at', '>', now())->first();
            abort_unless($row instanceof \stdClass, 404);
            $query->where('id', $row->team_id);
            if ($publicId !== null) {
                $query->where('public_id', $publicId);
            }
        } else {
            abort_unless($publicId !== null && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $publicId), 404);
            $query->where('public_id', $publicId)->where('membership_mode', 'open');
        }

        return $query->firstOrFail();
    }

    private function source(User $actor, Team $target): Team
    {
        $id = DB::table('team_memberships')->where('user_id', $actor->id)->where('game_id', $target->game_id)->value('team_id');
        if ($id === null || (int) $id === (int) $target->id) {
            throw ValidationException::withMessages(['transfer' => 'عضویت قابل انتقال در این بازی وجود ندارد.']);
        }

        return Team::query()->findOrFail($id);
    }

    public function index(Request $request): Response|RedirectResponse
    {
        $actor = $this->actor($request);
        $target = null;
        $source = null;
        $consent = null;
        $data = $request->validate(['target' => ['nullable', 'string', 'size:26'], 'consent' => ['nullable', 'integer', 'min:1']]);
        if (isset($data['target']) || isset($data['consent'])) {
            $consent = isset($data['consent']) ? (int) $data['consent'] : null;
            $target = $this->destination($actor, $data['target'] ?? null, $consent);
            try {
                $source = $this->source($actor, $target);
            } catch (ValidationException $exception) {
                return redirect()->route('dashboard.teams.transfer.index')->withErrors($exception->errors());
            }
        }
        $pending = DB::table('team_membership_transfers as tr')
            ->join('teams as s', 's.id', '=', 'tr.source_team_id')->join('teams as t', 't.id', '=', 'tr.target_team_id')
            ->where('tr.user_id', $actor->id)->where('tr.status', 'pending')->where('tr.expires_at', '>', now())
            ->orderByDesc('tr.id')->first(['tr.id', 'tr.expires_at', 'tr.attempts', 's.name as source_name', 't.name as target_name']);
        // Advisory preview only; issue and confirm still enforce the locked domain guard.
        $lastMember = $source !== null && !DB::table('team_memberships')->where('team_id', $source->id)
            ->where('user_id', '!=', $actor->id)->exists();
        $verified = $actor->hasVerifiedPhone();
        $quote = $target ? app(TeamMembershipTariff::class)->quote($target) : null;
        $walletBalance = max(0, (int) $actor->wallet);
        // Persist only the exact consented quote and challenge ID, never the OTP.
        $binding = $request->session()->get('team_paid_transfer');
        $pendingQuote = $pending && is_array($binding) && ($binding['id'] ?? null) === (int) $pending->id
            && ($binding['user'] ?? null) === (int) $actor->id ? $binding['quote'] : null;

        return response()->view('modern.teams.transfer', compact('target', 'source', 'consent', 'pending', 'verified', 'quote', 'walletBalance', 'pendingQuote', 'lastMember'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function issue(Request $request, TeamMembershipTransfer $service): RedirectResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'target' => ['nullable', 'string', 'size:26', 'required_without:consent'],
            'consent' => ['nullable', 'integer', 'min:1'],
            'acknowledge' => ['accepted'],
            'revision' => ['required_with:amount', 'nullable', 'integer', 'min:1'],
            'amount' => ['required_with:revision', 'nullable', 'integer', 'between:1,9999999999999'],
        ]);
        $consent = isset($data['consent']) ? (int) $data['consent'] : null;
        $target = $this->destination($actor, $data['target'] ?? null, $consent);
        $source = $this->source($actor, $target);
        if (isset($data['amount'], $data['revision'])) {
            $request->validate(['confirm_payment'=>['accepted']]);
            $quote = ['revision_id'=>(int) $data['revision'], 'amount'=>(int) $data['amount']];
            if ((int) $actor->wallet < $quote['amount']) {
                throw ValidationException::withMessages(['amount'=>'موجودی کیف پول کافی نیست.']);
            }
            $id = $service->issuePaid($actor, $source, $target, $quote['revision_id'], $quote['amount'], $consent);
            $request->session()->put('team_paid_transfer', ['id'=>$id, 'user'=>(int) $actor->id, 'quote'=>$quote]);
        } else {
            $service->issue($actor, $source, $target, $consent);
            $request->session()->forget('team_paid_transfer');
        }

        return redirect()->route('dashboard.teams.transfer.index')->with('team_notice', 'کد تأیید به شماره تأییدشده شما ارسال شد.');
    }

    public function confirm(Request $request, TeamMembershipTransfer $service): RedirectResponse
    {
        $actor = $this->actor($request);
        $validator = \Illuminate\Support\Facades\Validator::make($request->only(['transfer_id', 'code', 'confirm_payment']), [
            'transfer_id' => ['required', 'integer', 'min:1'],
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
            'confirm_payment' => ['sometimes', 'accepted'],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('dashboard.teams.transfer.index')->withErrors($validator);
        }
        $data = $validator->validated();
        abort_unless(DB::table('team_membership_transfers')->where('id', $data['transfer_id'])->where('user_id', $actor->id)->exists(), 404);
        try {
            $binding = $request->session()->get('team_paid_transfer');
            if (is_array($binding) && ($binding['id'] ?? null) === (int) $data['transfer_id']
                && ($binding['user'] ?? null) === (int) $actor->id) {
                if (!isset($data['confirm_payment'])) {
                    throw ValidationException::withMessages(['confirm_payment'=>'پرداخت تعرفه مقصد را تأیید کنید.']);
                }
                $quote = $binding['quote'];
                $service->confirmPaid($actor, (int) $data['transfer_id'], $data['code'], $quote['revision_id'], $quote['amount']);
                $request->session()->forget('team_paid_transfer');
            } else {
                $service->confirm($actor, (int) $data['transfer_id'], $data['code']);
            }
        } catch (ValidationException $exception) {
            // Never flash a submitted OTP to the session on failed confirmation.
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->route('dashboard.teams.transfer.index')->withErrors($exception->errors());
        }

        return redirect()->route('dashboard.teams.index')->with('team_notice', 'انتقال عضویت انجام شد.');
    }
}
