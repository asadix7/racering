<?php

namespace App\Services\Team;

use Illuminate\Support\Facades\DB;

class TeamMembershipExpiry
{
    /**
     * Expire a bounded set per run. Each row is independently locked and
     * rechecked; acceptance and expiry cannot both win.
     * @return array{requests: int, offers: int}
     */
    public function run(int $limit = 500): array
    {
        $cutoff = now();
        $counts = ['requests' => 0, 'offers' => 0];
        foreach (['requests' => 'team_membership_requests', 'offers' => 'team_creation_offers'] as $kind => $table) {
            $ids = DB::table($table)->whereIn('status', $kind === 'requests' ? ['pending', 'transfer_ready'] : ['pending'])->where('expires_at', '<=', $cutoff)
                ->orderBy('expires_at')->orderBy('id')->limit(max(1, min($limit, 1000)))->pluck('id');
            foreach ($ids as $id) {
                $changed = DB::transaction(function () use ($id, $table, $kind, $cutoff): bool {
                    $row = DB::table($table)->where('id', $id)->whereIn('status', $kind === 'requests' ? ['pending', 'transfer_ready'] : ['pending'])
                        ->where('expires_at', '<=', $cutoff)->lockForUpdate()->first();
                    if (!$row) {
                        return false;
                    }
                    DB::table($table)->where('id', $id)->update(['status' => 'expired', 'updated_at' => now()]);
                    if ($kind === 'requests') {
                        DB::table('team_membership_events')->insert([
                            'team_id' => $row->team_id,
                            'user_id' => $row->user_id,
                            'actor_id' => $row->actor_id,
                            'request_id' => $row->id,
                            'event' => 'expired',
                            'details' => json_encode(['source' => 'system', 'reason' => 'deadline'], JSON_THROW_ON_ERROR),
                            'created_at' => now(),
                        ]);
                    }

                    return true;
                }, 3);
                if ($changed) {
                    $counts[$kind]++;
                }
            }
        }

        return $counts;
    }

    public function expireTransfers(int $limit = 500): int
    {
        $cutoff = now();
        $query = DB::table('team_membership_transfers')->whereIn('status', ['sending', 'pending'])
            ->where('expires_at', '<=', $cutoff);
        $ids = (clone $query)->orderBy('expires_at')->orderBy('id')->limit(max(1, min($limit, 1000)))->pluck('id');

        return DB::table('team_membership_transfers')->whereIn('id', $ids)
            ->whereIn('status', ['sending', 'pending'])->where('expires_at', '<=', $cutoff)
            ->update(['status' => 'expired', 'code_digest' => null, 'updated_at' => now()]);
    }
    public function expireOwnershipTransfers(int $limit = 500): int
    {
        $cutoff = now();
        $ids = DB::table('team_ownership_transfers')->whereIn('status', ['sending', 'pending'])
            ->where('expires_at', '<=', $cutoff)->orderBy('expires_at')->orderBy('id')
            ->limit(max(1, min($limit, 1000)))->pluck('id');

        return DB::table('team_ownership_transfers')->whereIn('id', $ids)
            ->whereIn('status', ['sending', 'pending'])->where('expires_at', '<=', $cutoff)
            ->update(['status' => 'expired', 'owner_code_digest' => null, 'recipient_code_digest' => null, 'updated_at' => now()]);
    }
}
