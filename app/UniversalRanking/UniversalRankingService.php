<?php

declare(strict_types=1);

namespace App\UniversalRanking;

use InvalidArgumentException;

final class UniversalRankingService
{
    // ===== Helpers =====
    private function expected(float $my, float $opp, float $D): float
    { return 1.0 / (1.0 + pow(10.0, ($opp - $my) / $D)); }

    private function pointsToNorm(int $points, float $myRating, float $oppRating, GameConfig $cfg): float
    {
        if ($points === 1) {
            $diff = $oppRating - $myRating;
            if ($diff >= $cfg->drawDiffThreshold) return $cfg->drawBiasWeaker;
            if ($diff <= -$cfg->drawDiffThreshold) return $cfg->drawBiasStronger;
            return 0.5;
        }
        return $points === 3 ? 1.0 : 0.0;
    }

    private function baseK(string $level, int $gamesPlayed, GameConfig $cfg): float
    {
        $K = $cfg->levelK[$level] ?? $cfg->levelK['default'];
        if ($gamesPlayed <= $cfg->provisionalGames) $K *= $cfg->provisionalMult;
        return $K;
    }

    private function teamBaseK(array $team, array $levels, array $games, GameConfig $cfg): float
    {
        $Ks = [];
        foreach ($team as $p) {
            $Ks[] = $this->baseK($levels[$p->playerId], $games[$p->playerId], $cfg);
        }
        return $this->geometricMean($Ks);
    }

    private function prizeFactor(float $amount, GameConfig $cfg): float
    {
        $br = $cfg->prizeBrackets;
        if (!is_array($br) || empty($br)) return 1.0;
        krsort($br, SORT_NUMERIC); // ensure descending by threshold
        foreach ($br as $min => $mult) {
            if ($amount >= (float)$min) return (float)$mult;
        }
        return 1.0;
    }

    private function repeatMultiplier(int $rep1, int $rep2, GameConfig $cfg): float
    {
        $n = max(0, max($rep1, $rep2));
        $m = pow($cfg->repeatDecay, $n);
        return max($cfg->repeatMin, $m);
    }

    private function movMultiplier(GameMatch $m): float
    {
        $mov = $m->meta['mov'] ?? null; // e.g., goal difference, frames, rounds
        if (!is_numeric($mov)) return 1.0;
        $mov = max(0.0, (float)$mov);
        return 1.0 + $m->config->movAlpha * min($mov, $m->config->movCap);
    }

    private function effectiveRating(float $r, GameMatch $m, Participant $me): float
    {
        $offset = 0.0;
        // single-player home advantage
        if (($m->meta['home'] ?? null) === $me->playerId) {
            $offset += $m->config->homeAdvantage;
        }
        // team home advantage
        if (($m->meta['homeTeam'] ?? null) !== null && ($me->teamId ?? null) === $m->meta['homeTeam']) {
            $offset += $m->config->homeAdvantage;
        }
        // latency penalty per player (for online formats)
        if (($m->meta['latencyPenalty'] ?? null) === $me->playerId) {
            $offset -= $m->config->latencyPenalty;
        }
        return $r + $offset;
    }

    private function teamRating(array $team, array $ratings, GameMatch $m): float
    {
        if (empty($team)) return 0.0;
        $sum = 0.0;
        foreach ($team as $p) { $sum += $this->effectiveRating((float)$ratings[$p->playerId], $m, $p); }
        return $sum / count($team);
    }

