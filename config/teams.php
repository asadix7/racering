<?php

return [
    // Explicit configuration required before enabling withdrawal.
    'withdrawal_min' => env('TEAM_WITHDRAWAL_MIN') === null ? null : (int) env('TEAM_WITHDRAWAL_MIN'),
    'withdrawal_max' => env('TEAM_WITHDRAWAL_MAX') === null ? null : (int) env('TEAM_WITHDRAWAL_MAX'),
    'withdrawal_daily_limit' => env('TEAM_WITHDRAWAL_DAILY_LIMIT') === null ? null : (int) env('TEAM_WITHDRAWAL_DAILY_LIMIT'),

    // Business-policy opt-in, independent of application environment.
    // Basis points (100 = 1%); absent or invalid policy blocks revenue distribution.
    'competition_revenue_platform_bps' => filter_var(env('TEAM_COMPETITION_REVENUE_PLATFORM_BPS'), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
    'competition_full_return_settlement' => env('TEAM_COMPETITION_FULL_RETURN_SETTLEMENT', false),
    'competition_team_funding' => env('TEAM_COMPETITION_TEAM_FUNDING', false),
    'public_enabled' => env('TEAM_PUBLIC_ENABLED', false),
    'dashboard_enabled' => env('TEAM_DASHBOARD_ENABLED', false),
    // Dedicated approved provider template with a transfer warning and code variable.
    'transfer_sms_pattern' => env('TEAM_TRANSFER_SMS_PATTERN'),
    'ownership_owner_sms_pattern' => env('TEAM_OWNERSHIP_OWNER_SMS_PATTERN'),
    'ownership_recipient_sms_pattern' => env('TEAM_OWNERSHIP_RECIPIENT_SMS_PATTERN'),
    // Public route words and common reserved labels that must never become team usernames.
    'reserved_usernames' => [
        'about', 'admin', 'api', 'assets', 'auth', 'blog', 'broadcasting', 'build', 'callback',
        'captains', 'cart', 'cdn', 'checkout', 'compare', 'competition', 'competitions', 'confirm-password',
        'contact', 'content', 'create', 'dashboard', 'debugbar', 'edit', 'email', 'faq',
        'favicon', 'forgot-password', 'ftp', 'game', 'games', 'grant', 'health', 'help',
        'horizon', 'ignition', 'index', 'invite', 'join', 'kick', 'leave', 'livewire', 'login',
        'logout', 'mail', 'match', 'matches', 'members', 'membership', 'new', 'news',
        'notifications', 'oauth', 'ownership', 'password', 'payment', 'posts', 'privacy',
        'private', 'profile', 'public', 'publish', 'pulse', 'rankings', 'register', 'remove', 'reset-password',
        'resolve', 'robots', 'sanctum', 'search', 'settings', 'shop', 'show', 'sitemap',
        'social', 'static', 'storage', 'store', 'support', 'team', 'teams', 'telescope',
        'terms', 'tickets', 'tournament', 'tournaments', 'transactions', 'transfer', 'up',
        'update', 'user', 'users', 'vendor', 'verify-email', 'wallet', 'www',
    ],
];
