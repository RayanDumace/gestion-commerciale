<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tables excluded from synchronization
    |--------------------------------------------------------------------------
    */
    'excluded_tables' => [
        'migrations',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
        'password_reset_tokens',
        'database_migrations_history',
        'sync_outbox',
        'sync_state',
        'sync_logs',
        'sync_tombstones',
        'licenses',
        'license_activations',
        'license_validation_logs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables pushed online but never pulled into local
    |--------------------------------------------------------------------------
    */
    'pull_excluded_tables' => [
        'activity_logs',
    ],

    // Tables exclues du "push complet" (reconcile/queueFullPush).
    // Les nouvelles modifications locales continuent d'être poussées via outbox.
    'full_push_excluded_tables' => [
        'activity_logs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sync settings
    |--------------------------------------------------------------------------
    */
    'batch_size' => 100,
    'timestamp_tolerance_seconds' => 0,

    /*
    |--------------------------------------------------------------------------
    | Remote sync endpoint (same app deployed online)
    |--------------------------------------------------------------------------
    */
    'remote_url' => env('SYNC_REMOTE_URL'),
    'remote_token' => env('SYNC_REMOTE_TOKEN'),
    'device_id' => env('SYNC_DEVICE_ID'),
];
