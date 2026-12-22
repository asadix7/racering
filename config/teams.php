<?php

return [
    'public_enabled' => env('TEAM_PUBLIC_ENABLED', false),
    'dashboard_enabled' => env('TEAM_DASHBOARD_ENABLED', false),
    // Dedicated approved provider template with a transfer warning and code variable.
    'transfer_sms_pattern' => env('TEAM_TRANSFER_SMS_PATTERN'),
    'ownership_owner_sms_pattern' => env('TEAM_OWNERSHIP_OWNER_SMS_PATTERN'),
    'ownership_recipient_sms_pattern' => env('TEAM_OWNERSHIP_RECIPIENT_SMS_PATTERN'),
];
