<?php

namespace App\Services\Team;

use App\Models\Team;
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
                        $team = Team::find($row->team_id);
                        if ($team) {
                            app(TeamRealtime::class)->teamChanged($team, [(int) $row->user_id, (int) $row->actor_id], true);
                        }
                    } else {
                        app(TeamRealtime::class)->usersChanged([(int) $row->owner_id, (int) $row->member_id]);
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
        return $this->expireChallenges('team_membership_transfers', $limit, ['code_digest' => null], ['user_id']);
    }

    public function expireOwnershipTransfers(int $limit = 500): int
    {
        return $this->expireChallenges('team_ownership_transfers', $limit, ['owner_code_digest' => null, 'recipient_code_digest' => null], ['owner_id', 'recipient_id']);
    }

    /** Only rows actually changed by this worker generate a refresh. */
    private function expireChallenges(string $table, int $limit, array $clear, array $participants): int
    {
        $cutoff = now();
        $ids = DB::table($table)->whereIn('status', ['sending', 'pending'])
            ->where('expires_at', '<=', $cutoff)->orderBy('expires_at')->orderBy('id')
            ->limit(max(1, min($limit, 1000)))->pluck('id');
        $count = 0;
        foreach ($ids as $id) {
            $changed = DB::transaction(function () use ($table, $id, $cutoff, $clear, $participants): bool {
                $row = DB::table($table)->where('id', $id)->whereIn('status', ['sending', 'pending'])
                    ->where('expires_at', '<=', $cutoff)->lockForUpdate()->first();
                if (!$row) {
                    return false;
                }
                DB::table($table)->where('id', $id)->update(array_merge($clear, ['status' => 'expired', 'updated_at' => now()]));
                app(TeamRealtime::class)->usersChanged(array_map(fn (string $column) => (int) $row->{$column}, $participants));

                return true;
            }, 3);
            $count += (int) $changed;
        }

        return $count;
    }
}
