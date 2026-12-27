<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\TeamCaptainPermission;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Rules\api\shebaValidation;
use App\Services\Team\Finance\TeamWalletLedger;
use App\Services\Team\Finance\TeamWalletWithdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Morilog\Jalali\Jalalian;

final class TeamWalletWithdrawalController extends Controller
{
    private function context(Request $request, string $publicId): array
    {
        abort_unless(config('teams.dashboard_enabled'), 404);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::forUser($actor)->authorize('accessDashboard', Team::class);
        $team = Team::query()->where('public_id', $publicId)->firstOrFail();
        Gate::forUser($actor)->authorize('view', $team);

        return [$actor, $team];
    }

    public function index(Request $request, string $publicId): Response
    {
        [$actor, $team] = $this->context($request, $publicId);
        $theme = $request->query('theme') === 'dark' ? 'dark' : 'light';
        $wallet = DB::table('team_wallets')->where('team_id', $team->id)->first(['available', 'reserved']);
        $available = (int) ($wallet->available ?? 0);
        $reserved = (int) ($wallet->reserved ?? 0);
        $min = config('teams.withdrawal_min');
        $max = config('teams.withdrawal_max');
        $daily = config('teams.withdrawal_daily_limit');
        $configured = is_int($min) && is_int($max) && is_int($daily) && $min >= 1
            && $max >= $min && $max <= TeamWalletLedger::MAX_AMOUNT && $daily >= 1;
        $canRequest = Gate::forUser($actor)->allows('hasCaptainCapability', [$team, TeamCaptainPermission::RequestWithdrawal]);
        $cards = [];
        if ($canRequest) {
            $owner = $team->owner;
            if ($owner && !$owner->trashed() && !$owner->inactive && !$owner->isFullyBlocked() && $owner->identified()) {
                foreach ($owner->cards()->where('status', 1)->orderBy('id')->get(['id', 'iban']) as $card) {
                    if (is_string($card->iban) && (new shebaValidation())->passes('iban', $card->iban)) {
                        $cards[] = ['id' => (string) $card->id, 'label' => 'شبای مالک •••• '.substr($card->iban, -4)];
                    }
                }
            }
        }
        $page = $request->query('page', '1');
        abort_unless(is_string($page) && preg_match('/\A[1-9][0-9]{0,5}\z/D', $page), 422);
        // Select only the public financial fields from the event payload.
        $history = DB::table('team_membership_events')->where('team_id', $team->id)
            ->where('event', 'wallet_withdraw_requested')->orderByDesc('id')
            ->paginate(20, ['id', 'created_at', DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.amount')) as amount")], 'page', (int) $page)
            ->appends(['theme' => $theme]);
        $ids = $history->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $events = $ids === [] ? collect() : DB::table('team_membership_events')
            ->where('team_id', $team->id)
            ->whereIn('event', ['wallet_withdraw_approved', 'wallet_withdraw_rejected', 'wallet_withdraw_settled'])
            ->whereIn(DB::raw("CAST(JSON_UNQUOTE(JSON_EXTRACT(details, '$.request_id')) AS UNSIGNED)"), $ids)
            ->orderBy('id')->get(['event', 'created_at', DB::raw("JSON_UNQUOTE(JSON_EXTRACT(details, '$.request_id')) as request_id")])
            ->groupBy('request_id');
        $history->through(function ($row) use ($events) {
            $row->status = 'pending';
            $row->timeline = [[
                'title' => 'ثبت درخواست و رزرو وجه',
                'date' => Jalalian::fromCarbon(Carbon::parse($row->created_at))->format('Y/m/d H:i'),
                'icon' => 'clock',
            ]];
            foreach ($events->get($row->id, collect()) as $event) {
                [$row->status, $title] = match ($event->event) {
                    'wallet_withdraw_approved' => ['approved', 'تأیید مدیریت'],
                    'wallet_withdraw_rejected' => ['rejected', 'رد درخواست و آزادسازی وجه'],
                    'wallet_withdraw_settled' => ['settled', 'ثبت تسویه بانکی'],
                };
                $row->timeline[] = ['title' => $title, 'date' => Jalalian::fromCarbon(Carbon::parse($event->created_at))->format('Y/m/d H:i'), 'icon' => 'clock'];
            }
            return $row;
        });
        $key = (string) Str::uuid();

        return response()->view('modern.teams.finance.wallet-withdrawals', compact(
            'team', 'theme', 'available', 'reserved', 'min', 'max', 'daily', 'configured', 'canRequest', 'cards', 'history', 'key'
        ))->header('Cache-Control', 'private, no-store')
            ->header('Vary', 'X-Async-Fragment')
            ->header('X-Async-Fragment', $request->header('X-Async-Fragment') === '1' ? '1' : '0');
    }

    public function store(Request $request, string $publicId, TeamWalletWithdrawal $withdrawal): RedirectResponse
    {
        [$actor, $team] = $this->context($request, $publicId);
        Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RequestWithdrawal]);
        $data = $request->validate([
            'card_id' => ['required', 'string', 'max:64'],
            'amount' => ['required', 'integer', 'between:1,999999999999999'],
            'key' => ['required', 'string', 'regex:/\A[a-z0-9][a-z0-9_-]{0,47}\z/D'],
            'confirmed' => ['accepted'],
        ]);
        // The domain service rechecks permissions, destination, amount and idempotency under locks.
        $withdrawal->request($actor, $team, $data['card_id'], (int) $data['amount'], $data['key']);

        return redirect()->route('dashboard.teams.finance.wallet.withdrawals', [
            'publicId' => $team->public_id, 'theme' => $request->input('theme') === 'dark' ? 'dark' : 'light',
        ])->with('team_withdrawal_notice', 'درخواست برداشت ثبت شد؛ مبلغ تا تعیین تکلیف رزرو می‌ماند.');
    }
}
