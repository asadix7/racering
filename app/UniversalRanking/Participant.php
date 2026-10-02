<?php

declare(strict_types=1);

namespace App\UniversalRanking;

final class Participant
{
    public function __construct(
        public string $playerId,
        public ?string $teamId = null,
        public int $points = 0,   // 3/1/0 for h2h/team. For FFA, ignored; use rank.
        public int $rank = 0,     // FFA rank (1 best). For h2h/team, ignore.
        public int $repeats = 0   // repeated meetings today vs same opp/team
    ) {}
}