    private function applyDailyCapZeroSum(array $deltas, array $gains, float $cap): array
    {
        if ($cap <= 0) return $deltas;
        $clamped = $deltas;
        foreach ($clamped as $pid => $d) {
            if ($d > 0) {
                $left = max(0.0, $cap - (float)($gains[$pid] ?? 0.0));
                $clamped[$pid] = min($d, $left);
            }
        }
        $sum = array_sum($clamped);
        if (abs($sum) < 1e-9) return $clamped;
        // distribute correction across negatives proportionally
        $negIdx = array_filter(array_keys($clamped), fn($pid) => $clamped[$pid] < 0);
        $negTotalAbs = 0.0; foreach ($negIdx as $pid) { $negTotalAbs += abs($clamped[$pid]); }
        if ($negTotalAbs > 0) {
            foreach ($negIdx as $pid) {
                $share = (abs($clamped[$pid]) / $negTotalAbs) * (-$sum);
                $clamped[$pid] += $share;
            }
        } else {
            arsort($clamped); $topPid = array_key_first($clamped); $clamped[$topPid] -= $sum;
        }
        return $clamped;
    }


    private function applyUpsetFloorZeroSumTeam(array $deltas, array $teamA, array $teamB, float $rA, float $rB, int $pA, int $pB, GameConfig $cfg): array
    {
        // If underdog (A) wins
        if (($rA + $cfg->surpriseDiff) <= $rB && $pA === 3) {
            $nA = max(1, count($teamA));
            $perMin = $cfg->surpriseMinAbs / $nA;
            foreach ($teamA as $p) {
                $pid = $p->playerId;
                $deltas[$pid] = max($deltas[$pid] ?? 0.0, $perMin);
            }
            // Rebalance zero-sum: subtract equally from team B
            $sum = array_sum($deltas);
            if (abs($sum) > 1e-9 && count($teamB) > 0) {
                $adj = -$sum / count($teamB);
                foreach ($teamB as $p) {
                    $deltas[$p->playerId] = ($deltas[$p->playerId] ?? 0.0) + $adj;
                }
            }
        }
        // If underdog (B) wins
        if (($rB + $cfg->surpriseDiff) <= $rA && $pB === 3) {
            $nB = max(1, count($teamB));
            $perMin = $cfg->surpriseMinAbs / $nB;
            foreach ($teamB as $p) {
                $pid = $p->playerId;
                $deltas[$pid] = max($deltas[$pid] ?? 0.0, $perMin);
            }
            $sum = array_sum($deltas);
            if (abs($sum) > 1e-9 && count($teamA) > 0) {
                $adj = -$sum / count($teamA);
                foreach ($teamA as $p) {
                    $deltas[$p->playerId] = ($deltas[$p->playerId] ?? 0.0) + $adj;
                }
            }
        }
        return $deltas;
    }

    private function geometricMean(array $values): float
    {
        $vals = array_values(array_filter($values, fn($v) => $v > 0));
        if (empty($vals)) return 1.0;
        $logSum = 0.0; foreach ($vals as $v) { $logSum += log($v); }
        return exp($logSum / count($vals));
    }

    private function initialRating(string $level, GameConfig $cfg): int
    { return (int)($cfg->levelInit[$level] ?? $cfg->levelInit['default']); }

    private function autoDetectLevel(array $history): string
    {
        $wins = 0; foreach ($history as $h) { if (is_array($h) && (($h['points'] ?? null) === 3)) $wins++; }
        return match (true) { $wins >= 3 => 'حرفه‌ای', $wins === 2 => 'نیمه‌حرفه‌ای', default => 'آماتور' };
    }

    // ===== Public API =====
    /**
     * Process a match (H2H/Team/FFA) and update ladders.
     * @return array{ratings:array,games:array,gains:array,levels:array}
     */
    public function processMatch(
        GameMatch $match,
        array $ratings,
        array $games,
        array $gains,
        array $levels,
        array $histories = []
    ): array {
        if (!$match->prizeLocked && $match->prizeAmount >= 1_000_000) {
            return compact('ratings','games','gains','levels');
        }

        foreach ($match->playerIds() as $pid) {
            $levels[$pid]  = $levels[$pid] ?? $this->autoDetectLevel($histories[$pid] ?? []);
            $ratings[$pid] = (float)($ratings[$pid] ?? $this->initialRating($levels[$pid], $match->config));
            $games[$pid]   = (int)($games[$pid] ?? 0);
            $gains[$pid]   = (float)($gains[$pid] ?? 0.0);
        }

        return match ($match->mode) {
            MatchMode::HEAD_TO_HEAD => $this->updateHeadToHead($match, $ratings, $games, $gains, $levels),
            MatchMode::TEAM_VS_TEAM => $this->updateTeamVsTeam($match, $ratings, $games, $gains, $levels),
            MatchMode::FFA          => $this->updateFFA($match, $ratings, $games, $gains, $levels),
        };
    }

