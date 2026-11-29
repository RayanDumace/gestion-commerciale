<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    private const SIMPLE_MAPPINGS = [
        'caissier_caisse' => [
            'caissier_uuid' => ['caissier_id', 'caissiers'],
            'caisse_uuid' => ['caisse_id', 'caisses'],
        ],
        'sessions' => [
            'user_uuid' => ['user_id', 'users'],
        ],
        'location_retours' => [
            'facture_anomalie_uuid' => ['facture_anomalie_id', 'facture_anomalies'],
        ],
        'productions' => [
            'entrepot_uuid' => ['entrepot_id', 'entrepots'],
        ],
        'ligne_ordre_production_m_p_s' => [
            'composant_uuid' => ['composant_id', 'matieres_premieres'],
        ],
        'ligne_ordre_production_marchandises' => [
            'composant_uuid' => ['composant_id', 'marchandises'],
        ],
    ];

    /**
     * @var array<string, array{type: string, id: string, uuid: string, map: array<string, string>}>
     */
    private const POLYMORPHIC_MAPPINGS = [
        'activity_logs' => [
            'type' => 'model_type',
            'id' => 'model_id',
            'uuid' => 'model_uuid',
            'map' => [
                'App\\Models\\Livraison' => 'livraisons',
                'App\\Models\\BordereauLivraison' => 'bordereaux_livraison',
                'App\\Models\\BonCommande' => 'bons_commande',
                'App\\Models\\Proforma' => 'proformas',
                'App\\Models\\User' => 'users',
                'App\\Models\\Role' => 'roles',
                'App\\Models\\Agence' => 'agences',
                'App\\Models\\Commercial' => 'commerciaux',
                'App\\Models\\ClotureJournaliere' => 'clotures_journalieres',
                'App\\Models\\Client' => 'clients',
            ],
        ],
        'ecritures_comptables' => [
            'type' => 'type_source',
            'id' => 'source_id',
            'uuid' => 'source_uuid',
            'map' => [
                'avoir' => 'avoirs',
            ],
        ],
        'users' => [
            'type' => 'authenticatable_type',
            'id' => 'authenticatable_id',
            'uuid' => 'authenticatable_uuid',
            'map' => [
                'App\\Models\\Commercial' => 'commerciaux',
                'App\\Models\\Caissier' => 'caissiers',
                'App\\Models\\Transporteur' => 'transporteurs',
                'App\\Models\\Vendeur' => 'vendeurs',
                'App\\Models\\Magasinier' => 'magasiniers',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::SIMPLE_MAPPINGS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columnsToAdd = [];

            foreach ($columns as $uuidColumn => [$idColumn]) {
                if (! Schema::hasColumn($table, $idColumn)) {
                    continue;
                }

                if (! Schema::hasColumn($table, $uuidColumn)) {
                    $columnsToAdd[] = $uuidColumn;
                }
            }

            if ($columnsToAdd !== []) {
                Schema::table($table, function (Blueprint $table) use ($columnsToAdd): void {
                    foreach ($columnsToAdd as $uuidColumn) {
                        $table->string($uuidColumn)->nullable();
                    }
                });
            }

            foreach ($columns as $uuidColumn => [$idColumn, $targetTable]) {
                if (! Schema::hasColumn($table, $uuidColumn)) {
                    continue;
                }

                $this->backfill($table, $idColumn, $uuidColumn, $targetTable);
            }
        }

        foreach (self::POLYMORPHIC_MAPPINGS as $table => $config) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (! Schema::hasColumn($table, $config['uuid'])) {
                Schema::table($table, function (Blueprint $table) use ($config): void {
                    $table->string($config['uuid'])->nullable();
                });
            }

            $this->backfillPolymorphic($table, $config);
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::POLYMORPHIC_MAPPINGS, true) as $table => $config) {
            $this->dropColumnIfExists($table, $config['uuid']);
        }

        foreach (array_reverse(self::SIMPLE_MAPPINGS, true) as $table => $columns) {
            foreach (array_keys($columns) as $uuidColumn) {
                $this->dropColumnIfExists($table, $uuidColumn);
            }
        }
    }

    /**
     * @param  array{type: string, id: string, uuid: string, map: array<string, string>}  $config
     */
    private function backfillPolymorphic(string $table, array $config): void
    {
        if (
            ! Schema::hasColumn($table, $config['type'])
            || ! Schema::hasColumn($table, $config['id'])
            || ! Schema::hasColumn($table, $config['uuid'])
        ) {
            return;
        }

        $primaryKey = Schema::hasColumn($table, 'id') ? 'id' : null;

        if ($primaryKey === null) {
            return;
        }

        DB::table($table)
            ->select($primaryKey, $config['type'], $config['id'])
            ->whereNull($config['uuid'])
            ->whereNotNull($config['id'])
            ->orderBy($primaryKey)
            ->chunkById(200, function ($rows) use ($table, $config, $primaryKey): void {
                foreach ($rows as $row) {
                    $targetTable = $config['map'][$row->{$config['type']}] ?? null;

                    if (
                        $targetTable === null
                        || ! Schema::hasTable($targetTable)
                        || ! Schema::hasColumn($targetTable, 'uuid')
                    ) {
                        continue;
                    }

                    $uuid = DB::table($targetTable)
                        ->where('id', $row->{$config['id']})
                        ->value('uuid');

                    if ($uuid === null) {
                        continue;
                    }

                    DB::table($table)
                        ->where($primaryKey, $row->{$primaryKey})
                        ->update([$config['uuid'] => $uuid]);
                }
            }, $primaryKey);
    }

    private function backfill(string $table, string $idColumn, string $uuidColumn, string $targetTable): void
    {
        if (! Schema::hasTable($targetTable) || ! Schema::hasColumn($targetTable, 'uuid')) {
            return;
        }

        $primaryKey = Schema::hasColumn($table, 'id')
            ? 'id'
            : (Schema::hasColumn($table, 'session_hash') ? 'session_hash' : null);

        if ($primaryKey === null) {
            return;
        }

        DB::table($table)
            ->select($primaryKey, $idColumn)
            ->whereNull($uuidColumn)
            ->whereNotNull($idColumn)
            ->orderBy($primaryKey)
            ->chunkById(200, function ($rows) use ($table, $idColumn, $uuidColumn, $targetTable, $primaryKey): void {
                foreach ($rows as $row) {
                    $uuid = DB::table($targetTable)
                        ->where('id', $row->{$idColumn})
                        ->value('uuid');

                    if ($uuid === null) {
                        continue;
                    }

                    DB::table($table)
                        ->where($primaryKey, $row->{$primaryKey})
                        ->update([$uuidColumn => $uuid]);
                }
            }, $primaryKey);
    }

    private function dropColumnIfExists(string $table, string $column): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($column): void {
            $table->dropColumn($column);
        });
    }
};
