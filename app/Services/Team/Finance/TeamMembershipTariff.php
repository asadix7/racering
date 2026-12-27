<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnexpectedValueException;

/**
 * Internal tariff foundation (07.2a). A revision is an immutable price quote,
 * not a payment or an entitlement. No public activation or membership changes.
 */
final class TeamMembershipTariff
{
    public function __construct(private TeamSettings $settings)
    {
    }

    /** @return array{revision_id: int, amount: int} Whole tomans; zero is free. */
    public function quote(Team $team): array
    {
        $this->assertInternal($team);

        return $this->current($team);
    }

    /** Public directory projection: one bounded query for the current page; no audit payload leaves this service. */
    public function publicAmounts(iterable $teams): array
    {
        $scopes = [];
        $amounts = [];
        foreach ($teams as $team) {
            $this->assertInternal($team);
            $scopes[$this->scope($team)] = $team->getKey();
            $amounts[$team->getKey()] = 0;
        }
        if ($scopes === []) {
            return [];
        }
        $latest = DB::table('team_setting_revisions')->whereIn('scope', array_keys($scopes))
            ->groupBy('scope')->selectRaw('MAX(id) as id');
        foreach (DB::table('team_setting_revisions')->whereIn('id', $latest)->get(['scope','new_values']) as $row) {
            $amounts[$scopes[$row->scope]] = $this->decodeAmount($row->new_values);
        }
        return $amounts;
    }

    /** Current read for callers already holding settings, game and team locks. */
    public function lockedQuote(Team $team): array
    {
        $this->assertInternal($team);
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('A locked tariff quote requires a transaction.');
        }

        return $this->current($team, true);
    }

    /**
     * Only the current owner can set a tariff. Compare the displayed revision
     * under the same game/settings/user/team lock order as membership writes.
     *
     * @return array{revision_id: int, amount: int}
     */
    public function configure(User $actor, Team $team, mixed $amount, mixed $expectedRevision): array
    {
        $this->assertInternal($team);
        if (!$actor->exists) {
            throw new AuthorizationException();
        }
        Gate::forUser($actor)->authorize('update', $team);
        if (!is_int($amount) || $amount < 0 || $amount > TeamWalletLedger::MAX_AMOUNT) {
            throw ValidationException::withMessages(['amount' => 'مبلغ عضویت باید عدد صحیح به تومان باشد.']);
        }
        if (!is_int($expectedRevision) || $expectedRevision < 0) {
            throw ValidationException::withMessages(['revision' => 'نسخه تعرفه معتبر نیست.']);
        }

        return DB::transaction(function () use ($actor, $team, $amount, $expectedRevision): array {
            $context = $this->settings->lockGameAndSettings($team->game()->firstOrFail());
            $game = $context['game'];
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            Gate::forUser($actor)->authorize('update', $team);
            if (!$game->teams_enabled || !$game->publish || (int) $team->game_id !== (int) $game->id) {
                throw ValidationException::withMessages(['team' => 'تنظیم تعرفه برای این تیم در دسترس نیست.']);
            }

            $current = $this->current($team, true);
            if ($current['revision_id'] !== $expectedRevision) {
                throw ValidationException::withMessages(['revision' => 'تعرفه تغییر کرده است. اطلاعات را دوباره دریافت کنید.']);
            }
            if ($current['amount'] === $amount) {
                return $current;
            }
            $limits = $context['settings'];
            if ($amount !== 0 && ($amount < $limits['annual_fee_min'] || $amount > $limits['annual_fee_max'])) {
                throw ValidationException::withMessages(['amount' => 'مبلغ عضویت خارج از بازه مجاز است.']);
            }

            $id = DB::table('team_setting_revisions')->insertGetId([
                'scope' => $this->scope($team),
                'actor_id' => $actor->id,
                'old_values' => json_encode(['annual_fee' => $current['amount']], JSON_THROW_ON_ERROR),
                'new_values' => json_encode(['annual_fee' => $amount], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            app(TeamMembershipNotifications::class)->tariffChanged($team, $amount);
            app(\App\Services\Team\TeamRealtime::class)->publicChanged($team);

            return ['revision_id' => (int) $id, 'amount' => $amount];
        }, 3);
    }

    /** @return array{revision_id: int, amount: int} */
    private function current(Team $team, bool $lock = false): array
    {
        $query = DB::table('team_setting_revisions')->where('scope', $this->scope($team))->orderByDesc('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $revision = $query->first(['id', 'new_values']);
        if (!$revision) {
            return ['revision_id' => 0, 'amount' => 0];
        }
        return ['revision_id' => (int) $revision->id, 'amount' => $this->decodeAmount($revision->new_values)];
    }

    private function decodeAmount(string $json): int
    {
        $values = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $amount = $values['annual_fee'] ?? null;
        if (!is_int($amount) || $amount < 0 || $amount > TeamWalletLedger::MAX_AMOUNT) {
            throw new UnexpectedValueException('Invalid stored membership tariff.');
        }

        return $amount;
    }

    private function scope(Team $team): string
    {
        return 'teams.membership.tariff.'.$team->getKey();
    }

    private function assertInternal(Team $team): void
    {
        if (!$team->exists) {
            throw new AuthorizationException();
        }
    }
}