    private function updateHeadToHead(GameMatch $m, array $ratings, array $games, array $gains, array $levels): array
    {
        [$p1, $p2] = [$m->participants[0], $m->participants[1]];

        // Validate points values and consistency (0/1/3 and (3,0)/(0,3)/(1,1))
        $valid = [0,1,3];
        if (!in_array($p1->points, $valid, true) || !in_array($p2->points, $valid, true)) {
            throw new InvalidArgumentException('H2H: points must be 0, 1 (draw), or 3.');
        }
        $okCombo = ($p1->points===3 && $p2->points===0) || ($p1->points===0 && $p2->points===3) || ($p1->points===1 && $p2->points===1);
        if (!$okCombo) {
            throw new InvalidArgumentException('H2H: points must be (3,0), (0,3), or (1,1).');
        }
        [$p1, $p2] = [$m->participants[0], $m->participants[1]];
        $r1 = $this->effectiveRating($ratings[$p1->playerId], $m, $p1);
        $r2 = $this->effectiveRating($ratings[$p2->playerId], $m, $p2);

        $E1 = $this->expected($r1, $r2, $m->config->eloD);
        $W1 = $this->pointsToNorm($p1->points, $r1, $r2, $m->config);
        $deltaBase = $W1 - $E1;

        $Kb1 = $this->baseK($levels[$p1->playerId], $games[$p1->playerId], $m->config);
        $Kb2 = $this->baseK($levels[$p2->playerId], $games[$p2->playerId], $m->config);
        $Kmatch = sqrt($Kb1 * $Kb2);
        $Keff = $Kmatch * $this->prizeFactor($m->prizeAmount, $m->config) * $this->repeatMultiplier($p1->repeats, $p2->repeats, $m->config) * $this->movMultiplier($m);

        $delta = $Keff * $deltaBase;
        $deltas = [ $p1->playerId =>  $delta, $p2->playerId => -$delta ];

        // upset minimum (zero-sum)
        $rA = $ratings[$p1->playerId];
        $rB = $ratings[$p2->playerId];
        if (($rA + $m->config->surpriseDiff) <= $rB && $p1->points === 3) {
            $deltas[$p1->playerId] = max($deltas[$p1->playerId], $m->config->surpriseMinAbs);
            $deltas[$p2->playerId] = -$deltas[$p1->playerId];
        } elseif (($rB + $m->config->surpriseDiff) <= $rA && $p1->points === 0) {
            $deltas[$p2->playerId] = min($deltas[$p2->playerId], -$m->config->surpriseMinAbs);
            $deltas[$p1->playerId] = -$deltas[$p2->playerId];
        }

        $deltas = $this->applyDailyCapZeroSum($deltas, $gains, $m->config->dailyCapPositive);

        foreach ($deltas as $pid => $d) { $ratings[$pid] += $d; $games[$pid] += 1; $gains[$pid] += max(0.0, $d); }
        return compact('ratings','games','gains','levels');
    }

