<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Explicit superadmin resolution of retained fees. Other distributions need approved policy. */
final class TeamCompetitionSettlement
{
    public function returnToOrigin(User $actor, Competition $competition, string $reason): array
    {
        $reason = trim($reason);
        if (!$actor->exists || !$competition->exists || !config('teams.competition_full_return_settlement')) {
            throw new AuthorizationException();
        }
        if ($reason === '' || mb_strlen($reason) > 2000) {
            $this->fail('علت تسویه الزامی است.');
        }

        return DB::transaction(function () use ($actor, $competition, $reason): array {
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            if (!$actor->isSuperAdmin() || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if (!$competition->is_team || $competition->is_fake || (int) $competition->status !== CompetitionStatus::FINISHED
                || !$competition->end_at || (int) $competition->entry_price < 1
                || $competition->orders()->exists() || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('مسابقه برای این نوع تسویه آماده نیست.');
            }
            $existing = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
            $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
            if ($participants->isEmpty() || $participants->contains(fn ($p) => !$p->isTeam())) {
                $this->fail('شرکت‌کنندگان معتبر نیستند.');
            }
            if ($existing) {
                if ($existing->policy !== 'return_to_origin' || $existing->reason !== $reason || !$existing->completed_at) {
                    $this->fail('تسویه قبلی ناسازگار است.');
                }
                $this->assertReturn($competition, $existing);
                return ['amount' => (int) $existing->amount, 'participants' => $participants->count()];
            }
            DB::table('team_competition_settlements')->insert([
                'competition_id' => $competition->id, 'actor_id' => $actor->id, 'policy' => 'return_to_origin',
                'reason' => $reason, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $total = 0;
            foreach ($participants as $participant) {
                $amount = app(TeamCompetitionPayment::class)->settleFinishedReturn($actor, $competition, $participant);
                if ($total > PHP_INT_MAX - $amount) {
                    $this->fail('مجموع تسویه خارج از محدوده معتبر است.');
                }
                $total += $amount;
            }
            DB::table('team_competition_settlements')->where('competition_id', $competition->id)->update([
                'amount' => $total, 'completed_at' => now(), 'updated_at' => now(),
            ]);
            app(TeamCompetitionObligations::class)->releasePaidFinished($competition);
            return ['amount' => $total, 'participants' => $participants->count()];
        }, 3);
    }

    /** Revenue split is a business configuration, never a request-supplied percentage. */
    public function distributeRevenue(User $actor, Competition $competition, string $reason): array
    {
        $reason = trim($reason);
        if (!$actor->exists || !$competition->exists || !$actor->isSuperAdmin()) {
            throw new AuthorizationException();
        }
        if ($reason === '' || mb_strlen($reason) > 2000) {
            $this->fail('علت تسویه الزامی است.');
        }
        return DB::transaction(function () use ($actor, $competition, $reason): array {
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            if (!$actor->isSuperAdmin() || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if (!$competition->is_team || $competition->is_fake || (int) $competition->status !== CompetitionStatus::FINISHED
                || !$competition->end_at || (int) $competition->entry_price < 1 || $competition->orders()->exists()
                || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('مسابقه برای تسویه درآمد آماده نیست.');
            }
            $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
            if ($participants->isEmpty() || $participants->contains(fn ($p) => !$p->isTeam())) {
                $this->fail('شرکت‌کنندگان معتبر نیستند.');
            }
            $existing = DB::table('team_competition_settlements')->where('competition_id', $competition->id)->lockForUpdate()->first();
            if ($existing) {
                if ($existing->policy !== 'organizer_revenue' || $existing->reason !== $reason || !$existing->completed_at) {
                    $this->fail('تسویه قبلی ناسازگار است.');
                }
                $this->assertRevenue($competition, $existing);
                return ['amount' => (int) $existing->amount, 'organizer' => (int) $existing->organizer_amount,
                    'platform' => (int) $existing->platform_amount];
            }
            $basis = config('teams.competition_revenue_platform_bps');
            if (!is_int($basis) || $basis < 0 || $basis > 10000) {
                $this->fail('سیاست مصوب کارمزد مسابقات تیمی باید تنظیم شود.');
            }
            $organizer = User::withTrashed()->lockForUpdate()->findOrFail($competition->user_id);
            DB::table('team_competition_settlements')->insert([
                'competition_id' => $competition->id, 'actor_id' => $actor->id, 'policy' => 'organizer_revenue',
                'reason' => $reason, 'organizer_id' => $organizer->id, 'platform_bps' => $basis,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $total = 0;
            foreach ($participants as $participant) {
                $amount = app(TeamCompetitionPayment::class)->settleFinishedRevenue($actor, $competition, $participant);
                if ($amount > 9_999_999_999_999 - $total) {
                    $this->fail('مجموع درآمد خارج از محدوده معتبر است.');
                }
                $total += $amount;
            }
            $platform = intdiv($total * $basis, 10000);
            $net = $total - $platform;
            $credit = null;
            if ($net > 0) {
                if (User::withTrashed()->whereKey($organizer->id)->where('wallet', '<=', 9_999_999_999_999 - $net)
                    ->increment('wallet', $net) !== 1) {
                    $this->fail('موجودی مقصد خارج از محدوده معتبر است.');
                }
                $organizer->refresh();
                $credit = \App\Models\WalletTransaction::create([
                    'user_id' => $organizer->id, 'amount' => $net, 'type' => \App\Models\WalletTransaction::CREDIT,
                    'description' => 'درآمد مسابقه تیمی', 'transactionable_id' => $competition->id,
                    'transactionable_type' => morphName($competition),
                    'data' => json_encode(['walletBalance' => $organizer->wallet, 'team_revenue' => (int) $competition->id], JSON_THROW_ON_ERROR),
                ]);
            }
            $income = $platform > 0 ? $competition->siteEarn()->create([
                'type' => \App\Enums\SiteEarnTypesEnum::COMPETITION->value, 'amount' => $platform,
            ]) : null;
            DB::table('team_competition_settlements')->where('competition_id', $competition->id)->update([
                'amount' => $total, 'organizer_amount' => $net, 'platform_amount' => $platform,
                'organizer_credit_id' => $credit?->id, 'platform_income_id' => $income?->id,
                'completed_at' => now(), 'updated_at' => now(),
            ]);
            app(TeamCompetitionObligations::class)->releaseFinanciallyCleared($competition);
            return ['amount' => $total, 'organizer' => $net, 'platform' => $platform];
        }, 3);
    }

    /** Reconcile every returned entry with the recorded aggregate and policy. */
    public function assertReturn(Competition $competition, object $settlement): void
    {
        if (DB::transactionLevel() === 0 || $settlement->policy !== 'return_to_origin'
            || !$settlement->completed_at || (int) $settlement->competition_id !== (int) $competition->id) {
            $this->fail('سابقه تسویه استرداد معتبر نیست.');
        }
        $total = 0;
        $participants = $competition->participants()->orderBy('id')->lockForUpdate()->get();
        if ($participants->isEmpty()) {
            $this->fail('شرکت‌کنندگان معتبر نیستند.');
        }
        foreach ($participants as $participant) {
            app(TeamCompetitionPayment::class)->assertSettled($competition, $participant);
            $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
            if ($payment->status !== 'settled' || (int) $payment->settlement_amount > PHP_INT_MAX - $total) {
                $this->fail('سابقه استرداد ورودی معتبر نیست.');
            }
            $total += (int) $payment->settlement_amount;
        }
        if ($total !== (int) $settlement->amount) {
            $this->fail('مبلغ تسویه استرداد معتبر نیست.');
        }
    }

    public function assertRevenue(Competition $competition, object $settlement): void
    {
        if (DB::transactionLevel() === 0 || $settlement->policy !== 'organizer_revenue' || !$settlement->completed_at
            || (int) $settlement->competition_id !== (int) $competition->id || $settlement->platform_bps === null
            || (int) $settlement->organizer_id !== (int) $competition->user_id) {
            $this->fail('سابقه تسویه درآمد معتبر نیست.');
        }
        $total = 0;
        foreach ($competition->participants()->orderBy('id')->lockForUpdate()->get() as $participant) {
            app(TeamCompetitionPayment::class)->assertSettled($competition, $participant);
            $payment = DB::table('team_competition_payments')->where('participant_id', $participant->id)->lockForUpdate()->first();
            if ($payment->status !== 'revenue_settled' || (int) $payment->settlement_amount > 9_999_999_999_999 - $total) {
                $this->fail('سابقه درآمد ورودی معتبر نیست.');
            }
            $total += (int) $payment->settlement_amount;
        }
        $basis = (int) $settlement->platform_bps;
        if ($basis < 0 || $basis > 10000 || $total !== (int) $settlement->amount) {
            $this->fail('مبلغ تسویه معتبر نیست.');
        }
        $platform = intdiv($total * $basis, 10000);
        $net = $total - $platform;
        $credit = $settlement->organizer_credit_id ? \App\Models\WalletTransaction::query()->lockForUpdate()->find($settlement->organizer_credit_id) : null;
        $income = $settlement->platform_income_id ? \App\Models\SiteEarn::query()->lockForUpdate()->find($settlement->platform_income_id) : null;
        if ($net !== (int) $settlement->organizer_amount || $platform !== (int) $settlement->platform_amount
            || ($net === 0 ? $credit !== null : (!$credit || (int) $credit->user_id !== (int) $settlement->organizer_id
                || (int) $credit->type !== \App\Models\WalletTransaction::CREDIT || (string) $credit->amount !== $net.'.00'
                || (int) $credit->transactionable_id !== (int) $competition->id || $credit->transactionable_type !== morphName($competition)
                || data_get(json_decode($credit->data, true), 'team_revenue') !== (int) $competition->id))
            || ($platform === 0 ? $income !== null : (!$income || (int) $income->amount !== $platform
                || (int) $income->type !== \App\Enums\SiteEarnTypesEnum::COMPETITION->value
                || (int) $income->earnable_id !== (int) $competition->id || $income->earnable_type !== morphName($competition)))) {
            $this->fail('تراکنش‌های تسویه درآمد ناسازگار هستند.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['settlement' => $message]);
    }
}
