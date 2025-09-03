<?php

return [
    // Elo core
    'eloD' => 400.0,

    // Draw bias
    'drawDiffThreshold' => 150,
    'drawBiasWeaker' => 0.55,
    'drawBiasStronger' => 0.45,

    // Levels & init
    'levelK' => ['حرفه‌ای'=>16.0,'نیمه‌حرفه‌ای'=>24.0,'آماتور'=>40.0,'default'=>20.0],
    'levelInit' => ['حرفه‌ای'=>1800,'نیمه‌حرفه‌ای'=>1500,'آماتور'=>1200,'default'=>1300],
    'provisionalGames' => 10,
    'provisionalMult' => 1.5,

    // Repeat & prize
    'repeatDecay' => 0.85,
    'repeatMin' => 0.60,
    'prizeBrackets' => [50_000_000=>2.0, 10_000_000=>1.5, 5_000_000=>1.2],

    // MOV (margin-of-victory)
    'movAlpha' => 0.05,
    'movCap' => 3.0,

    // Environmental
    'homeAdvantage' => 25.0,
    'latencyPenalty' => 25.0,

    // Upsets
    'surpriseDiff' => 500,
    'surpriseMinAbs' => 20.0,

    // Daily cap
    'dailyCapPositive' => 50.0,

    // ---- Presets (families) ----
    'presets' => [
        // Real football / futsal
        'football_family' => [
            'movAlpha' => 0.04,
            'movCap' => 4.0,
            'homeAdvantage' => 35.0,
            'latencyPenalty' => 0.0,
            'drawDiffThreshold' => 150,
            'drawBiasWeaker' => 0.56,
            'drawBiasStronger' => 0.44,
        ],
        // Video-football (aliases below)
        'video_football_family' => [
            'movAlpha' => 0.06,
            'movCap' => 5.0,
            'homeAdvantage' => 10.0,
            'latencyPenalty' => 35.0,
            'drawDiffThreshold' => 150,
        ],
        // Aliases for convenience
        'fifa' => [ 'movAlpha'=>0.06, 'movCap'=>5.0, 'homeAdvantage'=>10.0, 'latencyPenalty'=>35.0, 'drawDiffThreshold'=>150 ],
        'efootball' => [ 'movAlpha'=>0.06, 'movCap'=>5.0, 'homeAdvantage'=>10.0, 'latencyPenalty'=>35.0, 'drawDiffThreshold'=>150 ],
        'pes' => [ 'movAlpha'=>0.06, 'movCap'=>5.0, 'homeAdvantage'=>10.0, 'latencyPenalty'=>35.0, 'drawDiffThreshold'=>150 ],

        'basketball_family' => [
            'movAlpha' => 0.02,
            'movCap' => 10.0,
            'homeAdvantage' => 40.0,
            'latencyPenalty' => 0.0,
        ],
        'handball_family' => [
            'movAlpha' => 0.025,
            'movCap' => 8.0,
            'homeAdvantage' => 30.0,
            'latencyPenalty' => 0.0,
        ],
        'hockey_family' => [
            'movAlpha' => 0.03,
            'movCap' => 5.0,
            'homeAdvantage' => 30.0,
            'latencyPenalty' => 0.0,
        ],
        'rugby_family' => [
            'movAlpha' => 0.03,
            'movCap' => 6.0,
            'homeAdvantage' => 30.0,
            'latencyPenalty' => 0.0,
        ],
        'baseball_family' => [
            'movAlpha' => 0.02,
            'movCap' => 6.0,
            'homeAdvantage' => 30.0,
            'latencyPenalty' => 0.0,
        ],
        'cricket_family' => [
            'movAlpha' => 0.01,
            'movCap' => 50.0,  // run difference (or reduce if wickets used)
            'homeAdvantage' => 25.0,
            'latencyPenalty' => 0.0,
        ],
        'tennis_family' => [
            'movAlpha' => 0.05,
            'movCap' => 3.0,
            'homeAdvantage' => 15.0,
            'latencyPenalty' => 0.0,
            'drawDiffThreshold' => 100,
            'drawBiasWeaker' => 0.54,
            'drawBiasStronger' => 0.46,
        ],
        'billiard_family' => [
            'movAlpha' => 0.03,
            'movCap' => 5.0,
            'homeAdvantage' => 5.0,
            'latencyPenalty' => 0.0,
        ],
        'fighting_games_family' => [
            'movAlpha' => 0.03,
            'movCap' => 3.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 35.0,
        ],
        'combat_sports_family' => [
            'movAlpha' => 0.00,
            'movCap' => 1.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 0.0,
        ],
        'moba_team_family' => [
            'movAlpha' => 0.02,
            'movCap' => 2.0,
            'homeAdvantage' => 5.0,
            'latencyPenalty' => 40.0,
        ],
        'fps_team_family' => [
            'movAlpha' => 0.04,
            'movCap' => 4.0,
            'homeAdvantage' => 5.0,
            'latencyPenalty' => 40.0,
        ],
        'rts_family' => [
            'movAlpha' => 0.01,
            'movCap' => 2.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 35.0,
        ],
        'racing_family' => [
            'movAlpha' => 0.00,
            'movCap' => 0.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 0.0,
        ],
        'battle_royale_family' => [
            'movAlpha' => 0.00,
            'movCap' => 0.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 30.0,
        ],
        'golf_family' => [
            'movAlpha' => 0.00,
            'movCap' => 0.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 0.0,
        ],
        'athletics_track_family' => [
            'movAlpha' => 0.00,
            'movCap' => 0.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 0.0,
        ],
        'chess_family' => [
            'movAlpha' => 0.00,
            'movCap' => 0.0,
            'homeAdvantage' => 0.0,
            'latencyPenalty' => 0.0,
            'drawDiffThreshold' => 200,
            'drawBiasWeaker' => 0.55,
            'drawBiasStronger' => 0.45,
        ],

        // Generic fallback for competitions not listed
        'generic_default' => [
            'movAlpha' => 0.05,
            'movCap' => 3.0,
            'homeAdvantage' => 25.0,
            'latencyPenalty' => 25.0,
            'drawDiffThreshold' => 150,
        ],
    ],
];
