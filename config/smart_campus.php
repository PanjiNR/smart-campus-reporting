<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 8),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
    ],

    'duplicate' => [
        'threshold_confirmed' => (float) env('DUP_THRESHOLD_CONFIRMED', 0.85),
        'threshold_suspected' => (float) env('DUP_THRESHOLD_SUSPECTED', 0.5),
        'max_candidates' => (int) env('DUP_MAX_CANDIDATES', 10),
        'cache_minutes' => 10,
        'pending_token_ttl_minutes' => 60,
        'max_ai_retries' => 3,
    ],

    'report' => [
        'rate_limit_per_hour' => (int) env('REPORT_RATE_LIMIT_PER_HOUR', 5),
        'max_photo_kb' => (int) env('REPORT_MAX_PHOTO_KB', 5120),
    ],

    'cron' => [
        'secret' => env('CRON_SECRET', ''),
    ],

    'superadmin' => [
        'initial_password' => env('SUPERADMIN_INITIAL_PASSWORD', 'Superadmin123!'),
    ],

    'demo_data' => (bool) env('APP_DEMO_DATA', true),

    'demo' => [
        'password' => env('DEMO_PASSWORD', 'Password123!'),
    ],
];
