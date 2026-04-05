<?php

return [
    'enabled' => env('QUERY_SENTINEL_ENABLED', true),

    'slow_query_ms' => (int) env('QUERY_SENTINEL_SLOW_QUERY_MS', 200),

    'sample_rate_normal_queries' => (float) env('QUERY_SENTINEL_SAMPLE_RATE', 0.02),

    'raw_event_retention_days' => (int) env('QUERY_SENTINEL_RAW_RETENTION_DAYS', 14),

    'aggregate_retention_days' => (int) env('QUERY_SENTINEL_AGG_RETENTION_DAYS', 90),

    'dashboard' => [
        'enabled' => env('QUERY_SENTINEL_DASHBOARD_ENABLED', true),
        'path' => env('QUERY_SENTINEL_DASHBOARD_PATH', 'query-sentinel'),
        'middleware' => ['web', 'auth'],
        'ability' => env('QUERY_SENTINEL_DASHBOARD_ABILITY', 'viewQuerySentinel'),
        'allow_local' => (bool) env('QUERY_SENTINEL_DASHBOARD_ALLOW_LOCAL', true),
        'allowed_emails' => array_values(array_filter(array_map(
            static fn (string $email): string => trim($email),
            explode(',', (string) env('QUERY_SENTINEL_DASHBOARD_ALLOWED_EMAILS', ''))
        ))),
        'authorizer' => env('QUERY_SENTINEL_DASHBOARD_AUTHORIZER'),
    ],

    'alerts' => [
        'enabled' => env('QUERY_SENTINEL_ALERTS_ENABLED', false),
        'channels' => array_values(array_filter(array_map(
            static fn (string $channel): string => trim($channel),
            explode(',', (string) env('QUERY_SENTINEL_ALERT_CHANNELS', 'log'))
        ))),
        'mail_to' => env('QUERY_SENTINEL_ALERT_MAIL_TO'),
        'slack_webhook_url' => env('QUERY_SENTINEL_ALERT_SLACK_WEBHOOK_URL'),
        'cooldown_minutes' => (int) env('QUERY_SENTINEL_ALERT_COOLDOWN_MINUTES', 30),
        'regression_multiplier' => (float) env('QUERY_SENTINEL_REGRESSION_MULTIPLIER', 2.0),
        'minimum_regression_ms' => (int) env('QUERY_SENTINEL_MIN_REGRESSION_MS', 150),
        'analysis_window_minutes' => (int) env('QUERY_SENTINEL_ANALYSIS_WINDOW_MINUTES', 60),
        'regression_history_days' => (int) env('QUERY_SENTINEL_REGRESSION_HISTORY_DAYS', 14),
        'minimum_samples' => (int) env('QUERY_SENTINEL_MIN_SAMPLES', 20),
        'n_plus_one' => [
            'enabled' => (bool) env('QUERY_SENTINEL_N_PLUS_ONE_ENABLED', true),
            'min_repetitions' => (int) env('QUERY_SENTINEL_N_PLUS_ONE_MIN_REPETITIONS', 12),
        ],
    ],

    'exclude_connections' => [],

    'exclude_route_patterns' => [
        'query-sentinel*',
        'horizon*',
        '_ignition*',
    ],
];
