<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Deuxième passe : elle utilise les liens déjà fiables (IDs legacy et livraisons)
     * plutôt que les seuls codes documentaires pour réparer les derniers liens manquants.
     */
    public function up(): void
    {
        $this->backfillFromReciprocal('proformas', 'facture_uuid', 'id', 'factures', 'source_proforma_id', 'uuid');
        $this->backfillFromReciprocal('factures', 'source_proforma_id', 'uuid', 'proformas', 'facture_uuid', 'id');

        $this->backfillFromReciprocal('bons_commande', 'facture_uuid', 'id', 'factures', 'source_bon_commande_id', 'uuid');
        $this->backfillFromReciprocal('factures', 'source_bon_commande_id', 'uuid', 'bons_commande', 'facture_uuid', 'id');

        $this->backfillBordereauxFromBonCommande();
        $this->backfillFromReciprocal('bordereaux_livraison', 'transporteur_uuid', 'uuid', 'livraisons', 'bordereau_uuid', 'transporteur_uuid');
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfillFromReciprocal(
        string $sourceTable,
        string $sourceColumn,
        string $sourceKeyColumn,
        string $targetTable,
        string $targetLookupColumn,
        string $targetValueColumn,
    ): void {
        if (
            ! Schema::hasTable($sourceTable)
            || ! Schema::hasColumn($sourceTable, $sourceColumn)
            || ! Schema::hasColumn($sourceTable, $sourceKeyColumn)
            || ! Schema::hasTable($targetTable)
            || ! Schema::hasColumn($targetTable, $targetLookupColumn)
            || ! Schema::hasColumn($targetTable, $targetValueColumn)
        ) {
            return;
        }

        DB::table($sourceTable)
            ->whereNull($sourceColumn)
            ->whereNotNull($sourceKeyColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($sourceTable, $sourceColumn, $sourceKeyColumn, $targetTable, $targetLookupColumn, $targetValueColumn): void {
                foreach ($rows as $row) {
                    $key = $row->{$sourceKeyColumn};
                    $values = DB::table($targetTable)
                        ->where($targetLookupColumn, $key)
                        ->whereNotNull($targetValueColumn)
                        ->distinct()
                        ->pluck($targetValueColumn);

                    if ($values->count() !== 1) {
                        continue;
                    }

                    DB::table($sourceTable)
                        ->where('id', $row->id)
                        ->update([$sourceColumn => $values->first()]);
                }
            });
    }

    private function backfillBordereauxFromBonCommande(): void
    {
        if (
            ! Schema::hasTable('bordereaux_livraison')
            || ! Schema::hasColumn('bordereaux_livraison', 'bon_commande_uuid')
            || ! Schema::hasColumn('bordereaux_livraison', 'facture_normale_uuid')
            || ! Schema::hasTable('bons_commande')
            || ! Schema::hasTable('factures')
            || ! Schema::hasColumn('factures', 'source_bon_commande_id')
            || ! Schema::hasColumn('factures', 'uuid')
        ) {
            return;
        }

        DB::table('bordereaux_livraison')
            ->whereNull('facture_normale_uuid')
            ->whereNotNull('bon_commande_uuid')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $bonCommandeId = DB::table('bons_commande')
                        ->where('uuid', $row->bon_commande_uuid)
                        ->value('id');

                    if ($bonCommandeId === null) {
                        continue;
                    }

                    $factureUuids = DB::table('factures')
                        ->where('source_bon_commande_id', $bonCommandeId)
                        ->whereNotNull('uuid')
                        ->distinct()
                        ->pluck('uuid');

                    if ($factureUuids->count() !== 1) {
                        continue;
                    }

                    DB::table('bordereaux_livraison')
                        ->where('id', $row->id)
                        ->update(['facture_normale_uuid' => $factureUuids->first()]);
                }
            });
    }
};
