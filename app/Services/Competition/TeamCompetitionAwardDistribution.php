<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use App\Models\Game;
use App\Models\Team;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Team\Finance\PaymentOrigin;
use App\Services\Team\Finance\TeamWalletLedger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Explicit organizer distribution of a funded award; atomic, audited and replay-safe. */
final class TeamCompetitionAwardDistribution
{
    public function distribute(User $actor, Competition $competition, array $allocation): array
    {
        return DB::transaction(function () use ($actor, $competition, $allocation): array {
            app(TeamCompetitionObligations::class)->lockGame(Game::findOrFail($competition->game_id));
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
            if ((int) $actor->id !== (int) $competition->user_id || $actor->inactive || $actor->isFullyBlocked()) {
                throw new AuthorizationException();
            }
            if (!$competition->is_team || $competition->is_fake || (int) $competition->status !== CompetitionStatus::FINISHED
                || !$competition->end_at || $competition->orders()->exists()
                || DB::table('frozen_assets')->where('competition_id', $competition->id)->exists()) {
                $this->fail('مسابقه برای پرداخت جایزه آماده نیست.');
            }
            $plan = app(TeamCompetitionAwardPlan::class)->build($competition, $allocation);
            $existing = DB::table('team_competition_award_distributions')->where('competition_id', $competition->id)->lockForUpdate()->first();
            if ($existing) {
                if ($this->canonicalAllocation(json_decode($existing->allocation, true, 512, JSON_THROW_ON_ERROR)) !== $this->canonicalAllocation($plan)) {
                    $this->fail('تخصیص قبلی با درخواست فعلی سازگار نیست.');
                }
                $this->assertDistributed($competition);
                return ['amount' => (int) $existing->amount, 'awards' => count($plan)];
            }
            $fund = app(TeamCompetitionAwardFunding::class)->assertFunded($competition);
            if (!$fund || array_sum(array_column($plan, 'amount')) !== (int) $fund->amount) {
                $this->fail('مجموع جوایز با مبلغ تأمین‌شده برابر نیست.');
            }
            $transactions = [];
            foreach ($plan as $award) {
                $reference = 'competition-award:'.$award['participant_id'];
                if ($award['mode'] === 'team') {
                    $team = Team::query()->lockForUpdate()->findOrFail($award['team_id']);
                    if ((int) $team->game_id !== (int) $competition->game_id) {
                        $this->fail('تیم برنده معتبر نیست.');
                    }
                    $entry = app(TeamWalletLedger::class)->credit($team, $actor, $award['amount'],
                        PaymentOrigin::personal((int) $fund->organizer_id), $reference, $reference);
                    $transactions[] = ['kind' => 'team', 'id' => $entry->id, 'recipient' => $team->id, 'amount' => $award['amount']];
                } else {
                    foreach ($award['shares'] as $id => $amount) {
                        $recipient = User::withTrashed()->lockForUpdate()->findOrFail($id);
                        // DECIMAL(15,2) legacy wallet ceiling, no integer truncation.
                        if (User::withTrashed()->whereKey($id)->where('wallet', '<=', 9_999_999_999_999 - $amount)->increment('wallet', $amount) !== 1) {
                            $this->fail('موجودی مقصد خارج از محدوده معتبر است.');
                        }
                        $recipient->refresh();
                        $entry = WalletTransaction::create([
                            'user_id' => $id, 'amount' => $amount, 'type' => WalletTransaction::CREDIT,
                            'description' => 'جایزه مسابقه تیمی', 'transactionable_id' => $competition->id,
                            'transactionable_type' => morphName($competition),
                            'data' => json_encode(['walletBalance' => $recipient->wallet, 'team_award_participant' => $award['participant_id']], JSON_THROW_ON_ERROR),
                        ]);
                        $transactions[] = ['kind' => 'personal', 'id' => $entry->id, 'recipient' => $id, 'amount' => $amount];
                    }
                }
            }
            DB::table('team_competition_award_distributions')->insert([
                'competition_id' => $competition->id, 'actor_id' => $actor->id,
                'allocation' => json_encode($plan, JSON_THROW_ON_ERROR),
                'transactions' => json_encode($transactions, JSON_THROW_ON_ERROR),
                'amount' => $fund->amount, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('team_competition_award_funds')->where('competition_id', $competition->id)
                ->update(['status' => 'distributed', 'updated_at' => now()]);
            app(TeamCompetitionObligations::class)->releaseFinanciallyCleared($competition);
            return ['amount' => (int) $fund->amount, 'awards' => count($plan)];
        }, 3);
    }

    /** Validate recorded recipients, amounts, origin and ledger references before clearance. */
    public function assertDistributed(Competition $competition): void
    {
        $fund = app(TeamCompetitionAwardFunding::class)->assertFunded($competition, 'distributed');
        $row = DB::table('team_competition_award_distributions')->where('competition_id', $competition->id)->lockForUpdate()->first();
        if (!$fund || !$row || (int) $row->amount !== (int) $fund->amount
            || (int) $row->actor_id !== (int) $fund->organizer_id) {
            $this->fail('سابقه توزیع جایزه معتبر نیست.');
        }
        $plan = json_decode($row->allocation, true, 512, JSON_THROW_ON_ERROR);
        $transactions = json_decode($row->transactions, true, 512, JSON_THROW_ON_ERROR);
        $choices = [];
        foreach ($plan as $award) {
            $choices[$award['rank']] = ['mode' => $award['mode'], 'shares' => $award['shares']];
        }
        if ($this->canonicalAllocation($plan) !== $this->canonicalAllocation(app(TeamCompetitionAwardPlan::class)->build($competition, $choices))
            || array_sum(array_column($plan, 'amount')) !== (int) $fund->amount) {
            $this->fail('تخصیص ثبت‌شده جایزه معتبر نیست.');
        }
        $expected = [];
        // Rebuild the validated plan to restore numeric share ordering lost by JSON storage.
        foreach (app(TeamCompetitionAwardPlan::class)->build($competition, $choices) as $award) {
            if ($award['mode'] === 'team') {
                $expected[] = ['kind' => 'team', 'recipient' => $award['team_id'], 'amount' => $award['amount'], 'participant' => $award['participant_id']];
            } else {
                foreach ($award['shares'] as $id => $amount) {
                    $expected[] = ['kind' => 'personal', 'recipient' => $id, 'amount' => $amount, 'participant' => $award['participant_id']];
                }
            }
        }
        if (count($expected) !== count($transactions)) {
            $this->fail('تعداد تراکنش‌های جایزه ناسازگار است.');
        }
        $seen = [];
        foreach ($expected as $index => $item) {
            $tx = $transactions[$index];
            $key = ($tx['kind'] ?? '').':'.($tx['id'] ?? '');
            if (isset($seen[$key]) || ($tx['kind'] ?? null) !== $item['kind']
                || (int) ($tx['recipient'] ?? 0) !== $item['recipient']
                || (int) ($tx['amount'] ?? 0) !== $item['amount'] || empty($tx['id'])) {
                $this->fail('مرجع تراکنش جایزه معتبر نیست.');
            }
            $seen[$key] = true;
            if ($item['kind'] === 'team') {
                $entry = DB::table('team_wallet_entries')->where('id', $tx['id'])->lockForUpdate()->first();
                $reference = 'competition-award:'.$item['participant'];
                if (!$entry || (int) $entry->team_id !== $item['recipient']
                    || (int) $entry->actor_id !== (int) $row->actor_id || $entry->kind !== 'credit'
                    || $entry->source_kind !== 'personal' || (int) $entry->source_user_id !== (int) $fund->organizer_id
                    || $entry->source_team_id !== null || $entry->reference !== $reference || $entry->operation_key !== $reference
                    || (int) $entry->amount !== $item['amount'] || (int) $entry->available_delta !== $item['amount']
                    || (int) $entry->reserved_delta !== 0 || $entry->reservation_id !== null) {
                    $this->fail('تراکنش جایزه کیف پول تیم معتبر نیست.');
                }
            } else {
                $entry = WalletTransaction::query()->lockForUpdate()->find($tx['id']);
                if (!$entry || (int) $entry->user_id !== $item['recipient']
                    || (int) $entry->type !== WalletTransaction::CREDIT || (string) $entry->amount !== $item['amount'].'.00'
                    || (int) $entry->transactionable_id !== (int) $competition->id
                    || $entry->transactionable_type !== morphName($competition)
                    || data_get(json_decode($entry->data, true), 'team_award_participant') !== $item['participant']) {
                    $this->fail('تراکنش جایزه کیف پول شخصی معتبر نیست.');
                }
            }
        }
    }

    /** MySQL JSON normalizes object key order. Preserve scalar types and list ordering. */
    private function canonicalAllocation(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = $this->canonicalAllocation($item);
            }
        }
        unset($item);

        return $value;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['awards' => $message]);
    }
}
