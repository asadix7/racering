<?php

namespace App\UniversalRanking;

final class GameConfig
{
    public function __construct(
        // Elo core
        public float $eloD = 400.0,

        // Draw bias
        public int $drawDiffThreshold = 150,
        public float $drawBiasWeaker = 0.55,
        public float $drawBiasStronger = 0.45,

        // Levels & init
        public array $levelK = ['حرفه‌ای'=>16.0,'نیمه‌حرفه‌ای'=>24.0,'آماتور'=>40.0,'default'=>20.0],
        public array $levelInit = ['حرفه‌ای'=>1800,'نیمه‌حرفه‌ای'=>1500,'آماتور'=>1200,'default'=>1300],
        public int $provisionalGames = 10,
        public float $provisionalMult = 1.5,

        // Repeat & prize
        public float $repeatDecay = 0.85,
        public float $repeatMin = 0.60,
        /** @var array<int,float> */
        public array $prizeBrackets = [50_000_000=>2.0, 10_000_000=>1.5, 5_000_000=>1.2],

        // MOV (margin-of-victory)
        public float $movAlpha = 0.05,   // per-unit impact
        public float $movCap = 3.0,      // cap on MOV units considered

        // Environmental
        public float $homeAdvantage = 25.0, // rating pts
        public float $latencyPenalty = 25.0,

        // Upsets
        public int $surpriseDiff = 500,
        public float $surpriseMinAbs = 20.0,

        // Daily cap
        public float $dailyCapPositive = 50.0,
    ) {}

    public static function fromArray(array $a): self
    {
        return new self(
            eloD: (float)($a['eloD'] ?? 400.0),
            drawDiffThreshold: (int)($a['drawDiffThreshold'] ?? 150),
            drawBiasWeaker: (float)($a['drawBiasWeaker'] ?? 0.55),
            drawBiasStronger: (float)($a['drawBiasStronger'] ?? 0.45),
            levelK: $a['levelK'] ?? ['حرفه‌ای'=>16.0,'نیمه‌حرفه‌ای'=>24.0,'آماتور'=>40.0,'default'=>20.0],
            levelInit: $a['levelInit'] ?? ['حرفه‌ای'=>1800,'نیمه‌حرفه‌ای'=>1500,'آماتور'=>1200,'default'=>1300],
            provisionalGames: (int)($a['provisionalGames'] ?? 10),
            provisionalMult: (float)($a['provisionalMult'] ?? 1.5),
            repeatDecay: (float)($a['repeatDecay'] ?? 0.85),
            repeatMin: (float)($a['repeatMin'] ?? 0.60),
            prizeBrackets: $a['prizeBrackets'] ?? [50_000_000=>2.0, 10_000_000=>1.5, 5_000_000=>1.2],
            movAlpha: (float)($a['movAlpha'] ?? 0.05),
            movCap: (float)($a['movCap'] ?? 3.0),
            homeAdvantage: (float)($a['homeAdvantage'] ?? 25.0),
            latencyPenalty: (float)($a['latencyPenalty'] ?? 25.0),
            surpriseDiff: (int)($a['surpriseDiff'] ?? 500),
            surpriseMinAbs: (float)($a['surpriseMinAbs'] ?? 20.0),
            dailyCapPositive: (float)($a['dailyCapPositive'] ?? 50.0),
        );
    }

    public static function fromPreset(string $name): self
    {
        if (function_exists('config')) {
            $base = config('universal_ranking') ?? [];
            $over = config('universal_ranking.presets.' . $name) ?? null;
            if (!is_array($base)) $base = [];
            if (!is_array($over)) {
                throw new \InvalidArgumentException("Preset '$name' not found in config('universal_ranking.presets').");
            }
            $merged = array_merge($base, $over);
            return self::fromArray($merged);
        }
        throw new \RuntimeException('Laravel config() helper not available. Use GameConfig::fromArray().');
    }

}
