<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\Competition\Elimination\Matches;
use App\Models\Competition\Grouping\GroupMatch;
use App\Models\Competition\Leauge\LeagueMatch;
use App\Models\Participant;

class HeadToHeadResults
{
    public function forPlayers(array $userIds): array
    {
        $owners = Participant::where('participant_type', 'User')->whereIn('participant_id', $userIds)
            ->pluck('participant_id', 'id')->all();

        $queries = [];
        foreach ([new Matches(), new GroupMatch(), new LeagueMatch()] as $model) {
            $queries[] = $model->newQuery()->toBase()
                ->select('id', 'host_id', 'guest_id', 'winner')
                ->selectRaw('COALESCE(end_at, updated_at, start_at) AS played_at')
                ->where('status', MatchStatus::FINISHED->value)
                ->whereNotNull('host_id')->whereNotNull('guest_id')->whereNotNull('winner')
                ->where(function ($query) use ($owners) {
                    $query->whereIn('host_id', array_keys($owners))->orWhereIn('guest_id', array_keys($owners));
                });
        }

        $matches = $queries[0]->unionAll($queries[1])->unionAll($queries[2])
            ->orderByDesc('played_at')->orderByDesc('id');

        return $this->summarize($userIds, $owners, $owners ? $matches->cursor() : []);
    }

    public function summarize(array $userIds, array $owners, iterable $matches): array
    {
        $stats = array_fill_keys($userIds, ['W' => 0, 'D' => 0, 'L' => 0, 'recent' => []]);
        $pairs = [];
        foreach ($matches as $match) {
            $host = $owners[$match->host_id] ?? null;
            $guest = $owners[$match->guest_id] ?? null;
            if ($host === $guest || !in_array($match->winner, [$match->host_id, $match->guest_id, 'tie'], true)) {
                continue;
            }

            foreach ([[$host, $guest, $match->host_id], [$guest, $host, $match->guest_id]] as [$player, $opponent, $slot]) {
                if ($player === null) {
                    continue;
                }
                $result = $match->winner === 'tie' ? 'D' : ($match->winner === $slot ? 'W' : 'L');
                $stats[$player][$result]++;
                if (count($stats[$player]['recent']) < 10) {
                    $stats[$player]['recent'][] = $result;
                }
                if ($opponent !== null) {
                    $pairs[$player][$opponent][$result] = ($pairs[$player][$opponent][$result] ?? 0) + 1;
                }
            }
        }

        return [$stats, $pairs];
    }
}