    private function updateTeamVsTeam(GameMatch $m, array $ratings, array $games, array $gains, array $levels): array
    {
        [$A, $B] = $m->teams();
        $rA = $this->teamRating($A, $ratings, $m);
        $rB = $this->teamRating($B, $ratings, $m);
        $E_A = $this->expected($rA, $rB, $m->config->eloD);

        // infer team norm score from meta pointsA/pointsB (3/1/0)
        if (!isset($m->meta['pointsA'], $m->meta['pointsB'])) {
            throw new InvalidArgumentException('TEAM_VS_TEAM requires meta[pointsA] and meta[pointsB] (3/1/0).');
        }
        $pA = (int)($m->meta['pointsA']);
        $pB = (int)($m->meta['pointsB']);
        $valid = [0,1,3];
        if (!in_array($pA, $valid, true) || !in_array($pB, $valid, true)) {
            throw new InvalidArgumentException('TEAM_VS_TEAM: pointsA/pointsB must be 0/1/3.');
        }
        $okCombo = ($pA===3 && $pB===0) || ($pA===0 && $pB===3) || ($pA===1 && $pB===1);
        if (!$okCombo) {
            throw new InvalidArgumentException('TEAM_VS_TEAM: (pointsA,pointsB) must be (3,0), (0,3), or (1,1).');
        }
        $W_A = ($pA === 3 ? 1.0 : ($pA === 1 ? 0.5 : 0.0));
        $deltaTeam = ($W_A - $E_A);

        $KbA = $this->teamBaseK($A, $levels, $games, $m->config);
        $KbB = $this->teamBaseK($B, $levels, $games, $m->config);
        $Kmatch = sqrt($KbA * $KbB);
        $Keff = $Kmatch * $this->prizeFactor($m->prizeAmount, $m->config) * $this->repeatMultiplier($m->maxRepeats(), $m->maxRepeats(), $m->config) * $this->movMultiplier($m);

        $deltaTeam *= $Keff;
        $perA = $deltaTeam / max(1, count($A));
        $perB = -$deltaTeam / max(1, count($B));

        $deltas = [];
        foreach ($A as $p) { $deltas[$p->playerId] = $perA; }
        foreach ($B as $p) { $deltas[$p->playerId] = $perB; }

        
        // Apply team upset minimum (per-member) while preserving zero-sum
        $deltas = $this->applyUpsetFloorZeroSumTeam($deltas, $A, $B, $rA, $rB, $pA, $pB, $m->config);
$deltas = $this->applyDailyCapZeroSum($deltas, $gains, $m->config->dailyCapPositive);

        foreach ($deltas as $pid => $d) { $ratings[$pid] += $d; $games[$pid] += 1; $gains[$pid] += max(0.0, $d); }
        return compact('ratings','games','gains','levels');
    }

    private function updateFFA(GameMatch $m, array $ratings, array $games, array $gains, array $levels): array
    {
        $parts = $m->participants; $N = count($parts);
        if ($N < 3) throw new InvalidArgumentException('FFA requires 3+ participants.');

        $baseKs = [];
        foreach ($parts as $p) { $baseKs[$p->playerId] = $this->baseK($levels[$p->playerId], $games[$p->playerId], $m->config); }
        $Kmatch = $this->geometricMean($baseKs);
        $pairScale = 2.0 / ($N * ($N - 1));
        $KeffCommon = $Kmatch * $this->prizeFactor($m->prizeAmount, $m->config) * $this->repeatMultiplier($m->maxRepeats(), $m->maxRepeats(), $m->config) * $pairScale;

        $deltas = array_fill_keys(array_map(fn($p) => $p->playerId, $parts), 0.0);
        for ($i=0; $i<$N; $i++) {
            for ($j=$i+1; $j<$N; $j++) {
                $pi = $parts[$i]; $pj = $parts[$j];
                $ri = $this->effectiveRating($ratings[$pi->playerId], $m, $pi);
                $rj = $this->effectiveRating($ratings[$pj->playerId], $m, $pj);
                $Ei = $this->expected($ri, $rj, $m->config->eloD);
                $Wi = 1.0; // higher rank beats lower rank in pairwise view
                $delta = $KeffCommon * ($Wi - $Ei);
                $deltas[$pi->playerId] +=  $delta;
                $deltas[$pj->playerId] += -$delta;
            }
        }

        $deltas = $this->applyDailyCapZeroSum($deltas, $gains, $m->config->dailyCapPositive);

        foreach ($deltas as $pid => $d) { $ratings[$pid] += $d; $games[$pid] += 1; $gains[$pid] += max(0.0, $d); }
        return compact('ratings','games','gains','levels');
    }
}
