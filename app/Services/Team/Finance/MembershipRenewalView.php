<?php

namespace App\Services\Team\Finance;

use App\Models\Team;
use App\Models\User;
use App\Services\Team\TeamSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Read-only projection of the viewer's own membership. Domain writes remain authoritative. */
final class MembershipRenewalView
{
    public function __construct(private TeamMembershipValidity $validity, private TeamMembershipTariff $tariffs, private TeamSettings $settings) {}

    public function forMember(Team $team, User $viewer): ?array
    {
        $membership = DB::table('team_memberships')->where('team_id', $team->id)
            ->where('game_id', $team->game_id)->where('user_id', $viewer->id)->first(['id']);
        if (!$membership) {
            return null;
        }
        $game = $team->game;
        $quote = $this->tariffs->quote($team);
        $period = $this->validity->latest((int) $membership->id);
        $now = CarbonImmutable::parse(now()->toDateTimeString());
        $enabled = $team->isActive() && $game && $game->teams_enabled && $game->publish;
        $converted = $period && $this->validity->converted($team, $period);
        $end = $period ? CarbonImmutable::parse($period->ends_at) : null;
        $start = $period ? CarbonImmutable::parse($period->starts_at) : null;
        $deadline = $period && $game ? $this->validity->deadline($period, $this->settings->forGame($game)['renewal_grace_days']) : null;
        $future = $start && $now->lt($start);
        $free = !$period || ($end && $now->gte($end) && ($converted || $quote['amount'] === 0));
        $state = match (true) {
            $free => 'free',
            $future => 'scheduled',
            $end && $now->lt($end) => 'active',
            $deadline && $now->lt($deadline) => 'grace',
            default => 'expired',
        };
        $canRenew = $enabled && $quote['amount'] > 0 && !$future
            && (!$period || $converted || ($deadline && $now->lt($deadline)));
        $nextStart = $canRenew ? ($end && $now->lt($end) ? $end : $now) : null;

        return [
            'state'=>$state, 'quote'=>$quote, 'previous'=>(int) ($period->id ?? 0),
            'starts_at'=>$start?->toDateTimeString(), 'ends_at'=>$end?->toDateTimeString(),
            'deadline'=>$deadline?->toDateTimeString(), 'can_renew'=>(bool) $canRenew,
            'enabled'=>(bool) $enabled, 'next_start'=>$nextStart?->toDateTimeString(),
            'next_end'=>$nextStart?->addYearNoOverflow()->toDateTimeString(),
            'balance'=>max(0,(int) $viewer->wallet),
        ];
    }
}
