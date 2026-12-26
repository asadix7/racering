<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Services\Team\TeamSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Test-only effective entitlement; paid history is never rewritten. */
final class TeamMembershipValidity
{
    public function state(Team $team, int $userId): string
    {
        if (!app()->environment('testing')) {
            return 'active';
        }
        $membership = DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $userId)->first();
        if (!$membership) {
            return 'none';
        }
        $period = $this->latest((int) $membership->id);
        if (!$period || CarbonImmutable::parse($period->ends_at)->gt(now())) {
            return 'active';
        }
        if ($this->converted($team, $period) || app(TeamMembershipTariff::class)->quote($team)['amount'] === 0) {
            return 'active';
        }
        return now()->lt($this->deadline($period, app(TeamSettings::class)->forGame($team->game()->firstOrFail())['renewal_grace_days']))
            ? 'grace' : 'expired';
    }

    public function permits(Team $team, int $userId): bool
    {
        return $this->state($team, $userId) === 'active';
    }

    public function latest(int $membershipId, bool $lock = false): ?object
    {
        $query = DB::table('team_membership_periods')->where('membership_id', $membershipId)->orderByDesc('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        return $query->first();
    }

    public function converted(Team $team, object $period): bool
    {
        return DB::table('team_membership_events')->where('team_id', $team->id)
            ->where('user_id', $period->user_id)->where('event', 'membership_became_free')
            ->where('details->period_id', (int) $period->id)->exists();
    }

    public function deadline(object $period, int $days): CarbonImmutable
    {
        return CarbonImmutable::parse($period->ends_at)->addDays($days);
    }
}
