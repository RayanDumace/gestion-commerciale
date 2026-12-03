<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tables système à exclure des opérations d'import
    |--------------------------------------------------------------------------
    |
    | Ces tables sont ignorées lors de la génération du catalogue dynamique.
    | La table "users" est volontairement retirée de cette liste afin d'être
    | proposée à l'import selon la demande métier.
    |
    */
    'system_tables' => [
        'migrations',
        'cache',
        'cache_locks',
        'failed_jobs',
        'jobs',
        'job_batches',
        'sessions',
        'user_presences',
        'password_reset_tokens',
        'personal_access_tokens',
        'password_resets', // compatibilité anciennes versions
    ],

    /*
    |--------------------------------------------------------------------------
    | Formats de fichiers acceptés
    |--------------------------------------------------------------------------
    */
    'allowed_extensions' => [
        'csv',
        'xlsx',
        'xls',
        'json',
        'xml',
        'sql',
    ],

    /*
    |--------------------------------------------------------------------------
    | Taille maximale des fichiers (en kilo-octets)
    |--------------------------------------------------------------------------
    */
    'max_file_size_kb' => 102_400,

    /*
    |--------------------------------------------------------------------------
    | Transporteur appliqué aux bordereaux sans transporteur
    |--------------------------------------------------------------------------
    |
    | Règle métier explicite : les bordereaux encore sans transporteur après
    | import sont affectés à ce transporteur. L'UUID est prioritaire sur l'ID.
    |
    */
    'default_transporteur_uuid' => env('IMPORT_DEFAULT_TRANSPORTEUR_UUID'),
    'default_transporteur_id' => env('IMPORT_DEFAULT_TRANSPORTEUR_ID'),

    /*
    |--------------------------------------------------------------------------
    | Commercial appliqué aux documents importés sans commercial
    |--------------------------------------------------------------------------
    |
    | Même règle que le transporteur défaut : l'UUID est prioritaire sur l'ID.
    |
    */
    'default_commercial_uuid' => env('IMPORT_DEFAULT_COMMERCIAL_UUID'),
    'default_commercial_id' => env('IMPORT_DEFAULT_COMMERCIAL_ID'),
];
