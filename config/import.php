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
    'max_file_size_kb' => 10_240,
];


