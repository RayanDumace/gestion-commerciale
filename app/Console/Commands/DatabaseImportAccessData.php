<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseImportAccessData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:import-all-data {--file=storage/app/database_export.json} {--force} {--only-tables=} {--skip-existing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importer toutes les données depuis un fichier JSON vers MySQL';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->option('file');
        $force = $this->option('force');
        $onlyTables = $this->getOnlyTables();

        $this->info('Importation de toutes les données vers MySQL...');

        // Vérifier que le fichier existe
        if (! File::exists($filePath)) {
            $this->error("Le fichier {$filePath} n'existe pas.");

            return Command::FAILURE;
        }

        // Vérifier que nous sommes bien sur MySQL
        $currentConnection = config('database.default');
        if ($currentConnection !== 'mysql') {
            $this->warn("⚠️  La base de données par défaut n'est pas MySQL (actuellement : {$currentConnection}).");
            if (! $this->confirm('Voulez-vous continuer quand même ?', false)) {
                return Command::FAILURE;
            }
        }

        try {
            // Lire le fichier JSON
            $this->info("Lecture du fichier {$filePath}...");
            $jsonContent = File::get($filePath);
            $exportData = json_decode($jsonContent, true);

            if (! $exportData) {
                $this->error('Le fichier JSON est invalide ou vide.');

                return Command::FAILURE;
            }

            // Afficher les métadonnées
            if (isset($exportData['metadata'])) {
                $this->info("📊 Métadonnées de l'export :");
                $this->info("   - Date d'export : {$exportData['metadata']['exported_at']}");
                $this->info("   - Source : {$exportData['metadata']['source_database']}");
                if (isset($exportData['metadata']['counts'])) {
                    $summaryData = [];
                    foreach ($exportData['metadata']['counts'] as $table => $count) {
                        $summaryData[] = [$table, $count];
                    }
                    usort($summaryData, function ($a, $b) {
                        return $b[1] <=> $a[1];
                    });
                    $this->table(
                        ['Table', 'Nombre d\'enregistrements'],
                        array_slice($summaryData, 0, 20)
                    );
                    if ($this->getCount($summaryData) > 20) {
                        $remaining = $this->getCount($summaryData) - 20;
                        $this->info("... et {$remaining} autres tables");
                    }
                }
                $this->newLine();
            }

            // Récupérer toutes les tables à importer (exclure metadata)
            $tablesToImport = array_filter(array_keys($exportData), function ($key) {
                return $key !== 'metadata';
            });

            // Filtrer selon l'option --only-tables si spécifiée
            if (! empty($onlyTables)) {
                $tablesToImport = array_intersect($tablesToImport, $onlyTables);
                if (empty($tablesToImport)) {
                    $this->error('Aucune table correspondante trouvée avec l\'option --only-tables.');

                    return Command::FAILURE;
                }
                $this->info('📋 Importation limitée aux tables : '.implode(', ', $tablesToImport));
            }

            $this->info("📊 {$this->getCount($tablesToImport)} tables à importer");

            // Confirmation avant import
            if (! $force && ! $this->confirm('Voulez-vous continuer l\'importation ? Les données existantes seront préservées (insertion uniquement).', true)) {
                $this->info('Importation annulée.');

                return Command::SUCCESS;
            }

            DB::beginTransaction();

            try {
                $importedCount = 0;
                $skippedCount = 0;
                $errorCount = 0;
                $progressBar = $this->output->createProgressBar($this->getCount($tablesToImport));
                $progressBar->start();

                // Définir l'ordre d'importation pour respecter les dépendances
                $importOrder = $this->getImportOrder($tablesToImport);

                foreach ($importOrder as $tableName) {
                    if (! isset($exportData[$tableName]) || empty($exportData[$tableName])) {
                        $progressBar->advance();
                        $skippedCount++;

                        continue;
                    }

                    // Vérifier que la table existe
                    if (! $this->tableExists($tableName)) {
                        $this->newLine();
                        $this->warn("⚠️  Table {$tableName} n'existe pas dans MySQL. Ignorée.");
                        $progressBar->advance();
                        $skippedCount++;

                        continue;
                    }

                    try {
                        $skipExisting = $this->option('skip-existing');
                        $result = $this->importTable($tableName, $exportData[$tableName], ['id'], $skipExisting);
                        $importedCount += $result['imported'];
                        if ($result['skipped'] > 0) {
                            $skippedCount += $result['skipped'];
                        }
                        if ($result['errors'] > 0) {
                            $errorCount += $result['errors'];
                        }
                        $progressBar->advance();
                    } catch (\Exception $e) {
                        $this->newLine();
                        $this->warn("⚠️  Erreur lors de l'importation de la table {$tableName} : {$e->getMessage()}");
                        $errorCount++;
                        $progressBar->advance();
                    }
                }

                $progressBar->finish();
                $this->newLine();

                DB::commit();
                $this->newLine();
                $this->info('✅ Importation terminée avec succès !');
                $this->info("   - Enregistrements importés : {$importedCount}");
                if ($skippedCount > 0) {
                    $this->info("   - Enregistrements ignorés (déjà existants ou vides) : {$skippedCount}");
                }
                if ($errorCount > 0) {
                    $this->warn("   - Enregistrements en erreur : {$errorCount}");
                }
                $this->newLine();
                $this->info("💡 Astuce : Utilisez --skip-existing=false pour forcer l'importation même si les données existent déjà.");

                return Command::SUCCESS;
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            $this->error("❌ Erreur lors de l'importation : {$e->getMessage()}");
            $this->error($e->getTraceAsString());

            return Command::FAILURE;
        }
    }

    /**
     * Importer les données d'une table
     */
    private function importTable(string $tableName, array $data, array $uniqueKeys = [], bool $skipExisting = true): array
    {
        if (empty($data)) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => 0];
        }

        // Récupérer les colonnes réelles de la table MySQL
        $tableColumns = $this->getTableColumns($tableName);
        $columnInfo = $this->getColumnInfo($tableName);

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($data as $row) {
            try {
                // Vérifier si l'enregistrement existe déjà (seulement si skipExisting est true)
                $exists = false;
                if ($skipExisting && ! empty($uniqueKeys)) {
                    $query = DB::table($tableName);
                    foreach ($uniqueKeys as $key) {
                        if (isset($row[$key]) && in_array($key, $tableColumns)) {
                            $query->where($key, $row[$key]);
                        }
                    }
                    $exists = $query->exists();
                }

                if ($exists) {
                    $skipped++;

                    continue;
                }

                // Préparer les données en filtrant les colonnes inexistantes et en validant les valeurs
                $insertData = $this->prepareRowData($row, $tableColumns, $columnInfo);

                // Ignorer si aucune donnée valide après préparation
                if (empty($insertData)) {
                    $skipped++;

                    continue;
                }

                // Utiliser INSERT IGNORE pour éviter les erreurs de duplication
                DB::table($tableName)->insert($insertData);
                $imported++;
            } catch (\Illuminate\Database\QueryException $e) {
                // Gérer les erreurs de duplication et autres erreurs SQL
                $errorCode = $e->getCode();
                $errorMessage = $e->getMessage();

                // Erreur de duplication (23000)
                if ($errorCode == 23000 || str_contains($errorMessage, 'Duplicate entry') || str_contains($errorMessage, 'Duplicata')) {
                    $skipped++;

                    continue;
                }

                // Erreur de contrainte NOT NULL (1048)
                if ($errorCode == 1048 || str_contains($errorMessage, 'cannot be null')) {
                    $errors++;

                    continue;
                }

                // Erreur de colonne inconnue (1054)
                if ($errorCode == 1054 || str_contains($errorMessage, 'Unknown column')) {
                    $errors++;

                    continue;
                }

                // Autres erreurs - relancer l'exception seulement si c'est critique
                $errors++;
            } catch (\Exception $e) {
                $errors++;
            }
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Vérifier si une table existe
     */
    private function tableExists(string $tableName): bool
    {
        try {
            $result = DB::select('SHOW TABLES LIKE ?', [$tableName]);

            return ! empty($result);
        } catch (\Exception $e) {
            // Méthode alternative avec Schema
            try {
                return DB::getSchemaBuilder()->hasTable($tableName);
            } catch (\Exception $e2) {
                return false;
            }
        }
    }

    /**
     * Récupérer les colonnes d'une table
     */
    private function getTableColumns(string $tableName): array
    {
        try {
            $columns = DB::getSchemaBuilder()->getColumnListing($tableName);

            return $columns ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Récupérer les informations sur les colonnes d'une table
     */
    private function getColumnInfo(string $tableName): array
    {
        $info = [];
        try {
            $columns = DB::select("SHOW COLUMNS FROM `{$tableName}`");
            foreach ($columns as $column) {
                $column = (array) $column;
                $info[$column['Field']] = [
                    'type' => $column['Type'],
                    'null' => $column['Null'] === 'YES',
                    'default' => $column['Default'],
                    'key' => $column['Key'],
                ];
            }
        } catch (\Exception $e) {
            // Ignorer les erreurs
        }

        return $info;
    }

    /**
     * Déterminer l'ordre d'importation pour respecter les dépendances
     */
    private function getImportOrder(array $tables): array
    {
        // Ordre de priorité pour les tables avec dépendances
        $priorityTables = [
            'roles',
            'permissions',
            'users',
            'agences',
            'banques',
            'parametre_societes',
            'villes',
            'mode_paiements',
            'taux_tvas',
            'categorie_articles',
            'articles',
            'clients',
            'commerciaux',
            'vendeurs',
            'caissiers',
        ];

        $ordered = [];
        $remaining = $tables;

        // Ajouter d'abord les tables prioritaires dans l'ordre
        foreach ($priorityTables as $priorityTable) {
            if (in_array($priorityTable, $remaining)) {
                $ordered[] = $priorityTable;
                $remaining = array_diff($remaining, [$priorityTable]);
            }
        }

        // Ajouter les tables restantes
        $ordered = array_merge($ordered, $remaining);

        return $ordered;
    }

    /**
     * Récupérer la liste des tables à importer uniquement
     */
    private function getOnlyTables(): array
    {
        $onlyOption = $this->option('only-tables');
        if (empty($onlyOption)) {
            return [];
        }

        return array_map('trim', explode(',', $onlyOption));
    }

    /**
     * Préparer les données d'une ligne pour l'insertion
     */
    private function prepareRowData(array $row, array $tableColumns, array $columnInfo): array
    {
        $prepared = [];

        foreach ($row as $key => $value) {
            // Ignorer les colonnes qui n'existent pas dans MySQL
            if (! in_array($key, $tableColumns)) {
                continue;
            }

            $columnType = $columnInfo[$key]['type'] ?? '';
            $isNullable = $columnInfo[$key]['null'] ?? true;
            $defaultValue = $columnInfo[$key]['default'] ?? null;

            // Gérer les valeurs NULL
            if ($value === null || $value === '') {
                if ($isNullable) {
                    $prepared[$key] = null;
                } else {
                    // Utiliser la valeur par défaut ou une valeur appropriée selon le type
                    if ($defaultValue !== null) {
                        $prepared[$key] = $defaultValue;
                    } else {
                        $prepared[$key] = $this->getDefaultValueForType($columnType, $key);
                    }
                }

                continue;
            }

            // Convertir les tableaux/objets en JSON
            if (is_array($value) || is_object($value)) {
                $prepared[$key] = json_encode($value, JSON_UNESCAPED_UNICODE);
            } else {
                // Valider et ajuster les valeurs selon le type de colonne
                $prepared[$key] = $this->validateAndAdjustValue($value, $columnType, $key);
            }
        }

        return $prepared;
    }

    /**
     * Obtenir une valeur par défaut selon le type de colonne
     */
    private function getDefaultValueForType(string $columnType, string $columnName): mixed
    {
        // Valeurs par défaut spécifiques pour certains champs
        $specificDefaults = [
            'stock_maximum' => 0,
            'stock_minimum' => 0,
            'seuil_alerte' => 0,
            'actif' => 1,
            'is_active' => 1,
            'is_system' => 0,
        ];

        if (isset($specificDefaults[$columnName])) {
            return $specificDefaults[$columnName];
        }

        // Valeurs par défaut selon le type
        if (str_contains($columnType, 'int')) {
            return 0;
        }

        if (str_contains($columnType, 'decimal') || str_contains($columnType, 'float') || str_contains($columnType, 'double')) {
            return 0.0;
        }

        if (str_contains($columnType, 'varchar') || str_contains($columnType, 'text')) {
            return '';
        }

        if (str_contains($columnType, 'date')) {
            return '1970-01-01';
        }

        if (str_contains($columnType, 'datetime') || str_contains($columnType, 'timestamp')) {
            return '1970-01-01 00:00:00';
        }

        return null;
    }

    /**
     * Valider et ajuster une valeur selon le type de colonne
     */
    private function validateAndAdjustValue(mixed $value, string $columnType, string $columnName): mixed
    {
        // Gérer les taux de remise (max 100)
        if ($columnName === 'taux_remise' && is_numeric($value) && $value > 100) {
            return 100;
        }

        // Tronquer les chaînes trop longues
        if (is_string($value)) {
            // Gérer VARCHAR
            if (preg_match('/varchar\((\d+)\)/i', $columnType, $matches)) {
                $maxLength = (int) $matches[1];
                if (mb_strlen($value) > $maxLength) {
                    return mb_substr($value, 0, $maxLength);
                }
            }
            // Gérer CHAR
            if (preg_match('/char\((\d+)\)/i', $columnType, $matches) && ! str_contains($columnType, 'varchar')) {
                $maxLength = (int) $matches[1];
                if (mb_strlen($value) > $maxLength) {
                    return mb_substr($value, 0, $maxLength);
                }
            }
        }

        // Gérer les ENUM - vérifier si la valeur est valide
        if (preg_match("/enum\(['\"](.+)['\"]\)/i", $columnType, $matches)) {
            $enumString = str_replace(['"', "'"], '', $matches[1]);
            $enumValues = preg_split("/['\"]?\s*,\s*['\"]?/", $enumString);
            $enumValues = array_map('trim', $enumValues);
            if (! in_array($value, $enumValues, true)) {
                // Utiliser la première valeur par défaut ou null
                return $enumValues[0] ?? null;
            }
        }

        return $value;
    }

    /**
     * Obtenir le nombre d'éléments dans un tableau
     */
    private function getCount(array $data): int
    {
        return count($data);
    }
}
