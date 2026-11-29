<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reconnecte les bordereaux dont les clés UUID sont présentes mais dont la
     * clé legacy est restée null, puis applique le transporteur défaut aux
     * bordereaux réellement sans transporteur.
     */
    public function up(): void
    {
        $this->backfillFromUuid('transporteur_id', 'transporteur_uuid', 'transporteurs');
        $this->backfillFromUuid('facture_normale_id', 'facture_normale_uuid', 'factures');
        $this->backfillFactureNormaleFromBonCommande();
        $this->applyDefaultTransporteur();
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfillFromUuid(string $idColumn, string $uuidColumn, string $referenceTable): void
    {
        if (
            ! Schema::hasTable('bordereaux_livraison')
            || ! Schema::hasColumn('bordereaux_livraison', $idColumn)
            || ! Schema::hasColumn('bordereaux_livraison', $uuidColumn)
            || ! Schema::hasTable($referenceTable)
            || ! Schema::hasColumn($referenceTable, 'uuid')
        ) {
            return;
        }

        DB::table('bordereaux_livraison')
            ->whereNull($idColumn)
            ->whereNotNull($uuidColumn)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($idColumn, $uuidColumn, $referenceTable): void {
                foreach ($rows as $row) {
                    $id = DB::table($referenceTable)
                        ->where('uuid', $row->{$uuidColumn})
                        ->value('id');

                    if ($id === null) {
                        continue;
                    }

                    DB::table('bordereaux_livraison')
                        ->where('id', $row->id)
                        ->update([$idColumn => $id]);
                }
            });
    }

    private function backfillFactureNormaleFromBonCommande(): void
    {
        if (
            ! Schema::hasTable('bordereaux_livraison')
            || ! Schema::hasColumn('bordereaux_livraison', 'facture_normale_id')
            || ! Schema::hasColumn('bordereaux_livraison', 'bon_commande_id')
            || ! Schema::hasTable('factures')
            || ! Schema::hasColumn('factures', 'source_bon_commande_id')
        ) {
            return;
        }

        DB::table('bordereaux_livraison')
            ->whereNull('facture_normale_id')
            ->whereNotNull('bon_commande_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $factureIds = DB::table('factures')
                        ->where('source_bon_commande_id', $row->bon_commande_id)
                        ->distinct()
                        ->pluck('id');

                    if ($factureIds->count() !== 1) {
                        continue;
                    }

                    DB::table('bordereaux_livraison')
                        ->where('id', $row->id)
                        ->update(['facture_normale_id' => $factureIds->first()]);
                }
            });
    }

    private function applyDefaultTransporteur(): void
    {
        if (
            ! Schema::hasTable('transporteurs')
            || ! Schema::hasTable('bordereaux_livraison')
        ) {
            return;
        }

        $uuid = config('import.default_transporteur_uuid');
        $id = config('import.default_transporteur_id');

        if (blank($uuid) && blank($id)) {
            return;
        }

        $query = DB::table('transporteurs');

        if (filled($uuid) && Schema::hasColumn('transporteurs', 'uuid')) {
            $query->where('uuid', $uuid);
        } elseif (filled($id)) {
            $query->where('id', $id);
        } else {
            return;
        }

        $transporteur = $query->first();

        if ($transporteur === null) {
            throw new RuntimeException('Le transporteur défaut configuré est introuvable dans la table transporteurs.');
        }

        $hasId = Schema::hasColumn('bordereaux_livraison', 'transporteur_id');
        $hasUuid = Schema::hasColumn('bordereaux_livraison', 'transporteur_uuid');

        if (! $hasId && ! $hasUuid) {
            return;
        }

        $values = [];

        if ($hasId) {
            $values['transporteur_id'] = $transporteur->id;
        }

        if ($hasUuid && isset($transporteur->uuid)) {
            $values['transporteur_uuid'] = $transporteur->uuid;
        }

        $bordereaux = DB::table('bordereaux_livraison');

        if ($hasId) {
            $bordereaux->whereNull('transporteur_id');
        }

        if ($hasUuid) {
            $bordereaux->whereNull('transporteur_uuid');
        }

        $bordereaux->update($values);
    }
};
