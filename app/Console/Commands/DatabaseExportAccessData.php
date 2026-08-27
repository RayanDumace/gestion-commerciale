<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseExportAccessData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:export-all-data {--output=storage/app/database_export.json} {--exclude-tables=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Exporter toutes les données de la base de données SQLite vers un fichier JSON';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Exportation de toutes les données depuis SQLite...');

        // Vérifier que nous sommes bien sur SQLite
        if (config('database.default') !== 'sqlite') {
            $this->error('La base de données par défaut n\'est pas SQLite. Utilisez SQLite pour exporter les données.');

            return Command::FAILURE;
        }

        $outputPath = $this->option('output');
        $excludeTables = $this->getExcludedTables();

        try {
            // Récupérer toutes les tables
            $tables = $this->getAllTables($excludeTables);
            $this->info("📊 {$this->getCount($tables)} tables trouvées à exporter");

            $exportData = [];
            $counts = [];
            $progressBar = $this->output->createProgressBar($this->getCount($tables));
            $progressBar->start();

            // Exporter chaque table
            foreach ($tables as $tableName) {
                try {
                    $tableData = DB::table($tableName)->get()->map(function ($row) {
                        return (array) $row;
                    })->toArray();

                    $exportData[$tableName] = $tableData;
                    $counts[$tableName] = $this->getCount($tableData);
                    $progressBar->advance();
                } catch (\Exception $e) {
                    $this->newLine();
                    $this->warn("⚠️  Erreur lors de l'exportation de la table {$tableName} : {$e->getMessage()}");
                    $progressBar->advance();
                }
            }

            $progressBar->finish();
            $this->newLine();

            // Ajouter les métadonnées de l'export
            $exportData['metadata'] = [
                'exported_at' => now()->toIso8601String(),
                'source_database' => 'sqlite',
                'laravel_version' => app()->version(),
                'tables_exported' => array_keys($exportData),
                'excluded_tables' => $excludeTables,
                'counts' => $counts,
                'total_tables' => $this->getCount($tables),
                'total_records' => array_sum($counts),
            ];

            // Sauvegarder dans un fichier JSON
            $this->info('💾 Sauvegarde du fichier JSON...');
            $jsonContent = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            File::put($outputPath, $jsonContent);

            $this->newLine();
            $this->info('✅ Exportation terminée avec succès !');
            $this->info("📁 Fichier sauvegardé : {$outputPath}");
            $this->info("📊 Total : {$exportData['metadata']['total_records']} enregistrements dans {$exportData['metadata']['total_tables']} tables");
            $this->newLine();

            // Afficher un résumé des tables exportées
            $summaryData = [];
            foreach ($counts as $table => $count) {
                $summaryData[] = [$table, $count];
            }

            // Trier par nombre d'enregistrements décroissant
            usort($summaryData, function ($a, $b) {
                return $b[1] <=> $a[1];
            });

            $this->table(
                ['Table', 'Nombre d\'enregistrements'],
                array_slice($summaryData, 0, 20) // Afficher les 20 premières tables
            );

            if ($this->getCount($summaryData) > 20) {
                $remaining = $this->getCount($summaryData) - 20;
                $this->info("... et {$remaining} autres tables");
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Erreur lors de l'exportation : {$e->getMessage()}");
            $this->error($e->getTraceAsString());

            return Command::FAILURE;
        }
    }

    /**
     * Récupérer toutes les tables de la base de données
     */
    private function getAllTables(array $excludeTables = []): array
    {
        $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        $tableNames = array_map(function ($table) {
            return $table->name;
        }, $tables);

        // Exclure les tables spécifiées
        if (! empty($excludeTables)) {
            $tableNames = array_filter($tableNames, function ($tableName) use ($excludeTables) {
                return ! in_array($tableName, $excludeTables);
            });
        }

        return array_values($tableNames);
    }

    /**
     * Récupérer la liste des tables à exclure
     */
    private function getExcludedTables(): array
    {
        $excludeOption = $this->option('exclude-tables');
        if (empty($excludeOption)) {
            // Tables système à exclure par défaut
            return ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];
        }

        return array_map('trim', explode(',', $excludeOption));
    }

    /**
     * Obtenir le nombre d'éléments dans un tableau
     */
    private function getCount(array $data): int
    {
        return count($data);
    }
}
