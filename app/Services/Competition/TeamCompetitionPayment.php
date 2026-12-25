<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Enums\ParticipantStatus;
use App\Enums\TeamCaptainPermission;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Participant;
use App\Models\Team;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Team\TeamRosterLocks;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Test-only cash wallet enrollment. No gateway, gift wallet or team-funded payment. */
final class TeamCompetitionPayment
{
    /** Internal primitive: only the registration transaction may call this. */
    public function charge(User $payer, Competition $competition, Participant $participant, int $amount, int $percentage): void
    {
        if (!app()->environment('testing') || DB::transactionLevel() === 0) {
            throw new AuthorizationException();
        }
        $payer = User::query()->lockForUpdate()->findOrFail($payer->id);
        if (!$competition->is_team || !$participant->isTeam() || (int) $participant->competition_id !== (int) $competition->id
            || $amount < 1 || $amount > 9_999_999_999_999 || $percentage < 0 || $percentage > 100
            || (int) $payer->wallet < $amount || DB::table('team_competition_payments')->where('participant_id', $participant->id)->exists()) {
            $this->fail('موجودی یا اطلاعات پرداخت معتبر نیست.');
        }
        $payer->wallet = (int) $payer->wallet - $amount;
        $payer->saveQuietly();
        $debit = $this->record($payer, $competition, $participant, $amount, false);
        DB::table('team_competition_payments')->insert([
            'participant_id' => $participant->id, 'payer_id' => $payer->id, 'debit_id' => $debit->id,
            'amount' => $amount, 'refund_percentage' => $percentage, 'status' => 'held',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Withdrawal before registration closes. No organizer payout is implied by retained money. */
    public function withdraw(User $actor, Participant $participant): int
    {
        if (!app()->environment('testing') || !$actor->exists || !$participant->exists || !$participant->isTeam()) {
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
            if (!$competition->is_team || !$participant->isTeam()
                || (int) $participant->participant_id !== (int) $team->id
                || (int) $participant->competition_id !== (int) $competition->id) {
                $this->fail('ثبت‌نام معتبر نیست.');
            }
            $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
            if (!$payment) {
                $this->fail('پرداخت ثبت‌شده یافت نشد.');
            }
            if ($payment->status === 'withdrawn') {
                return (int) $payment->refunded_amount;
            }
            if ($payment->status !== 'held' || (int) $participant->getRawOriginal('status') !== ParticipantStatus::AWAITING
                || (int) $competition->status !== CompetitionStatus::SIGNING_UP || $competition->end_at
                || !$competition->registration_deadline || now()->gte($competition->registration_deadline)
                || !$competition->start_at || now()->gte($competition->start_at)) {
                $this->fail('مهلت انصراف پایان یافته یا پرداخت تعیین تکلیف شده است.');
            }
            $amount = intdiv((int) $payment->amount * (int) $payment->refund_percentage, 100);
            $payer = User::withTrashed()->lockForUpdate()->findOrFail($payment->payer_id);
            $refund = null;
            if ($amount > 0) {
                if ((int) $payer->wallet > PHP_INT_MAX - $amount) {
                    $this->fail('موجودی مقصد خارج از محدوده معتبر است.');
                }
                $payer->wallet = (int) $payer->wallet + $amount;
                $payer->saveQuietly();
                $refund = $this->record($payer, $competition, $participant, $amount, true);
            }
            DB::table('team_competition_payments')->where('id', $payment->id)->update([
                'refund_id' => $refund?->id, 'refunded_amount' => $amount, 'status' => 'withdrawn',
                'settled_by' => $actor->id, 'updated_at' => now(),
            ]);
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
        if (!app()->environment('testing') || DB::transactionLevel() === 0) {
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
        $debit = WalletTransaction::query()->lockForUpdate()->findOrFail($payment->debit_id);
        if ((int) $debit->user_id !== (int) $payment->payer_id || (int) $debit->type !== WalletTransaction::DEBIT
            || (string) $debit->transactionable_type !== morphName($competition)
            || (int) $debit->transactionable_id !== (int) $competition->id
            || (string) $debit->amount !== number_format((int) $payment->amount, 2, '.', '')
            || data_get(json_decode($debit->data, true), 'team_participant_id') !== $participant->id) {
            $this->fail('تراکنش مبدأ معتبر نیست.');
        }
        if ((int) $payment->refunded_amount > 0) {
            $prior = WalletTransaction::query()->lockForUpdate()->findOrFail($payment->refund_id);
            if ((int) $prior->user_id !== (int) $payment->payer_id || (int) $prior->type !== WalletTransaction::CREDIT
                || (int) $prior->transactionable_id !== (int) $competition->id
                || (string) $prior->transactionable_type !== morphName($competition)
                || (string) $prior->amount !== number_format((int) $payment->refunded_amount, 2, '.', '')
                || data_get(json_decode($prior->data, true), 'team_participant_id') !== $participant->id) {
                $this->fail('تراکنش استرداد قبلی معتبر نیست.');
            }
        } elseif ($payment->refund_id !== null) {
            $this->fail('سابقه استرداد قبلی ناسازگار است.');
        }
        $amount = (int) $payment->amount - (int) $payment->refunded_amount;
        $payer = User::withTrashed()->lockForUpdate()->findOrFail($payment->payer_id);
        $refund = null;
        if ($amount > 0) {
            if ((int) $payer->wallet > PHP_INT_MAX - $amount) {
                $this->fail('موجودی مقصد خارج از محدوده معتبر است.');
            }
            $payer->wallet = (int) $payer->wallet + $amount;
            $payer->saveQuietly();
            $refund = $this->record($payer, $competition, $participant, $amount, true);
        }
        DB::table('team_competition_payments')->where('id', $payment->id)->update([
            'cancellation_refund_id' => $refund?->id, 'cancellation_refunded_amount' => $amount,
            'canceled_by' => $actor->id, 'canceled_at' => now(), 'status' => 'canceled', 'updated_at' => now(),
        ]);
        return $amount;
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
