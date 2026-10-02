<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class RankingService
{
    /**
     * Apply ranking changes for a head-to-head match where LOWER is BETTER.
     *
     * @param array $playerA ['id'=>int, 'rank'=>float, 'matches'=>int, 'today_improvement'=>float]  // improvement = total decrease in rank today
     * @param array $playerB ['id'=>int, 'rank'=>float, 'matches'=>int, 'today_improvement'=>float]
     * @param string $result 'A_WIN' | 'B_WIN' | 'DRAW'
     * @param int $repeatCount Number of prior matches between these two in your window
     * @param \Carbon\Carbon|string|null $playedAt
     *
     * @return array [
     *   'A' => ['delta_rank' => float, 'new_rank' => float, 'k'=>int, 'expected'=>float, 'wnorm'=>float, 'm'=>float],
     *   'B' => ['delta_rank' => float, 'new_rank' => float, 'k'=>int, 'expected'=>float, 'wnorm'=>float, 'm'=>float],
     * ]
     */
    public function applyMatch(
        array $playerA,
        array $playerB,
        string $result,
        int $repeatCount = 0,
        $playedAt = null
    ): array
    {
        $playedAt = $playedAt ? Carbon::parse($playedAt) : Carbon::now();

        // ---- 1) Convert ranking (lower better) to internal skill (higher better)
        $skillA =  $playerA['rank'];
        $skillB = $playerB['rank'];

        // ---- 2) Expected scores via Elo on SKILL values
        $expA = $this->expected($skillA, $skillB);
        $expB = $this->expected($skillB, $skillA);

        // ---- 3) Normalized results with draw bonus for weaker side
        [$wA, $wB] = $this->normalizedResults($result, $skillA, $skillB);
        dump($wA);
        dump($wB);
        // ---- 4) Dynamic K (with first-10 dampening)
        $kA = $this->kFactor($playerA['rank'], $playerA['matches']);
        $kB = $this->kFactor($playerB['rank'], $playerB['matches']);

        // ---- 5) Anti-farm multiplier
        $m = $this->antiFarmMultiplier($repeatCount);

        // ---- 6) Raw SKILL deltas (ΔS): win => positive, loss => negative
        $deltaSkillA = $kA * $m * ($wA - $expA);
        $deltaSkillB = $kB * $m * ($wB - $expB);
        dump($deltaSkillA);
        dump($deltaSkillB);
        if ($result != 'DRAW'){
            // ---- 7) Surprise-win minimum on SKILL, mirrored to keep mass
            [$deltaSkillA, $deltaSkillB] = $this->applySurpriseFloorSkill(
                $deltaSkillA, $deltaSkillB, $skillA, $skillB, $result
            );
        }
        else{
            [$deltaSkillA, $deltaSkillB] = [abs($deltaSkillA) , abs($deltaSkillB)];
        }
        // ---- 8) Map SKILL deltas back to RANK changes
        // rank_new = rank_old - ΔS  (because higher skill => smaller/better rank)
        $deltaRankA = -1.0 * $deltaSkillA;
        $deltaRankB = -1.0 * $deltaSkillB;

        // ---- 9) Daily improvement cap (max 50 rank points of DECREASE per day)
        $deltaRankA = $this->applyDailyImprovementCap($deltaRankA, $playerA['today_improvement'] ?? 0.0);
        $deltaRankB = $this->applyDailyImprovementCap($deltaRankB, $playerB['today_improvement'] ?? 0.0);

        // ---- 10) New ranks (lower is better)
        $newRankA = $this->roundRank($playerA['rank'] + $deltaRankA);
        $newRankB = $this->roundRank($playerB['rank'] + $deltaRankB);

        User::find($playerA['id'])->update(['rank'=>$newRankA]);
        User::find($playerB['id'])->update(['rank'=>$newRankB]);
        return [
            'A' => [
                'delta_rank'  => $this->roundDelta($deltaRankA),   // negative => better rank (moved toward #1)
                'new_rank'    => $newRankA,
                'k'           => $kA,
                'expected'    => round($expA, 4),
                'wnorm'       => round($wA, 4),
                'm'           => round($m, 4),
                'played_date' => $playedAt->toDateString(),
            ],
            'B' => [
                'delta_rank'  => $this->roundDelta($deltaRankB),
                'new_rank'    => $newRankB,
                'k'           => $kB,
                'expected'    => round($expB, 4),
                'wnorm'       => round($wB, 4),
                'm'           => round($m, 4),
                'played_date' => $playedAt->toDateString(),
            ],
        ];
    }

    // ====== Core Elo pieces (on SKILL space) ======

    public function expected(float $sA, float $sB): float
    {
        return 1.0 / (1.0 + pow(10.0, ($sB - $sA) / 400.0));
    }

    /**
     * Normalized results from 3–1–0 base with draw bonus for weaker side.
     * Weaker side is determined by LOWER SKILL; remember skill = -rank.
     */
    public function normalizedResults(string $result, float $skillA, float $skillB): array
    {
        if ($result === 'A_WIN') return [1.0, 0.0];
        if ($result === 'B_WIN') return [0.0, 1.0];

        // DRAW
        $base = 1.0 / 3.0;
        if ($skillA < $skillB) {        // A weaker (since lower skill)
            return [0.45, $base];
        } elseif ($skillB < $skillA) {  // B weaker
            return [$base, 0.45];
        }
        return [$base, $base];
    }

    /**
     * Dynamic K:
     *   ≤ 30 matches → 40
     *   31–100      → 24
     *   rank-equivalent of elite: we keep "rating ≥ 2000" rule by using rank proxy, or just trigger by matches>200.
     *   others      → 16
     * First 10 matches → halve K.
     *
     * Note: because we use SKILL inside, K-policy remains the same thresholds you defined earlier.
     * If you kept a numeric "rating ≥ 2000" gate before, retain it in your data model, or drop to matches>200 only.
     */
    public function kFactor(float $rankValue, int $matches): int
    {
        if ($matches <= 30) {
            $k = 40;
        } elseif ($matches <= 100) {
            $k = 24;
        } elseif ($matches > 200) {
            // If you still want a rating>=2000 check, you can store an extra flag or threshold.
            $k = 10;
        } else {
            $k = 16;
        }

        if ($matches < 10) {
            $k = (int) round($k / 2.0);
        }

        return $k;
    }

    public function antiFarmMultiplier(int $repeatCount): float
    {
        $repeatCount = max(0, $repeatCount);
        return pow(0.85, $repeatCount);
    }

    /**
     * Surprise-win minimum in SKILL space:
     * If weaker beats stronger and |skill gap| >= 500, enforce at least +20 SKILL for the winner (and -20 for loser).
     * Remember: weaker means LOWER SKILL (since skill = -rank).
     */
    public function applySurpriseFloorSkill(
        float $dS_A,
        float $dS_B,
        float $skillA,
        float $skillB,
        string $result
    ): array {
        $gap = abs($skillA - $skillB);

        if ($gap >= 500) {
            if ($result === 'A_WIN' && $skillA < $skillB) {
                if ($dS_A < 20.0) { $dS_A = 20.0; $dS_B = -20.0; }
            } elseif ($result === 'B_WIN' && $skillB < $skillA) {
                if ($dS_B < 20.0) { $dS_B = 20.0; $dS_A = -20.0; }
            }
        }

        return [$dS_A, $dS_B];
    }

    /**
     * Cap the daily ranking improvement (decrease in rank) to 50 per day.
     * deltaRank < 0  => improvement (moving toward #1) → subject to cap
     * deltaRank >= 0 => getting worse → not capped
     *
     * @param float $deltaRank proposed change this match (negative is good)
     * @param float $todayImprovement total rank DECREASE already achieved today (>= 0)
     */
    public function applyDailyImprovementCap(float $deltaRank, float $todayImprovement): float
    {
        // Only cap improvements (negative deltas)
        if ($deltaRank >= 0) return $deltaRank;

        $remaining = 50.0 - max(0.0, $todayImprovement);
        if ($remaining <= 0) {
            // no more improvement allowed today
            return 0.0;
        }

        // deltaRank is negative; limit magnitude by remaining
        $improveMagnitude = min(abs($deltaRank), $remaining);
        return -$improveMagnitude;
    }

    protected function roundRank(float $value): float
    {
        return round($value, 1);
    }

    protected function roundDelta(float $value): float
    {
        return round($value, 1);
    }
}
