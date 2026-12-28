<?php

namespace App\Services\Team;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Independent official-roster lock contract. Only trusted competition domain
 * code may acquire or release locks; no public endpoints exist in this phase.
 */
class TeamRosterLocks
{
    public function __construct(private TeamSettings $settings)
    {
    }

    public function assertMayJoin(User $member, Team $team): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Roster checks require the membership transaction.');
        }
        if (DB::table('team_roster_locks')->where('user_id', $member->id)
            ->where('game_id', $team->game_id)->where('team_id', '!=', $team->id)
            ->whereNull('released_at')->lockForUpdate()->first(['id'])) {
            $this->fail('An official roster in another team prevents admission.');
        }
    }

    public function assertMayCreateMembership(User $member, int $gameId): void
    {
        if (DB::transactionLevel() === 0) {
            throw new \LogicException('Roster checks require the membership transaction.');
        }
        if (DB::table('team_roster_locks')->where('user_id', $member->id)
            ->where('game_id', $gameId)->whereNull('released_at')->lockForUpdate()->first(['id'])) {
            $this->fail('عضویت در فهرست رسمی مسابقات مانع عضویت در تیم جدید است.');
        }
    }

    public function acquire(User $member, Team $team, string $reference): void
    {
        $this->mutate($member, $team, $reference, false);
    }

    public function release(User $member, Team $team, string $reference): void
    {
        $this->mutate($member, $team, $reference, true);
    }

    private function mutate(User $member, Team $team, string $reference, bool $release): void
    {
        if (!$member->exists || !$team->exists || trim($reference) === '' || strlen($reference) > 100) {
            $this->fail('Invalid roster reference.');
        }

        DB::transaction(function () use ($member, $team, $reference, $release): void {
            $game = $this->settings->lockGameAndSettings($team->game()->firstOrFail())['game'];
            $member = User::withTrashed()->lockForUpdate()->findOrFail($member->id);
            $team = Team::query()->lockForUpdate()->findOrFail($team->id);
            $row = DB::table('team_roster_locks')->where('user_id', $member->id)
                ->where('roster_reference', $reference)->lockForUpdate()->first();
            if ($row && (int) $row->team_id !== (int) $team->id) {
                $this->fail('Roster reference belongs to another team.');
            }
            if ($release) {
                if (!$row) {
                    $this->fail('Unknown roster reference.');
                }
                if ($row->released_at === null) {
                    DB::table('team_roster_locks')->where('id', $row->id)
                        ->update(['released_at' => now(), 'updated_at' => now()]);
                }

                return;
            }
            if ($row) {
                if ($row->released_at !== null) {
                    $this->fail('A released roster reference cannot be reused.');
                }

                return;
            }
            if (!$team->isActive()) {
                $this->fail('Only active teams may register new roster entries.');
            }
            $this->assertMayJoin($member, $team);
            if (!DB::table('team_memberships')->where('team_id', $team->id)->where('user_id', $member->id)->lockForUpdate()->first(['id'])) {
                $this->fail('Only a current member can enter an official roster.');
            }
            DB::table('team_roster_locks')->insert([
                'team_id' => $team->id, 'game_id' => $game->id, 'user_id' => $member->id,
                'roster_reference' => $reference, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['membership' => $message]);
    }
}
