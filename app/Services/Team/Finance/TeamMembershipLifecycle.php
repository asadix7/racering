<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamMembershipDeparture;
use App\Services\Team\TeamRealtime;
use App\Services\Team\TeamSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Bounded, repeatable worker; never performs refunds or dissolves teams. */
final class TeamMembershipLifecycle
{
    public function run(int $limit = 500): int
    {
        if (!app()->environment('testing')) {
            return 0;
        }
        $days = app(TeamSettings::class)->defaults()['renewal_grace_days'];
        $cutoff = now()->subDays($days);
        $ids = DB::table('team_membership_periods as p')
            ->join('team_memberships as m', 'm.id', '=', 'p.membership_id')
            ->join('teams as t', 't.id', '=', 'm.team_id')
            ->where('p.ends_at', '<=', now())
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('team_membership_periods as n')
                ->whereColumn('n.membership_id', 'p.membership_id')->whereColumn('n.id', '>', 'p.id'))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('team_membership_events as e')
                ->whereColumn('e.team_id', 'p.team_id')->whereColumn('e.user_id', 'p.user_id')
                ->where('e.event', 'membership_became_free')->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(e.details, '$.period_id')) AS UNSIGNED) = p.id"))
            ->where(function ($q) use ($cutoff) {
                $q->where('p.ends_at', '<=', $cutoff)
                    ->orWhereNotExists(fn ($e) => $e->selectRaw('1')->from('team_membership_events as e')
                        ->whereColumn('e.team_id', 'p.team_id')->whereColumn('e.user_id', 'p.user_id')
                        ->where('e.event', 'membership_grace')->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(e.details, '$.period_id')) AS UNSIGNED) = p.id"));
            })
            ->where(function ($q) {
                $q->where(function ($q) {
                    $q->whereColumn('m.user_id', '!=', 't.owner_id')
                        ->whereExists(fn ($o) => $o->selectRaw('1')->from('team_memberships as o')
                            ->whereColumn('o.team_id', 'm.team_id')->whereColumn('o.id', '!=', 'm.id'));
                })->orWhereNotExists(fn ($e) => $e->selectRaw('1')->from('team_membership_events as e')
                    ->whereColumn('e.team_id', 'p.team_id')->whereColumn('e.user_id', 'p.user_id')
                    ->where('e.event', 'membership_expiry_held')->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(e.details, '$.period_id')) AS UNSIGNED) = p.id"));
            })
            ->orderBy('p.ends_at')->orderBy('p.id')->limit(max(1, min($limit, 1000)))
            ->pluck('p.id');
        $count = 0;
        foreach ($ids as $id) {
            $count += (int) $this->process((int) $id);
        }
        return $count;
    }

    private function process(int $id): bool
    {
        $preview = DB::table('team_membership_periods')->find($id);
        $team = $preview ? Team::find($preview->team_id) : null;
        if (!$team) {
            return false;
        }
        return DB::transaction(function () use ($preview, $team, $id): bool {
            $context = app(TeamSettings::class)->lockGameAndSettings($team->game()->firstOrFail());
            $member = User::withTrashed()->lockForUpdate()->find($preview->user_id);
            $team = Team::query()->lockForUpdate()->find($team->id);
            if (!$member || !$team) {
                return false;
            }
            $membership = DB::table('team_memberships')->where('id', $preview->membership_id)
                ->where('team_id', $team->id)->where('user_id', $member->id)->lockForUpdate()->first();
            $validity = app(TeamMembershipValidity::class);
            $period = $membership ? $validity->latest((int) $membership->id, true) : null;
            if (!$period || (int) $period->id !== $id || CarbonImmutable::parse($period->ends_at)->gt(now())) {
                return false;
            }
            $recorded = fn (string $event) => DB::table('team_membership_events')->where('team_id', $team->id)
                ->where('user_id', $member->id)->where('event', $event)->where('details->period_id', $id)->exists();
            if ($recorded('membership_became_free')) {
                return false;
            }
            if (app(TeamMembershipTariff::class)->lockedQuote($team)['amount'] === 0) {
                $event = 'membership_became_free';
            } elseif (now()->lt($validity->deadline($period, $context['settings']['renewal_grace_days']))) {
                $event = 'membership_grace';
            } elseif ((int) $team->owner_id === (int) $member->id
                || !DB::table('team_memberships')->where('team_id', $team->id)->where('id', '!=', $membership->id)->lockForUpdate()->first(['id'])) {
                $event = 'membership_expiry_held';
            } else {
                $event = 'membership_expired';
            }
            if ($recorded($event)) {
                return false;
            }
            DB::table('team_membership_events')->insert([
                'team_id' => $team->id, 'user_id' => $member->id, 'actor_id' => $member->id,
                'event' => $event, 'details' => json_encode(['period_id' => $id,
                    'membership_id' => (int) $membership->id, 'source' => 'system'], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
            if ($event === 'membership_expired') {
                app(TeamMembershipDeparture::class)->detachLocked($member, $member, $team, 'expired_out');
            }
            if (!$member->trashed() && !$member->inactive && !$member->isFullyBlocked()) {
                app(TeamMembershipNotifications::class)->lifecycle($member, $team, $event,
                    $validity->deadline($period, $context['settings']['renewal_grace_days'])->toDateTimeString());
            }
            app(TeamRealtime::class)->teamChanged($team, [(int) $member->id]);
            app(TeamRealtime::class)->publicChanged($team);
            return true;
        }, 3);
    }
}
