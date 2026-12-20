<?php

namespace App\Services\Team;

use App\Events\TeamDashboardUpdated;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

/** Queue a minimal refresh hint, never membership or OTP data. */
class TeamRealtime
{
    /** @param list<int> $extraUserIds */
    public function teamChanged(Team $team, array $extraUserIds = [], bool $managersOnly = false): void
    {
        $members = DB::table('team_memberships')->where('team_id', $team->id);
        if ($managersOnly) {
            $members->whereNotNull('captain_priority')
                ->whereBetween('captain_priority', [1, 3])
                ->whereJsonContains('captain_permissions', \App\Enums\TeamCaptainPermission::ManageMembership->value);
        }
        $this->usersChanged(array_merge([(int) $team->owner_id], $extraUserIds, $members->pluck('user_id')->all()));
    }

    /** @param array<int, int|string> $userIds */
    public function usersChanged(array $userIds): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), fn (int $id) => $id > 0)));
        if ($ids === []) {
            return;
        }
        sort($ids);
        $publish = static function () use ($ids): void {
            foreach (array_chunk($ids, 100) as $chunk) {
                // A transport/queue failure must not misreport a committed write.
                // HTTP reload remains available. No sensitive event payload.
                rescue(fn () => TeamDashboardUpdated::dispatch($chunk));
            }
        };
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($publish);
        } else {
            $publish();
        }
    }
}
