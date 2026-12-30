<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Enums\TeamCaptainPermission;
use App\Enums\UserRestrictionType;
use Illuminate\Support\Carbon;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Team\TeamRosterLocks;
use App\Services\Team\Finance\TeamWalletLedger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Cash-wallet enrollment with immutable personal or team funding provenance. */
final class TeamCompetitionPayment
{
    /** Internal primitive: only the registration transaction may call this. */
    public function charge(User $payer, Competition $competition, Participant $participant, int $amount, int $percentage, bool $fromTeam = false): void
    {
        if (DB::transactionLevel() === 0) {
            throw new AuthorizationException();
        }
        // Reload authoritative records; the caller's transaction is not an authorization boundary.
        $game = app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
        $payer = User::query()->lockForUpdate()->findOrFail($payer->id);
        $team = Team::query()->lockForUpdate()->findOrFail($participant->participant_id);
        $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
        $participant = Participant::query()->lockForUpdate()->findOrFail($participant->id);
        Gate::forUser($payer)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]);
        if ($fromTeam) {
            if (!config('teams.competition_team_funding')) {
                throw new AuthorizationException();
            }
            Gate::forUser($payer)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::SpendCompetitionWallet]);
        }
        if ($payer->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
            throw new AuthorizationException();
        }
        if (!$game->teams_enabled || !$game->publish || (int) $team->game_id !== (int) $game->id
            || (int) $competition->game_id !== (int) $game->id
            || (int) $participant->participant_id !== (int) $team->id
            || (int) $participant->getRawOriginal('status') !== ParticipantStatus::AWAITING
            || !$competition->isVisible() || $competition->is_fake || !$competition->canViewPrivateCompetition($payer)
            || (int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->end_at
            || !$competition->start_at || now()->gte($competition->start_at)
            || !$competition->registration_deadline || Carbon::parse($competition->registration_deadline)->lte(now())
            || (string) $competition->entry_price !== (string) $amount
            || $competition->team_refund_percentage === null || (int) $competition->team_refund_percentage !== $percentage
            || $competition->retryChances()
            || $competition->restrictions()->exists() || $competition->bans()->exists()
            || !$competition->is_team || !$participant->isTeam() || (int) $participant->competition_id !== (int) $competition->id
            || $amount < 1 || $amount > 9_999_999_999_999 || $percentage < 0 || $percentage > 100
            || (!$fromTeam && (int) $payer->wallet < $amount) || DB::table('team_competition_payments')->where('participant_id', $participant->id)->exists()) {
            $this->fail('موجودی یا اطلاعات پرداخت معتبر نیست.');
        }
        app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
        $debit = null;
        $teamDebit = null;
        if ($fromTeam) {
            $reference = 'competition-entry:'.$participant->id;
            $teamDebit = app(TeamWalletLedger::class)->debit($team, $payer, $amount, $reference, $reference.':debit');
        } else {
            // Debit the exact decimal balance, without discarding fractional legacy funds.
            if (User::query()->whereKey($payer->id)->where('wallet', '>=', $amount)
                ->decrement('wallet', $amount) !== 1) {
                $this->fail('موجودی یا اطلاعات پرداخت معتبر نیست.');
            }
            $payer->refresh();
            $debit = $this->record($payer, $competition, $participant, $amount, false);
        }
        DB::table('team_competition_payments')->insert([
            'participant_id' => $participant->id, 'payer_id' => $payer->id, 'debit_id' => $debit?->id,
            'source_kind' => $fromTeam ? 'team' : 'personal',
            'source_team_id' => $fromTeam ? $team->id : null, 'team_debit_id' => $teamDebit?->id,
            'amount' => $amount, 'refund_percentage' => $percentage, 'status' => 'held',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Withdrawal before registration closes. No organizer payout is implied by retained money. */
    public function withdraw(User $actor, Participant $participant): int
    {
        if (!$actor->exists || !$participant->exists || !$participant->isTeam()) {
            throw new AuthorizationException();
        }
        return DB::transaction(function () use ($actor, $participant): int {
            $competition = Competition::findOrFail($participant->competition_id);
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $team = Team::query()->lockForUpdate()->findOrFail($participant->participant_id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            $participant = Participant::query()->lockForUpdate()->findOrFail($participant->id);
            Gate::forUser($actor)->authorize('hasCaptainCapability', [$team, TeamCaptainPermission::RegisterCompetition]);
            if ($actor->hasActiveRestriction(UserRestrictionType::COMPETITION_BLOCK)) {
                throw new AuthorizationException();
            }
            if (!$competition->is_team || !$participant->isTeam()
                || (int) $participant->participant_id !== (int) $team->id
                || (int) $participant->competition_id !== (int) $competition->id) {
                $this->fail('ثبت‌نام معتبر نیست.');
            }
            $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
            $free = (string) $competition->entry_price === '0' && !$payment;
            if (!$payment && !$free) {
                $this->fail('پرداخت ثبت‌شده یافت نشد.');
            }
            if ($free && (int) $participant->getRawOriginal('status') === ParticipantStatus::CANCELED) {
                return 0;
            }
            if ($payment) {
                $this->assertPaymentHistory($competition, $participant, $payment);
            }
            if ($payment && $payment->status === 'withdrawn') {
                if ((int) $participant->getRawOriginal('status') !== ParticipantStatus::CANCELED) {
                    $this->fail('وضعیت انصراف ناسازگار است.');
                }
                return (int) $payment->refunded_amount;
            }
            if ((!$free && $payment->status !== 'held') || (int) $participant->getRawOriginal('status') !== ParticipantStatus::AWAITING
                || (int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->end_at
                || !$competition->registration_deadline || now()->gte($competition->registration_deadline)
                || !$competition->start_at || now()->gte($competition->start_at)) {
                $this->fail('مهلت انصراف پایان یافته یا پرداخت تعیین تکلیف شده است.');
            }
            $amount = 0;
            if ($payment) {
                $amount = intdiv((int) $payment->amount * (int) $payment->refund_percentage, 100);
                [$refund, $teamRefund] = $this->refundOrigin($actor, $competition, $participant, $payment, $amount, 'withdraw');
                DB::table('team_competition_payments')->where('id', $payment->id)->update([
                    'refund_id' => $refund?->id, 'team_refund_id' => $teamRefund?->id, 'refunded_amount' => $amount, 'status' => 'withdrawn',
                    'settled_by' => $actor->id, 'updated_at' => now(),
                ]);
            }
            $participant->forceFill(['status' => ParticipantStatus::CANCELED])->saveQuietly();
            $references = DB::table('team_competition_roster_revisions')->where('participant_id', $participant->id)
                ->pluck('revision')->map(fn ($revision) => TeamCompetitionObligations::reference($participant->id, (int) $revision));
            foreach (DB::table('team_roster_locks')->where('team_id', $team->id)->whereIn('roster_reference', $references)
                ->whereNull('released_at')->orderBy('user_id')->lockForUpdate()->get() as $row) {
                app(TeamRosterLocks::class)->release(User::withTrashed()->findOrFail($row->user_id), $team, $row->roster_reference);
            }
            return $amount;
        }, 3);
    }

    /**
     * Full cancellation refund, minus any previously returned withdrawal amount.
     * Caller is the cancellation transaction; a persisted cancellation record and
     * canceled competition are required, not just a caller-supplied status.
     */
    public function refundCancellation(User $actor, Competition $competition, Participant $participant): int
    {
        if (DB::transactionLevel() === 0) {
            throw new AuthorizationException();
        }
        $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
        $participant = Participant::query()->lockForUpdate()->findOrFail($participant->id);
        $cancellation = DB::table('team_competition_cancellations')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if (!$competition->is_team || (int) $competition->status !== CompetitionStatus::CANCELED
            || !$cancellation || (int) $cancellation->actor_id !== (int) $actor->id
            || !$participant->isTeam() || (int) $participant->competition_id !== (int) $competition->id) {
            $this->fail('لغو معتبر مسابقه ثبت نشده است.');
        }
        $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
        if (!$payment) {
            if ((string) $competition->entry_price !== '0') {
                $this->fail('سابقه پرداخت شرکت‌کننده یافت نشد.');
            }
            return 0;
        }
        $this->assertPaymentHistory($competition, $participant, $payment);
        if ($payment->status === 'canceled') {
            if ((int) $payment->refunded_amount + (int) $payment->cancellation_refunded_amount !== (int) $payment->amount) {
                $this->fail('سابقه استرداد لغو ناسازگار است.');
            }
            return (int) $payment->cancellation_refunded_amount;
        }
        if (!in_array($payment->status, ['held', 'withdrawn'], true)
            || (int) $payment->refunded_amount < 0 || (int) $payment->refunded_amount > (int) $payment->amount
            || $payment->cancellation_refund_id !== null || (int) $payment->cancellation_refunded_amount !== 0
            || $payment->canceled_at !== null
            || ($payment->status === 'held' && ((int) $payment->refunded_amount !== 0 || $payment->refund_id !== null))) {
            $this->fail('وضعیت مالی ثبت‌نام ناسازگار است.');
        }
        $amount = (int) $payment->amount - (int) $payment->refunded_amount;
        [$refund, $teamRefund] = $this->refundOrigin($actor, $competition, $participant, $payment, $amount, 'cancel');
        DB::table('team_competition_payments')->where('id', $payment->id)->update([
            'cancellation_refund_id' => $refund?->id, 'team_cancellation_refund_id' => $teamRefund?->id, 'cancellation_refunded_amount' => $amount,
            'canceled_by' => $actor->id, 'canceled_at' => now(), 'status' => 'canceled', 'updated_at' => now(),
        ]);
        return $amount;
    }

    /** Verify paid entry before draw or sporting progression; no wallet mutation. */
    public function assertHeld(Competition $competition, Participant $participant): void
    {
        if (DB::transactionLevel() === 0) {
            throw new AuthorizationException();
        }
        if (!$competition->is_team || !$participant->isTeam()
            || (int) $participant->competition_id !== (int) $competition->id
            || !preg_match('/\A(?:0|[1-9][0-9]{0,12})\z/', (string) $competition->entry_price)) {
            $this->fail('اطلاعات مالی مسابقه معتبر نیست.');
        }
        $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
        if ((string) $competition->entry_price === '0') {
            if ($payment) {
                $this->fail('مسابقه رایگان دارای سابقه پرداخت است.');
            }
            return;
        }
        if (!$payment || $payment->status !== 'held' || (string) $payment->amount !== (string) $competition->entry_price
            || $competition->team_refund_percentage === null
            || (int) $payment->refund_percentage !== (int) $competition->team_refund_percentage) {
            $this->fail('پرداخت معتبر شرکت‌کننده ثبت نشده است.');
        }
        $this->assertPaymentHistory($competition, $participant, $payment);
    }

    /** Settle only a persisted, explicitly approved full-return policy; no inferred organizer income. */
    public function settleFinishedReturn(User $actor, Competition $competition, Participant $participant): int
    {
        if (DB::transactionLevel() === 0 || !$competition->is_team || !$participant->isTeam()
            || (int) $participant->competition_id !== (int) $competition->id
            || (int) $competition->status !== CompetitionStatus::FINISHED || !$competition->end_at
            || !$actor->isSuperAdmin()) {
            throw new AuthorizationException();
        }
        $settlement = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if (!$settlement || $settlement->policy !== 'return_to_origin' || (int) $settlement->actor_id !== (int) $actor->id) {
            $this->fail('سیاست تسویه معتبر نیست.');
        }
        $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
        if (!$payment) {
            $this->fail('سابقه پرداخت یافت نشد.');
        }
        $this->assertPaymentHistory($competition, $participant, $payment);
        if ($payment->status === 'settled') {
            return (int) $payment->settlement_amount;
        }
        if (!in_array($payment->status, ['held', 'withdrawn'], true)) {
            $this->fail('وضعیت پرداخت قابل تسویه نیست.');
        }
        $amount = (int) $payment->amount - (int) $payment->refunded_amount;
        [$refund, $teamRefund] = $this->refundOrigin($actor, $competition, $participant, $payment, $amount, 'settle');
        DB::table('team_competition_payments')->where('id', $payment->id)->update([
            'settlement_amount' => $amount, 'settlement_refund_id' => $refund?->id,
            'team_settlement_refund_id' => $teamRefund?->id, 'status' => 'settled',
            'updated_at' => now(),
        ]);
        return $amount;
    }

    /** Consume the retained entry only under an approved, recorded revenue settlement. */
    public function settleFinishedRevenue(User $actor, Competition $competition, Participant $participant): int
    {
        if (DB::transactionLevel() === 0 || !$actor->isSuperAdmin() || !$competition->is_team || !$participant->isTeam()
            || (int) $participant->competition_id !== (int) $competition->id
            || (int) $competition->status !== CompetitionStatus::FINISHED || !$competition->end_at) {
            throw new AuthorizationException();
        }
        $settlement = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if (!$settlement || $settlement->policy !== 'organizer_revenue' || (int) $settlement->actor_id !== (int) $actor->id
            || $settlement->completed_at !== null) {
            $this->fail('سیاست تسویه درآمد معتبر نیست.');
        }
        $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
        if (!$payment || !in_array($payment->status, ['held', 'withdrawn'], true)) {
            $this->fail('پرداخت قابل تسویه نیست.');
        }
        $this->assertPaymentHistory($competition, $participant, $payment);
        $amount = (int) $payment->amount - (int) $payment->refunded_amount;
        DB::table('team_competition_payments')->where('id', $payment->id)->update([
            'settlement_amount' => $amount, 'status' => 'revenue_settled', 'updated_at' => now(),
        ]);
        return $amount;
    }

    public function assertSettled(Competition $competition, Participant $participant): void
    {
        if (DB::transactionLevel() === 0 || (int) $participant->competition_id !== (int) $competition->id
            || !$participant->isTeam() || !$competition->is_team) {
            throw new AuthorizationException();
        }
        $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
        if (!$payment || !in_array($payment->status, ['settled', 'revenue_settled'], true)) {
            $this->fail('تسویه مالی کامل نیست.');
        }
        $this->assertPaymentHistory($competition, $participant, $payment);
    }

    private function assertPaymentHistory(Competition $competition, Participant $participant, object $payment): void
    {
        $amount = (int) $payment->amount;
        $percentage = (int) $payment->refund_percentage;
        $returned = (int) $payment->refunded_amount;
        $canceled = (int) $payment->cancellation_refunded_amount;
        $settled = (int) $payment->settlement_amount;
        $final = in_array($payment->status, ['settled', 'revenue_settled'], true);
        $revenue = $payment->status === 'revenue_settled';
        if (($final && $settled !== $amount - $returned)
            || (!$final && $settled !== 0)
            || ($payment->status !== 'settled' && ($payment->settlement_refund_id !== null
                || $payment->team_settlement_refund_id !== null))) {
            $this->fail('سابقه تسویه ناسازگار است.');
        }
        if ($amount < 1 || $amount > 9_999_999_999_999 || $percentage < 0 || $percentage > 100
            || !in_array($payment->status, ['held', 'withdrawn', 'canceled', 'settled', 'revenue_settled'], true)
            || $returned < 0 || $returned > $amount || $canceled < 0 || $canceled > $amount - $returned
            || ($payment->status === 'held' && $returned !== 0)
            || ($payment->status === 'withdrawn' && $returned !== intdiv($amount * $percentage, 100))
            || ($payment->status === 'canceled' && $returned + $canceled !== $amount)
            || ($payment->status !== 'canceled' && ($canceled !== 0 || $payment->canceled_at !== null
                || $payment->canceled_by !== null))
            || ($payment->status === 'canceled' && (!$payment->canceled_at || !$payment->canceled_by))) {
            $this->fail('سابقه مالی ثبت‌نام ناسازگار است.');
        }
        if ($payment->source_kind === 'team') {
            if ((int) $payment->source_team_id !== (int) $participant->participant_id
                || $payment->debit_id !== null || $payment->refund_id !== null || $payment->cancellation_refund_id !== null
                || $payment->settlement_refund_id !== null) {
                $this->fail('مبدأ پرداخت تیمی ناسازگار است.');
            }
            $this->assertTeamEntry($participant, $payment, $payment->team_debit_id, $amount, 'debit', 'debit');
            $this->assertTeamEntry($participant, $payment, $payment->team_refund_id, $returned, 'credit', 'withdraw');
            $this->assertTeamEntry($participant, $payment, $payment->team_cancellation_refund_id, $canceled, 'credit', 'cancel');
            $this->assertTeamEntry($participant, $payment, $payment->team_settlement_refund_id, $revenue ? 0 : $settled, 'credit', 'settle');
            return;
        }
        if ($payment->source_kind !== 'personal' || $payment->source_team_id !== null
            || $payment->team_debit_id !== null || $payment->team_refund_id !== null || $payment->team_cancellation_refund_id !== null
            || $payment->team_settlement_refund_id !== null) {
            $this->fail('مبدأ پرداخت شخصی ناسازگار است.');
        }
        $this->assertTransaction($competition, $participant, $payment, $payment->debit_id, $amount, WalletTransaction::DEBIT);
        $this->assertTransaction($competition, $participant, $payment, $payment->refund_id, $returned, WalletTransaction::CREDIT);
        $this->assertTransaction($competition, $participant, $payment, $payment->cancellation_refund_id, $canceled, WalletTransaction::CREDIT);
        $this->assertTransaction($competition, $participant, $payment, $payment->settlement_refund_id, $revenue ? 0 : $settled, WalletTransaction::CREDIT);
    }

    private function refundOrigin(User $actor, Competition $competition, Participant $participant, object $payment,
        int $amount, string $operation): array
    {
        if ($amount === 0) {
            return [null, null];
        }
        if ($payment->source_kind === 'team') {
            $team = Team::query()->lockForUpdate()->findOrFail($payment->source_team_id);
            return [null, app(TeamWalletLedger::class)->returnCompetitionFunds($team, $actor, $amount, $participant->id, $operation)];
        }
        $payer = User::withTrashed()->lockForUpdate()->findOrFail($payment->payer_id);
        if (User::withTrashed()->whereKey($payer->id)->where('wallet', '<=', 9_999_999_999_999 - $amount)
            ->increment('wallet', $amount) !== 1) {
            $this->fail('موجودی مقصد خارج از محدوده معتبر است.');
        }
        $payer->refresh();
        return [$this->record($payer, $competition, $participant, $amount, true), null];
    }

    private function assertTeamEntry(Participant $participant, object $payment, mixed $id, int $amount,
        string $kind, string $operation): void
    {
        if ($amount === 0 && $id === null) {
            return;
        }
        $entry = $id === null ? null : DB::table('team_wallet_entries')->where('id', $id)->lockForUpdate()->first();
        $reference = 'competition-entry:'.$participant->id;
        $delta = $kind === 'debit' ? -$amount : $amount;
        if ($amount <= 0 || !$entry || (int) $entry->team_id !== (int) $payment->source_team_id
            || $entry->source_kind !== 'team' || (int) $entry->source_team_id !== (int) $payment->source_team_id
            || $entry->source_user_id !== null || $entry->kind !== $kind || (int) $entry->amount !== $amount
            || (int) $entry->available_delta !== $delta || (int) $entry->reserved_delta !== 0
            || $entry->reservation_id !== null || $entry->reference !== $reference || $entry->operation_key !== $reference.':'.$operation
            || ($kind === 'debit' && (int) $entry->actor_id !== (int) $payment->payer_id)) {
            $this->fail('تراکنش کیف پول تیم معتبر نیست.');
        }
    }

    private function assertTransaction(Competition $competition, Participant $participant, object $payment,
        mixed $id, int $amount, int $type): void
    {
        if ($amount === 0 && $id === null) {
            return;
        }
        $row = $id === null ? null : WalletTransaction::query()->lockForUpdate()->find($id);
        if ($amount <= 0 || !$row || (int) $row->user_id !== (int) $payment->payer_id
            || (int) $row->type !== $type || (string) $row->transactionable_type !== morphName($competition)
            || (int) $row->transactionable_id !== (int) $competition->id
            || (string) $row->amount !== ((string) $amount).'.00'
            || data_get(json_decode($row->data, true), 'team_participant_id') !== $participant->id) {
            $this->fail('تراکنش مبدأ یا استرداد معتبر نیست.');
        }
    }

    private function record(User $payer, Competition $competition, Participant $participant, int $amount, bool $refund): WalletTransaction
    {
        return WalletTransaction::create([
            'user_id' => $payer->id, 'amount' => $amount,
            'data' => json_encode(['walletBalance' => $payer->wallet, 'team_participant_id' => $participant->id], JSON_THROW_ON_ERROR),
            'description' => $refund ? 'استرداد ورودی مسابقه تیمی' : 'پرداخت ورودی مسابقه تیمی',
            'type' => $refund ? WalletTransaction::CREDIT : WalletTransaction::DEBIT,
            'transactionable_id' => $competition->id, 'transactionable_type' => morphName($competition),
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
