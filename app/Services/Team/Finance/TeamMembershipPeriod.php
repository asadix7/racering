<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Team\TeamRealtime;
use App\Services\Team\TeamSettings;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Internal test-only annual entitlement paid from the member's cash wallet. */
final class TeamMembershipPeriod
{
    // Legacy wallet_transactions.amount is decimal(15,2).
    private const MAX_AMOUNT = 9_999_999_999_999;

    public function __construct(
        private TeamSettings $settings,
        private TeamMembershipTariff $tariffs,
        private TeamWalletLedger $ledger,
    ) {
    }

    /**
     * Explicit consent to a current quote and previous period. No public route.
     * A legacy free member may explicitly buy a first paid period, but is never
     * charged automatically. Replay-only calls cannot create a new purchase.
     */
    public function purchase(User $member, Team $team, mixed $revision, mixed $amount,
        mixed $previous, mixed $key, bool $replayOnly = false): object
    {
        if (!app()->environment('testing') || !$member->exists || !$team->exists) {
            throw new AuthorizationException();
        }
        if (!is_int($revision) || $revision < 1 || !is_int($amount) || $amount < 1 || $amount > self::MAX_AMOUNT
            || !is_int($previous) || $previous < 0 || !is_string($key)
            || !preg_match('/\A[a-z0-9][a-z0-9_-]{0,47}\z/D', $key)) {
            $this->fail('اطلاعات تأیید پرداخت یا نسخه تعرفه معتبر نیست.');
        }

        return DB::transaction(function () use ($member, $team, $revision, $amount, $previous, $key, $replayOnly): object {
            $context = $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $game = $context['game'];
            $member = User::query()->lockForUpdate()->findOrFail($member->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if ($member->inactive || $member->isFullyBlocked() || !$team->isActive()
                || !$game->teams_enabled || !$game->publish || (int) $team->game_id !== (int) $game->id) {
                throw new AuthorizationException();
            }
            $membership = DB::table('team_memberships')->where('team_id', $team->id)
                ->where('game_id', $game->id)->where('user_id', $member->id)->lockForUpdate()->first();
            if (!$membership) {
                throw new AuthorizationException();
            }

            $existing = DB::table('team_membership_periods')->where('team_id', $team->id)
                ->where('user_id', $member->id)->where('operation_key', $key)->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->membership_id !== (int) $membership->id
                    || (int) $existing->tariff_revision_id !== $revision
                    || (int) $existing->amount !== $amount || (int) $existing->previous_period_id !== $previous
                    || $existing->operation_key !== $key) {
                    $this->fail('شناسه پرداخت قبلاً با اطلاعات متفاوت ثبت شده است.');
                }
                $this->assertRecorded($member, $team, $existing);

                return $existing;
            }
            if ($replayOnly) {
                $this->fail('عضویت قبلاً ایجاد شده است.');
            }

            $last = DB::table('team_membership_periods')->where('membership_id', $membership->id)
                ->orderByDesc('id')->lockForUpdate()->first();
            if ((int) ($last?->id ?? 0) !== $previous) {
                $this->fail('دوره عضویت تغییر کرده است. اطلاعات را دوباره دریافت کنید.');
            }
            $quote = $this->tariffs->lockedQuote($team);
            if ($quote !== ['revision_id' => $revision, 'amount' => $amount]) {
                $this->fail('تعرفه تغییر کرده است. مبلغ جدید باید تأیید شود.');
            }

            $now = CarbonImmutable::parse(now()->toDateTimeString());
            $starts = $now;
            if ($last) {
                $this->assertRecorded($member, $team, $last);
                $lastStart = CarbonImmutable::parse($last->starts_at);
                $lastEnd = CarbonImmutable::parse($last->ends_at);
                // One future period at most. Grace renewal starts on payment.
                // The configurable deadline is exclusive.
                $freeTransition = app(TeamMembershipValidity::class)->converted($team, $last);
                if ($now->lt($lastStart) || (!$freeTransition && $now->gte($lastEnd->addDays($context['settings']['renewal_grace_days'])))) {
                    $this->fail('تمدید این دوره در حال حاضر در دسترس نیست.');
                }
                $starts = $now->gt($lastEnd) ? $now : $lastEnd;
            }
            $ends = $starts->addYearNoOverflow();
            $balance = filter_var($member->wallet, FILTER_VALIDATE_INT);
            if ($balance === false || $balance < $amount) {
                $this->fail('موجودی کیف پول شخصی کافی نیست.');
            }

            $reference = $this->reference((int) $membership->id, $key);
            // The ledger's replay feature is not proof of a matching personal debit.
            // A pre-existing credit without this period must fail closed.
            if (DB::table('team_wallet_entries')->where('team_id', $team->id)
                ->where('operation_key', $reference)->lockForUpdate()->first(['id'])) {
                $this->fail('سابقه پرداخت ناسازگار است.');
            }
            $member->wallet = $balance - $amount;
            $member->saveQuietly();
            $debit = WalletTransaction::create([
                'user_id' => $member->id, 'amount' => $amount, 'type' => WalletTransaction::DEBIT,
                'description' => 'پرداخت حق عضویت سالانه تیم',
                'transactionable_id' => $team->id, 'transactionable_type' => morphName($team),
                'data' => json_encode(['walletBalance' => $member->wallet,
                    'team_membership_id' => (int) $membership->id, 'operation_key' => $key], JSON_THROW_ON_ERROR),
            ]);
            $credit = $this->ledger->credit($team, $member, $amount, PaymentOrigin::personal((int) $member->id),
                $reference, $reference);
            $id = DB::table('team_membership_periods')->insertGetId([
                'membership_id' => $membership->id, 'team_id' => $team->id, 'user_id' => $member->id,
                'tariff_revision_id' => $revision, 'previous_period_id' => $previous,
                'amount' => $amount, 'debit_id' => $debit->id, 'credit_id' => $credit->id, 'operation_key' => $key,
                'starts_at' => $starts->toDateTimeString(), 'ends_at' => $ends->toDateTimeString(), 'created_at' => now(),
            ]);
            app(TeamMembershipNotifications::class)->purchased($member, $team, $amount, $ends->toDateTimeString(), $last !== null);
            app(TeamRealtime::class)->usersChanged([(int) $member->id, (int) $team->owner_id]);

            return DB::table('team_membership_periods')->where('id', $id)->first();
        }, 3);
    }

    /** Exceptional full or partial refund only after departure; immutable term stays intact. */
    public function refund(User $actor, Team $team, int $periodId, mixed $amount, string $reason): object
    {
        if (!app()->environment('testing') || !$actor->exists || !$team->exists) {
            throw new AuthorizationException();
        }
        $reason = trim($reason);
        if (!is_int($amount) || $amount < 1 || $amount > self::MAX_AMOUNT || $reason === '' || mb_strlen($reason) > 500) {
            $this->fail('مبلغ یا علت استرداد معتبر نیست.');
        }

        return DB::transaction(function () use ($actor, $team, $periodId, $amount, $reason): object {
            $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $preview = DB::table('team_membership_periods')->where('team_id', $team->id)->find($periodId);
            if (!$preview) {
                $this->fail('دوره عضویت یافت نشد.');
            }
            $users = User::withTrashed()->whereIn('id', [$actor->id, $preview->user_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actor->id);
            $payer = $users->get($preview->user_id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            if (!$actor || $actor->trashed() || $actor->inactive || $actor->isFullyBlocked()
                || (!$actor->isSuperAdmin() && (int) $actor->id !== (int) $team->owner_id)) {
                throw new AuthorizationException();
            }
            $period = DB::table('team_membership_periods')->where('team_id', $team->id)->lockForUpdate()->find($periodId);
            if (!$payer || !$period || (int) $period->user_id !== (int) $payer->id || $amount > (int) $period->amount) {
                $this->fail('استرداد دوره معتبر نیست.');
            }
            $this->assertRecorded($payer, $team, $period);
            $key = 'membership-refund:'.$periodId;
            $existing = DB::table('team_wallet_entries')->where('team_id', $team->id)->where('operation_key', $key)->lockForUpdate()->first();
            $events = DB::table('team_membership_events')->where('team_id', $team->id)
                ->where('user_id', $payer->id)->where('event', 'membership_refunded')
                ->where('details->period_id', $periodId);
            $event = $events->lockForUpdate()->first();
            if ($existing || $event) {
                $details = $event ? json_decode($event->details, true, 512, JSON_THROW_ON_ERROR) : [];
                $credit = isset($details['credit_id']) ? WalletTransaction::query()->lockForUpdate()->find($details['credit_id']) : null;
                if (!$existing || !$event || !$credit || (int) $event->actor_id !== (int) $actor->id
                    || ($details['reason'] ?? null) !== $reason || ($details['amount'] ?? null) !== $amount
                    || ($details['ledger_id'] ?? null) !== (int) $existing->id || $existing->kind !== 'debit'
                    || $existing->reference !== $key || (int) $existing->amount !== $amount
                    || (int) $credit->user_id !== (int) $payer->id || (int) $credit->type !== WalletTransaction::CREDIT
                    || (string) $credit->amount !== ((string) $amount).'.00'
                    || (int) $credit->transactionable_id !== (int) $team->id || $credit->transactionable_type !== morphName($team)) {
                    $this->fail('استرداد قبلاً ثبت شده یا سابقه ناسازگار است.');
                }
                return $existing;
            }
            if (DB::table('team_memberships')->where('id', $period->membership_id)->lockForUpdate()->first(['id'])) {
                $this->fail('استرداد فقط پس از خاتمه عضویت مجاز است.');
            }
            $balance = filter_var($payer->wallet, FILTER_VALIDATE_INT);
            if ($balance === false || $balance < 0 || $balance > PHP_INT_MAX - $amount) {
                $this->fail('موجودی پرداخت‌کننده معتبر نیست.');
            }
            $ledger = $this->ledger->debit($team, $actor, $amount, $key, $key);
            $payer->wallet = $balance + $amount;
            $payer->saveQuietly();
            $credit = WalletTransaction::create([
                'user_id' => $payer->id, 'amount' => $amount, 'type' => WalletTransaction::CREDIT,
                'description' => 'استرداد حق عضویت تیم', 'transactionable_id' => $team->id,
                'transactionable_type' => morphName($team),
                'data' => json_encode(['walletBalance' => $payer->wallet, 'period_id' => $periodId, 'operation_key' => $key], JSON_THROW_ON_ERROR),
            ]);
            DB::table('team_membership_events')->insert([
                'team_id' => $team->id, 'user_id' => $payer->id, 'actor_id' => $actor->id,
                'event' => 'membership_refunded', 'details' => json_encode(['period_id' => $periodId,
                    'amount' => $amount, 'reason' => $reason, 'ledger_id' => (int) $ledger->id, 'credit_id' => (int) $credit->id], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            app(TeamRealtime::class)->usersChanged([(int) $payer->id, (int) $team->owner_id]);

            return $ledger;
        }, 3);
    }

    private function reference(int $membershipId, string $key): string
    {
        return 'membership:'.$membershipId.':'.$key;
    }

    /** Verify immutable origin and both sides of the transfer before replay or renewal. */
    private function assertRecorded(User $member, Team $team, object $period): void
    {
        $amount = (int) $period->amount;
        $reference = $this->reference((int) $period->membership_id, $period->operation_key);
        $debit = WalletTransaction::query()->lockForUpdate()->find($period->debit_id);
        $credit = DB::table('team_wallet_entries')->where('id', $period->credit_id)->lockForUpdate()->first();
        $revision = DB::table('team_setting_revisions')->where('id', $period->tariff_revision_id)
            ->where('scope', 'teams.membership.tariff.'.$team->id)->lockForUpdate()->first();
        $data = $debit ? json_decode($debit->data ?? '', true) : null;
        $tariff = $revision ? json_decode($revision->new_values, true) : null;
        if ($amount < 1 || $amount > self::MAX_AMOUNT
            || (int) $period->team_id !== (int) $team->id || (int) $period->user_id !== (int) $member->id
            || ($tariff['annual_fee'] ?? null) !== $amount
            || !$debit || (int) $debit->user_id !== (int) $member->id || (int) $debit->type !== WalletTransaction::DEBIT
            || $debit->transactionable_type !== morphName($team) || (int) $debit->transactionable_id !== (int) $team->id
            || (string) $debit->amount !== ((string) $amount).'.00'
            || ($data['team_membership_id'] ?? null) !== (int) $period->membership_id
            || ($data['operation_key'] ?? null) !== $period->operation_key
            || !$credit || (int) $credit->team_id !== (int) $team->id || $credit->kind !== 'credit'
            || (int) $credit->actor_id !== (int) $member->id || $credit->source_kind !== 'personal'
            || (int) $credit->source_user_id !== (int) $member->id || $credit->source_team_id !== null
            || $credit->reservation_id !== null || $credit->reference !== $reference || $credit->operation_key !== $reference
            || (int) $credit->amount !== $amount || (int) $credit->available_delta !== $amount || (int) $credit->reserved_delta !== 0
            || !CarbonImmutable::parse($period->starts_at)->addYearNoOverflow()->eq(CarbonImmutable::parse($period->ends_at))) {
            $this->fail('سابقه مالی دوره عضویت ناسازگار است.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['membership' => $message]);
    }
}
