<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\DatabaseMigrationHistory;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DatabaseMigrationService
{
    // Tables d'opérations à migrer
    private const OPERATION_TABLES = [
        'proformas',
        'ligne_proformas',
        'factures',
        'ligne_factures',
        'bons_commande',
        'ligne_bons_commande',
        'facture_vente_directs',
        'ligne_facture_vente_directs',
        'bordereaux_livraison',
        'ligne_bordereaux_livraison',
        'livraisons',
        'ligne_livraisons',
        'avoirs',
        'ligne_avoirs',
        'paiements',
        'conversions_bordereau_factures',
    ];

    // Tables de référence nécessaires (pour l'intégrité)
    private const REFERENCE_TABLES = [
        'clients',
        'agences',
        'articles',
        'commerciaux',
        'vendeurs',
        'mode_paiements',
        'transporteurs',
    ];

    // Tables à exclure
    private const EXCLUDED_TABLES = [
        'users',
        'roles',
        'permissions',
        'role_permissions',
        'user_roles',
        'user_permissions',
        'model_has_permissions',
        'model_has_roles',
        'migrations',
        'cache',
        'sessions',
        'jobs',
        'failed_jobs',
        'password_reset_tokens',
        'personal_access_tokens',
        'database_migrations_history',
    ];

    public function __construct(
        private DatabaseConfigService $configService
    ) {}

    /**
     * Migrer les données de SQLite vers MySQL de manière incrémentale
     */
    public function migrateSqliteToMysql(?int $agenceId = null, ?string $agenceIdentifiant = null): array
    {
        $debutMigration = now();
        $migrationHistory = null;

        try {
            // Récupérer la configuration (peut être en mode SQLite, mais contient les paramètres MySQL)
            $config = $this->configService->getConfig();

            // Vérifier que les paramètres MySQL sont présents (même si on est en mode SQLite)
            if (empty($config['host']) || empty($config['database']) || empty($config['username'])) {
                return [
                    'success' => false,
                    'message' => 'Les paramètres MySQL ne sont pas configurés. Veuillez d\'abord configurer MySQL dans les paramètres réseau.',
                ];
            }

            // Créer une configuration MySQL pour tester la connexion
            $mysqlConfig = [
                'type' => 'mysql',
                'host' => $config['host'],
                'port' => $config['port'] ?? 3306,
                'database' => $config['database'],
                'username' => $config['username'],
                'password' => $config['password'] ?? '',
                'charset' => $config['charset'] ?? 'utf8mb4',
                'collation' => $config['collation'] ?? 'utf8mb4_unicode_ci',
            ];

            // Tester la connexion MySQL
            $testResult = $this->configService->testConnection($mysqlConfig);
            if (! $testResult['success']) {
                return [
                    'success' => false,
                    'message' => 'Impossible de se connecter à MySQL: '.$testResult['message'],
                ];
            }

            // Configurer la connexion MySQL pour la migration AVANT tout
            $connectionConfig = [
                'driver' => 'mysql',
                'host' => $mysqlConfig['host'],
                'port' => $mysqlConfig['port'],
                'database' => $mysqlConfig['database'],
                'username' => $mysqlConfig['username'],
                'password' => $mysqlConfig['password'],
                'charset' => $mysqlConfig['charset'],
                'collation' => $mysqlConfig['collation'],
                'prefix' => '',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
            ];
            config(['database.connections.mysql_migration' => $connectionConfig]);

            // Se connecter aux bases de données
            DB::connection('sqlite')->getPdo();
            DB::connection('mysql_migration')->getPdo();

            // Vérifier si la table d'historique existe, sinon la créer
            if (! Schema::connection('mysql_migration')->hasTable('database_migrations_history')) {
                \Artisan::call('migrate', [
                    '--path' => 'database/migrations/2025_12_25_154006_create_database_migrations_history_table.php',
                    '--database' => 'mysql_migration',
                    '--force' => true,
                ]);
            }

            // Changer temporairement la connexion par défaut du modèle
            // On va utiliser on() pour chaque requête au lieu de changer la propriété statique

            // Identifier l'agence
            if (! $agenceId && ! $agenceIdentifiant) {
                $agenceInfo = $this->identifyAgence();
                $agenceId = $agenceInfo['id'] ?? null;
                $agenceIdentifiant = $agenceInfo['identifiant'] ?? null;
            }

            // Vérifier si une migration existe déjà aujourd'hui (utiliser la connexion mysql_migration)
            if (DatabaseMigrationHistory::hasMigrationToday($agenceId, $agenceIdentifiant, 'mysql_migration')) {
                // Supprimer les migrations du jour pour écrasement
                DatabaseMigrationHistory::deleteTodayMigrations($agenceId, $agenceIdentifiant, 'mysql_migration');
                Log::info('Migrations du jour supprimées pour écrasement', [
                    'agence_id' => $agenceId,
                    'agence_identifiant' => $agenceIdentifiant,
                ]);
            }

            // Obtenir la dernière date de migration (utiliser la connexion mysql_migration)
            $lastMigrationDate = DatabaseMigrationHistory::getLastMigrationDate($agenceId, $agenceIdentifiant, 'mysql_migration');
            $dateDebut = $lastMigrationDate ? $lastMigrationDate->copy()->addDay() : null;
            $dateFin = Carbon::today();

            // Créer l'enregistrement d'historique (utiliser la connexion mysql_migration)
            $migrationHistory = DatabaseMigrationHistory::on('mysql_migration')->create(array_merge(
                UuidForeignKeyResolver::pivotAttributes('database_migrations_history', [
                    'agence_id' => $agenceId,
                    'agence_uuid' => UuidForeignKeyResolver::uuidForId('agences', $agenceId),
                ]),
                [
                    'agence_identifiant' => $agenceIdentifiant,
                    'date_migration' => $dateFin,
                    'date_execution' => today(),
                    'statut' => 'en_cours',
                    'debut_migration' => $debutMigration,
                ]
            ));

            // Migrer les tables de référence d'abord (si nécessaire)
            $this->migrateReferenceTables($agenceId, $agenceIdentifiant);

            // Migrer les tables d'opérations avec filtrage par date
            $result = $this->migrateOperationTables($dateDebut, $dateFin, $agenceId, $agenceIdentifiant);

            // Mettre à jour l'historique
            $migrationHistory->update([
                'statut' => $result['success'] ? 'reussie' : 'echec',
                'nombre_tables' => count($result['details']['migrated_tables'] ?? []),
                'nombre_enregistrements' => $result['details']['total_records'] ?? 0,
                'tables_migrees' => $result['details']['table_details'] ?? [], // Utiliser table_details qui contient table et records
                'erreurs' => $result['details']['errors'] ?? [],
                'details' => [
                    'date_debut' => $dateDebut?->toDateString(),
                    'date_fin' => $dateFin->toDateString(),
                    'nombre_jours' => $dateDebut ? $dateDebut->diffInDays($dateFin) + 1 : 1,
                ],
                'fin_migration' => now(),
            ]);

            return [
                'success' => $result['success'],
                'message' => $result['message'],
                'details' => array_merge($result['details'] ?? [], [
                    'migration_id' => $migrationHistory->id,
                    'date_debut' => $dateDebut?->toDateString(),
                    'date_fin' => $dateFin->toDateString(),
                ]),
            ];
        } catch (Exception $e) {
            Log::error('Erreur lors de la migration: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            if ($migrationHistory) {
                $migrationHistory->update([
                    'statut' => 'echec',
                    'erreurs' => [['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]],
                    'fin_migration' => now(),
                ]);
            }

            return [
                'success' => false,
                'message' => 'Erreur lors de la migration: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Identifier l'agence depuis les données SQLite
     */
    private function identifyAgence(): array
    {
        try {
            // Essayer de trouver une agence dans les données SQLite
            $agence = DB::connection('sqlite')
                ->table('agences')
                ->where('statut', 'active')
                ->first();

            if ($agence) {
                return [
                    'id' => $agence->id,
                    'identifiant' => $agence->identifiant ?? null,
                ];
            }

            // Si aucune agence active, prendre la première
            $agence = DB::connection('sqlite')
                ->table('agences')
                ->first();

            if ($agence) {
                return [
                    'id' => $agence->id,
                    'identifiant' => $agence->identifiant ?? null,
                ];
            }
        } catch (Exception $e) {
            Log::warning('Impossible d\'identifier l\'agence depuis SQLite: '.$e->getMessage());
        }

        return [];
    }

    /**
     * Migrer les tables de référence (clients, articles, etc.)
     */
    private function migrateReferenceTables(?int $agenceId, ?string $agenceIdentifiant): void
    {
        foreach (self::REFERENCE_TABLES as $table) {
            try {
                if (! Schema::connection('sqlite')->hasTable($table)) {
                    continue;
                }

                // Vérifier si la table existe dans MySQL
                if (! Schema::connection('mysql_migration')->hasTable($table)) {
                    // Exécuter les migrations Laravel pour créer la structure
                    \Artisan::call('migrate', [
                        '--database' => 'mysql_migration',
                        '--force' => true,
                    ]);
                }

                // Migrer les données de référence (sans filtrage par date)
                // Utiliser upsert pour éviter les doublons
                $data = DB::connection('sqlite')->table($table)->get();

                if ($data->isEmpty()) {
                    continue;
                }

                $chunks = $data->chunk(100);
                foreach ($chunks as $chunk) {
                    $records = $chunk->map(function ($item) {
                        return (array) $item;
                    })->toArray();

                    // Pour les tables de référence, on fait un upsert simple
                    // Les conflits seront gérés par les clés uniques
                    try {
                        DB::connection('mysql_migration')->table($table)->upsert(
                            $records,
                            ['id'], // Colonnes uniques
                            array_keys($records[0] ?? []) // Colonnes à mettre à jour
                        );
                    } catch (Exception $e) {
                        Log::warning("Erreur lors de la migration de la table de référence {$table}: ".$e->getMessage());
                    }
                }
            } catch (Exception $e) {
                Log::warning("Erreur lors de la migration de la table de référence {$table}: ".$e->getMessage());
            }
        }
    }

    /**
     * Migrer les tables d'opérations avec filtrage par date
     */
    private function migrateOperationTables(?Carbon $dateDebut, Carbon $dateFin, ?int $agenceId, ?string $agenceIdentifiant): array
    {
        $migratedTables = [];
        $errors = [];
        $totalRecords = 0;

        foreach (self::OPERATION_TABLES as $table) {
            try {
                if (! Schema::connection('sqlite')->hasTable($table)) {
                    continue;
                }

                // Vérifier si la table existe dans MySQL
                if (! Schema::connection('mysql_migration')->hasTable($table)) {
                    // Exécuter les migrations Laravel pour créer la structure
                    \Artisan::call('migrate', [
                        '--database' => 'mysql_migration',
                        '--force' => true,
                    ]);
                }

                // Migrer les données avec filtrage par date
                $recordsMigrated = $this->migrateTableWithDateFilter($table, $dateDebut, $dateFin, $agenceId, $agenceIdentifiant);
                $totalRecords += $recordsMigrated;
                $migratedTables[] = [
                    'table' => $table,
                    'records' => $recordsMigrated,
                ];
            } catch (Exception $e) {
                $errors[] = [
                    'table' => $table,
                    'error' => $e->getMessage(),
                ];
                Log::error("Erreur lors de la migration de la table {$table}: ".$e->getMessage());
            }
        }

        return [
            'success' => count($errors) === 0,
            'message' => count($migratedTables).' table(s) migrée(s) avec succès, '.$totalRecords.' enregistrement(s)',
            'details' => [
                'migrated_tables' => array_column($migratedTables, 'table'),
                'total_records' => $totalRecords,
                'table_details' => $migratedTables,
                'errors' => $errors,
            ],
        ];
    }

    /**
     * Migrer une table avec filtrage par date
     */
    private function migrateTableWithDateFilter(string $tableName, ?Carbon $dateDebut, Carbon $dateFin, ?int $agenceId, ?string $agenceIdentifiant): int
    {
        $query = DB::connection('sqlite')->table($tableName);

        // Déterminer les colonnes de date selon la table
        $dateColumns = $this->getDateColumnsForTable($tableName);

        // Appliquer le filtrage par date
        if ($dateDebut && ! empty($dateColumns)) {
            $query->where(function ($q) use ($dateColumns, $dateDebut, $dateFin) {
                foreach ($dateColumns as $column) {
                    $q->orWhereBetween($column, [$dateDebut->copy()->startOfDay(), $dateFin->copy()->endOfDay()]);
                }
            });
        } elseif ($dateDebut) {
            // Si pas de colonne de date spécifique, utiliser created_at
            $query->whereBetween('created_at', [$dateDebut->copy()->startOfDay(), $dateFin->copy()->endOfDay()]);
        } else {
            // Première migration : migrer toutes les données
            if (! empty($dateColumns)) {
                $query->where(function ($q) use ($dateColumns, $dateFin) {
                    foreach ($dateColumns as $column) {
                        $q->orWhere($column, '<=', $dateFin->copy()->endOfDay());
                    }
                });
            } else {
                $query->where('created_at', '<=', $dateFin->copy()->endOfDay());
            }
        }

        // Filtrer par agence si spécifiée
        if ($agenceId && Schema::connection('sqlite')->hasColumn($tableName, 'agence_id')) {
            $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
        }

        $data = $query->get();

        if ($data->isEmpty()) {
            return 0;
        }

        // Convertir les objets stdClass en tableaux associatifs
        $recordsArray = $data->map(function ($item) {
            return (array) $item;
        })->toArray();

        // Préfixer les IDs pour éviter les conflits
        $prefixedData = $this->prefixIds($recordsArray, $tableName, $agenceId, $agenceIdentifiant);

        // Insérer par lots
        $chunks = array_chunk($prefixedData, 100);
        $totalInserted = 0;

        foreach ($chunks as $chunk) {
            try {
                // Utiliser replace au lieu de upsert pour écraser les données du jour
                DB::connection('mysql_migration')->table($tableName)->upsert(
                    $chunk,
                    ['id'], // Colonnes uniques
                    array_keys($chunk[0] ?? []) // Colonnes à mettre à jour
                );
                $totalInserted += count($chunk);
            } catch (Exception $e) {
                Log::error("Erreur lors de l'insertion dans {$tableName}: ".$e->getMessage());
                throw $e;
            }
        }

        return $totalInserted;
    }

    /**
     * Obtenir les colonnes de date pour une table
     */
    private function getDateColumnsForTable(string $tableName): array
    {
        return match ($tableName) {
            'proformas' => ['date_proforma', 'created_at'],
            'factures' => ['date_facture', 'created_at'],
            'bons_commande' => ['date_bon_commande', 'created_at'],
            'facture_vente_directs' => ['date_facture', 'created_at'],
            'bordereaux_livraison' => ['date_bordereau', 'created_at'],
            'livraisons' => ['date_livraison', 'created_at'],
            'avoirs' => ['date_avoir', 'created_at'],
            'paiements' => ['date_paiement', 'created_at'],
            default => ['created_at'],
        };
    }

    /**
     * Préfixer les IDs pour éviter les conflits entre agences
     */
    private function prefixIds(array $records, string $tableName, ?int $agenceId, ?string $agenceIdentifiant): array
    {
        if (empty($records)) {
            return $records;
        }

        $prefix = $this->generateIdPrefix($agenceId, $agenceIdentifiant);

        return array_map(function ($record) use ($prefix, $tableName) {
            // Préfixer l'ID principal
            if (isset($record['id'])) {
                $record['id'] = $prefix.$record['id'];
            }

            // Préfixer les clés étrangères qui pointent vers des tables d'opérations
            $foreignKeys = $this->getForeignKeysForTable($tableName);
            foreach ($foreignKeys as $fkColumn) {
                if (isset($record[$fkColumn]) && $record[$fkColumn]) {
                    // Ne pas préfixer si c'est déjà préfixé
                    $fkValue = (string) $record[$fkColumn];
                    $prefixStr = (string) $prefix;
                    if (strpos($fkValue, $prefixStr) !== 0) {
                        $record[$fkColumn] = $prefix.$record[$fkColumn];
                    }
                }
            }

            return $record;
        }, $records);
    }

    /**
     * Générer un préfixe d'ID basé sur l'agence
     */
    private function generateIdPrefix(?int $agenceId, ?string $agenceIdentifiant): int
    {
        if ($agenceId) {
            // Utiliser l'ID de l'agence comme préfixe (multiplié par 1000000 pour laisser de la place)
            return $agenceId * 1000000;
        }

        if ($agenceIdentifiant) {
            // Utiliser un hash de l'identifiant
            return abs(crc32($agenceIdentifiant)) * 1000;
        }

        // Préfixe par défaut
        return 1 * 1000000;
    }

    /**
     * Obtenir les clés étrangères pour une table
     */
    private function getForeignKeysForTable(string $tableName): array
    {
        return match ($tableName) {
            'ligne_proformas' => ['proforma_id'],
            'ligne_factures' => ['facture_id'],
            'ligne_bons_commande' => ['bon_commande_id'],
            'ligne_facture_vente_directs' => ['facture_vente_direct_id'],
            'ligne_bordereaux_livraison' => ['bordereau_id'],
            'ligne_livraisons' => ['livraison_id'],
            'ligne_avoirs' => ['avoir_id'],
            'paiements' => ['facture_id', 'facture_vente_direct_id'],
            'conversions_bordereau_factures' => ['bordereau_id', 'facture_id'],
            'proformas' => ['facture_id', 'bon_commande_id'],
            'bons_commande' => ['facture_id', 'proforma_id'],
            'factures' => ['source_proforma_id', 'source_bon_commande_id', 'source_bordereau_id'],
            'bordereaux_livraison' => ['facture_id', 'bon_commande_id', 'facture_vente_direct_id'],
            default => [],
        };
    }
}
