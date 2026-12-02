<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Account Protection & Anti-Ban Limits
    |--------------------------------------------------------------------------
    |
    | Safe 24-hour publishing caps and minimum cooldowns per connected account
    | to prevent automated spam flags, rate-limit strikes, and account bans.
    |
    */
    'enabled' => (bool) env('ACCOUNT_PROTECTION_ENABLED', true),

    'min_cooldown_seconds' => (int) env('ACCOUNT_PROTECTION_COOLDOWN_SECONDS', 300),

    'danger_pause_seconds' => (int) env('ACCOUNT_PROTECTION_DANGER_PAUSE_SECONDS', 3600),

    'daily_limits' => [
        'instagram' => (int) env('ACCOUNT_PROTECTION_DAILY_INSTAGRAM', 25),
        'facebook' => (int) env('ACCOUNT_PROTECTION_DAILY_FACEBOOK', 25),
        'threads' => (int) env('ACCOUNT_PROTECTION_DAILY_THREADS', 100),
        'x' => (int) env('ACCOUNT_PROTECTION_DAILY_X', 50),
        'linkedin' => (int) env('ACCOUNT_PROTECTION_DAILY_LINKEDIN', 25),
        'bluesky' => (int) env('ACCOUNT_PROTECTION_DAILY_BLUESKY', 100),
        'discord' => (int) env('ACCOUNT_PROTECTION_DAILY_DISCORD', 100),
    ],
];
