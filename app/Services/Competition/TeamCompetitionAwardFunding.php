<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Dedicated escrow funded from the organizer's cash wallet; never reuses legacy frozen assets. */
final class TeamCompetitionAwardFunding
{
    public function fund(User $actor, Competition $competition): object
    {
        return DB::transaction(function () use ($actor, $competition): object {
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if ((int) $competition->user_id !== (int) $actor->id || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            if (!$competition->is_team || $competition->is_fake || $competition->end_at
                || !in_array((int) $competition->status, [CompetitionStatus::DRAFT, CompetitionStatus::SIGNING_UP], true)
                || !$competition->registration_deadline || now()->gte($competition->registration_deadline)
                || $competition->participants()->exists() || $competition->orders()->exists()
                || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('تأمین جایزه فقط قبل از ثبت‌نام شرکت‌کنندگان ممکن است.');
            }
            [$prizes, $total] = $this->terms($competition);
            if ($total === 0) {
                $this->fail('جایزه معتبری تعریف نشده است.');
            }
            $existing = DB::table('team_competition_award_funds')->where('competition_id', $competition->id)->lockForUpdate()->first();
            if ($existing) {
                return $this->assertFunded($competition);
            }
            // Preserve fractional balances in the legacy decimal cash wallet.
            $changed = User::query()->whereKey($actor->id)->where('wallet', '>=', $total)->decrement('wallet', $total);
            if ($changed !== 1) {
                $this->fail('موجودی برگزارکننده برای تأمین جایزه کافی نیست.');
            }
            $actor->refresh();
            $debit = WalletTransaction::create([
                'user_id' => $actor->id, 'amount' => $total, 'type' => WalletTransaction::DEBIT,
                'description' => 'تأمین جایزه مسابقه تیمی',
                'transactionable_id' => $competition->id, 'transactionable_type' => morphName($competition),
                'data' => json_encode(['walletBalance' => $actor->wallet, 'team_award_funding' => (int) $competition->id], JSON_THROW_ON_ERROR),
            ]);
            DB::table('team_competition_award_funds')->insert([
                'competition_id' => $competition->id, 'organizer_id' => $actor->id, 'debit_id' => $debit->id,
                'amount' => $total, 'prizes' => json_encode($prizes, JSON_THROW_ON_ERROR),
                'status' => 'held', 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $this->assertFunded($competition);
        }, 3);
    }

    /** Must be called under the competition transaction. Rejects any change to the funded terms. */
    public function assertFunded(Competition $competition, string $status = 'held'): ?object
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Prize escrow requires a transaction.');
        }
        // Even a zero-prize team competition must not share the legacy escrow lifecycle.
        if (!$competition->is_team || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
            $this->fail('تأمین مالی جوایز معتبر نیست یا شرایط جایزه تغییر کرده است.');
        }
        [$prizes, $total] = $this->terms($competition);
        $row = DB::table('team_competition_award_funds')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if ($total === 0 && !$row) {
            return null;
        }
        $debit = $row ? WalletTransaction::query()->lockForUpdate()->find($row->debit_id) : null;
        if (!$row || $row->status !== $status || (int) $row->amount !== $total
            || (int) $row->organizer_id !== (int) $competition->user_id
            || json_decode($row->prizes, true, 512, JSON_THROW_ON_ERROR) !== $prizes
            || !$debit || (int) $debit->user_id !== (int) $row->organizer_id
            || (int) $debit->type !== WalletTransaction::DEBIT
            || (string) $debit->amount !== $total.'.00'
            || (int) $debit->transactionable_id !== (int) $competition->id
            || $debit->transactionable_type !== morphName($competition)
            || data_get(json_decode($debit->data, true), 'team_award_funding') !== (int) $competition->id) {
            $this->fail('تأمین مالی جوایز معتبر نیست یا شرایط جایزه تغییر کرده است.');
        }
        return $row;
    }

    /** Return the escrow only within the persisted organizer-cancellation transaction. */
    public function refundCancellation(User $actor, Competition $competition): void
    {
        if (DB::transactionLevel() === 0 || (int) $competition->status !== CompetitionStatus::CANCELED
            || !DB::table('team_competition_cancellations')->where('competition_id', $competition->id)
                ->where('actor_id', $actor->id)->exists()) {
            throw new AuthorizationException();
        }
        $this->returnHeldAward($competition);
    }

    /** Called only by the locked administrative rejection transaction. */
    public function refundRejection(User $admin, Competition $competition): void
    {
        if (DB::transactionLevel() === 0 || !$admin->isAdmin() || !$competition->is_team
            || !$competition->isRejected() || (int) $competition->approved_by !== (int) $admin->id
            || $competition->participants()->exists() || $competition->orders()->exists()) {
            throw new AuthorizationException();
        }
        $this->returnHeldAward($competition);
    }

    private function returnHeldAward(Competition $competition): void
    {
        $row = DB::table('team_competition_award_funds')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if (!$row) {
            // An unfunded prize schedule is not a debit.
            return;
        }
        if ($row->status === 'refunded') {
            $this->assertFunded($competition, 'refunded');
            $credit = WalletTransaction::query()->lockForUpdate()->find($row->refund_id);
            if (!$credit || (int) $credit->user_id !== (int) $row->organizer_id
                || (int) $credit->type !== WalletTransaction::CREDIT || (string) $credit->amount !== $row->amount.'.00'
                || (int) $credit->transactionable_id !== (int) $competition->id
                || $credit->transactionable_type !== morphName($competition)
                || data_get(json_decode($credit->data, true), 'team_award_refund') !== (int) $competition->id) {
                $this->fail('سابقه استرداد جایزه معتبر نیست.');
            }
            return;
        }
        $row = $this->assertFunded($competition);
        $amount = (int) $row->amount;
        $recipient = User::withTrashed()->lockForUpdate()->findOrFail($row->organizer_id);
        if (User::withTrashed()->whereKey($recipient->id)->where('wallet', '<=', 9_999_999_999_999 - $amount)
            ->increment('wallet', $amount) !== 1) {
            $this->fail('موجودی مقصد خارج از محدوده معتبر است.');
        }
        $recipient->refresh();
        $credit = WalletTransaction::create([
            'user_id' => $recipient->id, 'amount' => $amount, 'type' => WalletTransaction::CREDIT,
            'description' => 'استرداد جایزه مسابقه تیمی', 'transactionable_id' => $competition->id,
            'transactionable_type' => morphName($competition),
            'data' => json_encode(['walletBalance' => $recipient->wallet, 'team_award_refund' => (int) $competition->id], JSON_THROW_ON_ERROR),
        ]);
        DB::table('team_competition_award_funds')->where('competition_id', $competition->id)
            ->update(['status' => 'refunded', 'refund_id' => $credit->id, 'updated_at' => now()]);
    }

    private function terms(Competition $competition): array
    {
        $raw = $competition->meta()->where('key', 'Prizes')->lockForUpdate()->first();
        $decoded = $raw ? json_decode($raw->value, true, 512, JSON_THROW_ON_ERROR) : [];
        if (!is_array($decoded)) {
            $this->fail('ساختار جایزه معتبر نیست.');
        }
        $prizes = [];
        $total = 0;
        foreach ($decoded as $prize) {
            $amount = $prize['amount'] ?? null;
            if (!is_int($amount) || $amount < 1 || $amount > 9_999_999_999_999 - $total) {
                $this->fail('مبلغ جایزه معتبر نیست.');
            }
            $total += $amount;
            $prizes[] = $amount;
        }
        return [$prizes, $total];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['awards' => $message]);
    }
}
