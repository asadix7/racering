<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Competition\Competition;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use App\Services\Competition\TeamCompetitionAwardDistribution;
use App\Services\Competition\TeamCompetitionAwardFunding;
use App\Services\Competition\TeamCompetitionCancellation;
use App\Services\Competition\TeamCompetitionPayment;
use App\Services\Competition\TeamCompetitionRegistration;
use App\Services\Competition\TeamCompetitionSettlement;
use App\Services\Team\Finance\TeamMembershipPeriod;
use App\Services\Team\Finance\TeamMembershipTariff;
use App\Services\Team\Finance\TeamWalletWithdrawal;
use App\Services\Team\TeamMembershipService;
use App\Services\Team\TeamLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use App\Support\AsyncFormResponse;
use App\Services\Team\Finance\TeamWalletLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TeamFinanceController extends Controller
{
    private function actor(Request $request): User
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        return $actor;
    }

    private function team(string $publicId): Team
    {
        return Team::query()->where('public_id', $publicId)->firstOrFail();
    }

    public function wallet(Request $request, string $publicId): JsonResponse
    {
        $actor = $this->actor($request);
        $team = $this->team($publicId);
        Gate::forUser($actor)->authorize('view', $team);
        $wallet = DB::table('team_wallets')->where('team_id', $team->id)->first(['available', 'reserved']);
        $entries = DB::table('team_wallet_entries')->where('team_id', $team->id)->orderByDesc('id')
            ->paginate(25, ['id', 'kind', 'amount', 'available_delta', 'reserved_delta', 'reference', 'created_at']);
        return response()->json(['available' => (int) ($wallet->available ?? 0),
            'reserved' => (int) ($wallet->reserved ?? 0), 'entries' => $entries])->header('Cache-Control', 'private, no-store');
    }

    public function membership(Request $request, string $publicId, string $operation): JsonResponse|RedirectResponse
    {
        $actor = $this->actor($request);
        $team = $this->team($publicId);
        $service = app(TeamMembershipService::class);
        $periods = app(TeamMembershipPeriod::class);
        if ($operation === 'tariff') {
            Gate::forUser($actor)->authorize('update', $team);
            $data = $request->validate([
                'amount' => ['required', 'integer', 'min:0', 'max:'.TeamWalletLedger::MAX_AMOUNT],
                'revision' => ['required', 'integer', 'min:0'],
            ]);
            $quote = app(TeamMembershipTariff::class)->configure($actor, $team, (int) $data['amount'], (int) $data['revision']);
            // Existing JSON callers retain the original revision/amount contract.
            if ($request->expectsJson() && $request->header('X-Async-Form') !== '1') {
                return response()->json($quote)->header('Cache-Control', 'private, no-store');
            }
            return AsyncFormResponse::success($request,
                redirect()->route('dashboard.teams.membership.index', ['team'=>$team->public_id])
                    ->with('team_notice', 'تعرفه سالانه عضویت ذخیره شد.'));
        }
        if ($operation === 'refund') {
            $data = $request->validate(['period_id' => ['required', 'integer', 'min:1'],
                'amount' => ['required', 'integer', 'between:1,9999999999999'], 'reason' => ['required', 'string', 'max:500']]);
            if (!$request->expectsJson() || $request->header('X-Async-Form') === '1') {
                $request->validate(['confirm_refund'=>['accepted']]);
            }
            abort_unless($actor->isSuperAdmin() || (int) $team->owner_id === (int) $actor->id, 403);
            $periods->refund($actor, $team, (int) $data['period_id'], (int) $data['amount'], $data['reason']);
            if ($request->expectsJson() && $request->header('X-Async-Form') !== '1') {
                return response()->json(['ok'=>true])->header('Cache-Control','private, no-store');
            }
            return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index',['team'=>$team->public_id])
                ->with('team_notice','بازپرداخت به کیف پول پرداخت‌کننده ثبت شد.'));
        }
        if ($operation === 'approve') {
            $data = $request->validate(['request_id' => ['required', 'integer', 'min:1']]);
            abort_unless(DB::table('team_membership_requests')->where('team_id', $team->id)->where('id', $data['request_id'])->exists(), 404);
            $service->approvePaidRequest($actor, (int) $data['request_id']);
            $transferReady = DB::table('team_membership_requests')->where('id',$data['request_id'])->where('status','transfer_ready')->exists();
            if ($request->expectsJson() && $request->header('X-Async-Form') !== '1') {
                return response()->json(['ok' => true])->header('Cache-Control', 'private, no-store');
            }
            return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index', ['team'=>$team->public_id])
                ->with('team_notice', $transferReady ? 'درخواست برای انتقال تأیید شد؛ هنوز وجهی دریافت نشده است.' : 'درخواست برای پرداخت تأیید شد؛ هنوز وجهی دریافت نشده است.'));
        }
        abort_unless(in_array($operation, ['join', 'renew', 'accept'], true), 404);
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'], 'amount' => ['required', 'integer', 'between:1,9999999999999'],
            'key' => ['required', 'string', 'regex:/\A[a-z0-9][a-z0-9_-]{0,47}\z/D'],
            'previous' => ['required_if:operation,renew', 'nullable', 'integer', 'min:0'],
            'request_id' => ['nullable', 'integer', 'min:1'],
        ]);
        if (!$request->expectsJson() || $request->header('X-Async-Form') === '1') {
            $request->validate(['confirm_payment'=>['accepted']]);
        }
        $revision = (int) $data['revision'];
        $amount = (int) $data['amount'];
        if ($operation === 'join') {
            $service->joinPaid($actor, $team, $revision, $amount, $data['key']);
        } elseif ($operation === 'renew') {
            $request->validate(['previous' => ['required', 'integer', 'min:0']]);
            abort_unless(DB::table('team_memberships')->where('team_id',$team->id)->where('user_id',$actor->id)->exists(), 403);
            $periods->purchase($actor, $team, $revision, $amount, (int) $data['previous'], $data['key']);
        } else {
            $request->validate(['request_id' => ['required', 'integer', 'min:1']]);
            abort_unless(DB::table('team_membership_requests')->where('team_id', $team->id)->where('id', $data['request_id'])->exists(), 404);
            $service->acceptPaidRequest($actor, (int) $data['request_id'], $revision, $amount, $data['key']);
        }
        if ($request->expectsJson() && $request->header('X-Async-Form') !== '1') {
            return response()->json(['ok' => true])->header('Cache-Control', 'private, no-store');
        }
        return AsyncFormResponse::success($request, redirect()->route('dashboard.teams.membership.index', ['team'=>$team->public_id])
            ->with('team_notice', $operation === 'renew' ? 'پرداخت تمدید عضویت با موفقیت ثبت شد.' : 'پرداخت و ثبت عضویت با موفقیت انجام شد.'));
    }

    public function withdrawal(Request $request, string $publicId, string $operation): JsonResponse
    {
        $actor = $this->actor($request);
        $team = $this->team($publicId);
        $service = app(TeamWalletWithdrawal::class);
        if ($operation === 'request') {
            $data = $request->validate(['card_id' => ['required', 'string', 'max:64'],
                'amount' => ['required', 'integer', 'between:1,999999999999999'],
                'key' => ['required', 'string', 'regex:/\A[a-z0-9][a-z0-9_-]{0,47}\z/D']]);
            $event = $service->request($actor, $team, $data['card_id'], (int) $data['amount'], $data['key']);
        } else {
            abort_unless($actor->isSuperAdmin(), 403);
            $data = $request->validate(['request_id' => ['required', 'integer', 'min:1']]);
            $id = (int) $data['request_id'];
            $event = match ($operation) {
                'approve' => $service->approve($actor, $team, $id),
                'reject' => $service->reject($actor, $team, $id),
                'settle' => $service->settle($actor, $team, $id, $request->validate(['bank_reference' => ['required', 'string', 'max:100']])['bank_reference']),
                default => abort(404),
            };
        }
        // Never expose account identifiers, hashes or internal audit payloads.
        return response()->json(['ok' => true, 'event_id' => (int) $event->id]);
    }

    public function competition(Request $request, int $competitionId, string $operation): JsonResponse
    {
        $actor = $this->actor($request);
        $competition = Competition::query()->where('is_team', 1)->findOrFail($competitionId);
        if ($operation === 'register') {
            $data = $request->validate([
                'team' => ['required', 'string', 'max:64'], 'source' => ['required', 'in:free,personal,team'],
                'starters' => ['required', 'array', 'list', 'max:65535'], 'starters.*' => ['required', 'integer', 'min:1', 'distinct'],
                'reserves' => ['present', 'array', 'list', 'max:65535'], 'reserves.*' => ['required', 'integer', 'min:1', 'distinct'],
                'amount' => ['required', 'integer', 'between:0,9999999999999'], 'percentage' => ['required', 'integer', 'between:0,100'],
            ]);
            $team = $this->team($data['team']);
            $service = app(TeamCompetitionRegistration::class);
            $args = [$actor, $team, $competition, array_map('intval', $data['starters']), array_map('intval', $data['reserves'])];
            $participant = match ($data['source']) {
                'free' => $service->register(...$args),
                'personal' => $service->registerPaid(...array_merge($args, [(int) $data['amount'], (int) $data['percentage']])),
                'team' => $service->registerTeamFunded(...array_merge($args, [(int) $data['amount'], (int) $data['percentage']])),
            };
            return response()->json(['participant_id' => $participant->id], 201);
        }
        if ($operation === 'withdraw') {
            $data = $request->validate(['participant_id' => ['required', 'uuid']]);
            $participant = Participant::query()->where('competition_id', $competition->id)->findOrFail($data['participant_id']);
            return response()->json(['refunded' => app(TeamCompetitionPayment::class)->withdraw($actor, $participant)]);
        }
        if ($operation === 'fund-awards') {
            $fund = app(TeamCompetitionAwardFunding::class)->fund($actor, $competition);
            return response()->json(['amount' => (int) $fund->amount]);
        }
        if ($operation === 'award') {
            $data = $request->validate(['allocation' => ['required', 'array', 'max:65535'],
                'allocation.*.mode' => ['required', 'in:team,players'], 'allocation.*.shares' => ['sometimes', 'array', 'max:65535'],
                'allocation.*.shares.*' => ['required', 'integer', 'between:1,9999999999999']]);
            $allocation = $data['allocation'];
            foreach ($allocation as &$choice) {
                if (isset($choice['shares'])) {
                    $choice['shares'] = array_map('intval', $choice['shares']);
                }
            }
            unset($choice);
            return response()->json(app(TeamCompetitionAwardDistribution::class)->distribute($actor, $competition, $allocation));
        }
        abort_unless(in_array($operation, ['cancel', 'settle', 'settle-revenue'], true), 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:2000']])['reason'];
        if ($operation === 'settle-revenue') {
            return response()->json(app(TeamCompetitionSettlement::class)->distributeRevenue($actor, $competition, $reason));
        }
        return response()->json($operation === 'cancel'
            ? app(TeamCompetitionCancellation::class)->cancel($actor, $competition, $reason)
            : app(TeamCompetitionSettlement::class)->returnToOrigin($actor, $competition, $reason));
    }

    public function gatewayQuote(Request $request, int $competitionId): JsonResponse
    {
        $actor = $this->actor($request);
        $data = $request->validate([
            'team' => ['required', 'string', 'max:64'],
            'starters' => ['required', 'array', 'list', 'max:65535'], 'starters.*' => ['required', 'integer', 'min:1', 'distinct'],
            'reserves' => ['present', 'array', 'list', 'max:65535'], 'reserves.*' => ['required', 'integer', 'min:1', 'distinct'],
            'amount' => ['required', 'integer', 'between:1,9999999999999'], 'percentage' => ['required', 'integer', 'between:0,100'],
        ]);
        return response()->json(app(\App\Services\Competition\TeamCompetitionGateway::class)->quote(
            $actor, $this->team($data['team']), Competition::query()->where('is_team', 1)->findOrFail($competitionId),
            array_map('intval', $data['starters']), array_map('intval', $data['reserves']), (int) $data['amount'], (int) $data['percentage']));
    }

    public function gatewayPay(Request $request, string $intentId): mixed
    {
        return app(\App\Services\Competition\TeamCompetitionGateway::class)->pay($this->actor($request), $intentId);
    }

    public function gatewayComplete(Request $request, string $intentId): JsonResponse
    {
        return response()->json(app(\App\Services\Competition\TeamCompetitionGateway::class)->complete($this->actor($request), $intentId));
    }

    public function dissolve(Request $request, string $publicId): JsonResponse
    {
        $actor = $this->actor($request);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        app(TeamLifecycle::class)->dissolve($actor, $this->team($publicId), $reason);
        return response()->json(['ok' => true]);
    }
}
