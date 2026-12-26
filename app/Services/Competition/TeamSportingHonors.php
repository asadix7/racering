<?php

namespace App\Services\Competition;

use App\Enums\CompetitionStatus;
use App\Models\Competition\Competition;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TeamSportingHonors
{
    /** Called only by the authorized sporting completion transaction. */
    public function record(Competition $competition): void
    {
        if (DB::transactionLevel() === 0 || !$competition->is_team
            || (int) $competition->status !== CompetitionStatus::FINISHED || !$competition->end_at) {
            throw new \LogicException('A finished team competition transaction is required.');
        }
        $ranked = $competition->participants()->whereNotNull('placement')->where('placement', '>', 0)
            ->orderBy('placement')->lockForUpdate()->get();
        if ($ranked->isEmpty() || $ranked->pluck('placement')->unique()->count() !== $ranked->count()) {
            $this->fail();
        }
        $records = [];
        foreach ($ranked as $participant) {
            if (!$participant->isTeam() || !$participant->team
                || (int) $participant->team->game_id !== (int) $competition->game_id
                || (int) $participant->getRawOriginal('status') === \App\Enums\ParticipantStatus::CANCELED) {
                $this->fail();
            }
            $teamId = (int) $participant->participant_id;
            $rank = (int) $participant->placement;
            $medal = [1 => 'gold', 2 => 'silver', 3 => 'bronze'][$rank] ?? null;
            $base = ['competition_id' => $competition->id, 'team_id' => $teamId,
                'placement' => $rank, 'medal' => $medal];
            $records['team:'.$teamId] = $base + ['subject_kind' => 'team', 'subject_id' => $teamId];
            // Historical match participation is independent of membership changes.
            $results = DB::table('team_sporting_results')->where('competition_id', $competition->id)
                ->where(fn ($q) => $q->where('host_team_id', $teamId)->orWhere('guest_team_id', $teamId))->get();
            foreach ($results as $result) {
                $players = json_decode((int) $result->host_team_id === $teamId ? $result->host_players : $result->guest_players, true, 512, JSON_THROW_ON_ERROR);
                foreach ($players as $id) {
                    $key = 'player:'.$id;
                    if (isset($records[$key]) && $records[$key]['team_id'] !== $teamId) {
                        $this->fail();
                    }
                    $records[$key] = $base + ['subject_kind' => 'player', 'subject_id' => $id];
                }
            }
        }
        foreach ($records as $record) {
            $existing = DB::table('team_sporting_honors')->where([
                'competition_id' => $competition->id, 'subject_kind' => $record['subject_kind'],
                'subject_id' => $record['subject_id'],
            ])->lockForUpdate()->first();
            if ($existing) {
                if ((int) $existing->team_id !== $record['team_id']
                    || (int) $existing->placement !== $record['placement'] || $existing->medal !== $record['medal']) {
                    $this->fail();
                }
                continue;
            }
            DB::table('team_sporting_honors')->insert($record + ['created_at' => now()]);
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['honors' => 'سوابق افتخارات مسابقه تیمی معتبر نیست.']);
    }
}
