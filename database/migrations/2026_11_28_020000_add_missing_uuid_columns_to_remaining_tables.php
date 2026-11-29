<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Colonnes UUID manquantes sur des clés étrangères déterministes.
     *
     * Les colonnes legacy correspondantes deviennent nullable : les relations
     * UUID-first n'écrivent que la colonne UUID.
     *
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    private const MAPPINGS = [
        'bons_commande' => [
            'source_location_uuid' => ['source_location_id', 'locations'],
        ],
        'bordereaux_livraison' => [
            'source_location_uuid' => ['source_location_id', 'locations'],
        ],
        'factures' => [
            'source_location_uuid' => ['source_location_id', 'locations'],
        ],
        'proformas' => [
            'source_location_uuid' => ['source_location_id', 'locations'],
        ],
        // caissier_caisse est volontairement exclu : ses relations many-to-many
        // reçoivent des identifiants legacy et basculeraient en UUID-first.
        'database_migrations_history' => [
            'agence_uuid' => ['agence_id', 'agences'],
        ],
        'ligne_location_prolongations' => [
            'location_prolongation_uuid' => ['location_prolongation_id', 'location_prolongations'],
            'article_uuid' => ['article_id', 'articles'],
        ],
        'ligne_location_retours' => [
            'location_retour_uuid' => ['location_retour_id', 'location_retours'],
            'ligne_location_uuid' => ['ligne_location_id', 'ligne_locations'],
            'article_uuid' => ['article_id', 'articles'],
        ],
        'ligne_locations' => [
            'location_uuid' => ['location_id', 'locations'],
            'article_uuid' => ['article_id', 'articles'],
        ],
        'livraison_point_articles' => [
            'livraison_point_uuid' => ['livraison_point_id', 'livraison_points'],
            'ligne_livraison_uuid' => ['ligne_livraison_id', 'lignes_livraison'],
            'article_uuid' => ['article_id', 'articles'],
        ],
        'livraison_points' => [
            'livraison_uuid' => ['livraison_id', 'livraisons'],
        ],
        'livraison_positions' => [
            'livraison_uuid' => ['livraison_id', 'livraisons'],
            'livraison_point_uuid' => ['livraison_point_id', 'livraison_points'],
            'user_uuid' => ['user_id', 'users'],
        ],
        'livraisons' => [
            'tournee_uuid' => ['tournee_id', 'tournees'],
            'facture_uuid' => ['facture_id', 'factures'],
        ],
        'location_prolongations' => [
            'location_uuid' => ['location_id', 'locations'],
            'facture_uuid' => ['facture_id', 'factures'],
        ],
        'location_retours' => [
            'location_uuid' => ['location_id', 'locations'],
            'agence_uuid' => ['agence_id', 'agences'],
            'client_uuid' => ['client_id', 'clients'],
            'prolongation_uuid' => ['prolongation_id', 'location_prolongations'],
        ],
        'locations' => [
            'client_uuid' => ['client_id', 'clients'],
            'agence_uuid' => ['agence_id', 'agences'],
            'commercial_uuid' => ['commercial_id', 'commerciaux'],
            'vendeur_uuid' => ['vendeur_id', 'vendeurs'],
            'mode_paiement_uuid' => ['mode_paiement_id', 'mode_paiements'],
            'ville_uuid' => ['ville_id', 'villes'],
            'facture_uuid' => ['facture_id', 'factures'],
            'proforma_uuid' => ['proforma_id', 'proformas'],
            'bon_commande_uuid' => ['bon_commande_id', 'bons_commande'],
            'bordereau_livraison_uuid' => ['bordereau_livraison_id', 'bordereaux_livraison'],
        ],
        'tournees' => [
            'agence_uuid' => ['agence_id', 'agences'],
            'transporteur_uuid' => ['transporteur_id', 'transporteurs'],
        ],
        'user_presences' => [
            'user_uuid' => ['user_id', 'users'],
        ],
    ];

    public function up(): void
    {
        foreach (self::MAPPINGS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columnsToAdd = [];
            $legacyColumnsToRelax = [];

            foreach ($columns as $uuidColumn => [$idColumn, $targetTable]) {
                if (
                    ! Schema::hasColumn($table, $idColumn)
                    || ! Schema::hasTable($targetTable)
                    || ! Schema::hasColumn($targetTable, 'uuid')
                ) {
                    continue;
                }

                if (! Schema::hasColumn($table, $uuidColumn)) {
                    $columnsToAdd[] = $uuidColumn;
                }

                $legacyColumnsToRelax[] = $idColumn;
            }

            if ($columnsToAdd !== [] || $legacyColumnsToRelax !== []) {
                Schema::table($table, function (Blueprint $table) use ($columnsToAdd, $legacyColumnsToRelax): void {
                    foreach ($columnsToAdd as $uuidColumn) {
                        $table->string($uuidColumn)->nullable();
                    }

                    foreach ($legacyColumnsToRelax as $idColumn) {
                        $table->unsignedBigInteger($idColumn)->nullable()->change();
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
    }

    public function down(): void
    {
        foreach (array_reverse(self::MAPPINGS, true) as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $table) use ($columns): void {
                foreach (array_keys($columns) as $uuidColumn) {
                    if (Schema::hasColumn($table->getTable(), $uuidColumn)) {
                        $table->dropColumn($uuidColumn);
                    }
                }
            });
        }
    }

    private function backfill(string $table, string $idColumn, string $uuidColumn, string $targetTable): void
    {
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
            ->chunk(200, function ($rows) use ($table, $idColumn, $uuidColumn, $targetTable, $primaryKey): void {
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
            });
    }
};
