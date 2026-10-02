<?php

declare(strict_types=1);

namespace App\UniversalRanking;

use InvalidArgumentException;

class GameMatch
{
    /** @param Participant[] $participants */
    public function __construct(
        public $mode,
        public array $participants,
        public GameConfig $config = new GameConfig(),
        public bool $prizeLocked = true,
        public float $prizeAmount = 0.0,
        public array $meta = []        // e.g. ['mov'=>2, 'home'=>playerId, 'latencyPenalty'=>playerId, 'pointsA'=>3,'pointsB'=>0]
    ) {
        if ($this->mode === MatchMode::HEAD_TO_HEAD && count($participants) !== 2) {
            throw new InvalidArgumentException('HEAD_TO_HEAD requires exactly 2 participants.');
        }
        if ($this->mode === MatchMode::TEAM_VS_TEAM && $this->teamCount() !== 2) {
            throw new InvalidArgumentException('TEAM_VS_TEAM requires exactly 2 teams.');
        }
        if ($this->mode === MatchMode::FFA && count($participants) < 3) {
            throw new InvalidArgumentException('FFA requires 3+ participants.');
        }
        if ($this->mode === MatchMode::FFA) {
            // Ensure participants are sorted by rank ascending (1 is best)
            usort($this->participants, fn($a,$b) => $a->rank <=> $b->rank);
        }
    }

    /** @return string[] */
    public function playerIds(): array
    { return array_map(fn($p) => $p->playerId, $this->participants); }

    /** @return array{0:Participant[],1:Participant[]} */
    public function teams(): array
    {
        $grouped = [];
        foreach ($this->participants as $p) {
            $key = $p->teamId ?? 'team';
            if (!isset($grouped[$key])) $grouped[$key] = [];
            $grouped[$key][] = $p;
        }
        if (count($grouped) !== 2) {
            throw new InvalidArgumentException('TEAM_VS_TEAM expects exactly 2 teams.');
        }
        return array_values($grouped);
    }

    public function teamCount(): int
    {
        $ids = [];
        foreach ($this->participants as $p) { $ids[$p->teamId ?? 'team'] = true; }
        return count($ids);
    }

    public function maxRepeats(): int
    { return max(0, max(array_map(fn($p) => $p->repeats, $this->participants))); }
}
