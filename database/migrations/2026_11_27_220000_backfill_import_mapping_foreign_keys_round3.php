<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Troisième passe : propagation le long des chaînes documentaires déjà fiables
     * (PR -> BC -> FA) sans jamais deviner à partir de dates, montants ou clients.
     */
    public function up(): void
    {
        $this->backfillBonCommandeProforma();
        $this->backfillProformaFacture();
        $this->backfillProformaBonCommande();
        $this->backfillFactureCommercial();
    }

    /**
     * Les valeurs ajoutées sont indiscernables de celles déjà présentes.
     */
    public function down(): void
    {
        // Intentionnellement vide.
    }

    private function backfillBonCommandeProforma(): void
    {
        if (
            ! Schema::hasTable('bons_commande')
            || ! Schema::hasColumn('bons_commande', 'proforma_uuid')
            || ! Schema::hasColumn('bons_commande', 'facture_uuid')
            || ! Schema::hasTable('factures')
            || ! Schema::hasColumn('factures', 'uuid')
            || ! Schema::hasColumn('factures', 'source_proforma_id')
            || ! Schema::hasTable('proformas')
            || ! Schema::hasColumn('proformas', 'uuid')
        ) {
            return;
        }

        DB::table('bons_commande')
            ->whereNull('proforma_uuid')
            ->whereNotNull('facture_uuid')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $proformaId = DB::table('factures')
                        ->where('uuid', $row->facture_uuid)
                        ->whereNotNull('source_proforma_id')
                        ->value('source_proforma_id');

                    if ($proformaId === null) {
                        continue;
                    }

                    $proformaUuid = DB::table('proformas')
                        ->where('id', $proformaId)
                        ->value('uuid');

                    if ($proformaUuid !== null) {
                        DB::table('bons_commande')
                            ->where('id', $row->id)
                            ->update(['proforma_uuid' => $proformaUuid]);
                    }
                }
            });
    }

    private function backfillProformaFacture(): void
    {
        if (
            ! Schema::hasTable('proformas')
            || ! Schema::hasColumn('proformas', 'facture_uuid')
            || ! Schema::hasColumn('proformas', 'bon_commande_uuid')
            || ! Schema::hasTable('bons_commande')
            || ! Schema::hasColumn('bons_commande', 'uuid')
            || ! Schema::hasColumn('bons_commande', 'facture_uuid')
        ) {
            return;
        }

        DB::table('proformas')
            ->whereNull('facture_uuid')
            ->whereNotNull('bon_commande_uuid')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $factureUuid = DB::table('bons_commande')
                        ->where('uuid', $row->bon_commande_uuid)
                        ->whereNotNull('facture_uuid')
                        ->value('facture_uuid');

                    if ($factureUuid !== null) {
                        DB::table('proformas')
                            ->where('id', $row->id)
                            ->update(['facture_uuid' => $factureUuid]);
                    }
                }
            });
    }

    private function backfillProformaBonCommande(): void
    {
        if (
            ! Schema::hasTable('proformas')
            || ! Schema::hasColumn('proformas', 'bon_commande_uuid')
            || ! Schema::hasColumn('proformas', 'facture_uuid')
            || ! Schema::hasTable('factures')
            || ! Schema::hasColumn('factures', 'uuid')
            || ! Schema::hasColumn('factures', 'source_bon_commande_id')
            || ! Schema::hasTable('bons_commande')
            || ! Schema::hasColumn('bons_commande', 'uuid')
        ) {
            return;
        }

        DB::table('proformas')
            ->whereNull('bon_commande_uuid')
            ->whereNotNull('facture_uuid')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $bonCommandeId = DB::table('factures')
                        ->where('uuid', $row->facture_uuid)
                        ->whereNotNull('source_bon_commande_id')
                        ->value('source_bon_commande_id');

                    if ($bonCommandeId === null) {
                        continue;
                    }

                    $bonCommandeUuid = DB::table('bons_commande')
                        ->where('id', $bonCommandeId)
                        ->value('uuid');

                    if ($bonCommandeUuid !== null) {
                        DB::table('proformas')
                            ->where('id', $row->id)
                            ->update(['bon_commande_uuid' => $bonCommandeUuid]);
                    }
                }
            });
    }

    private function backfillFactureCommercial(): void
    {
        if (
            ! Schema::hasTable('factures')
            || ! Schema::hasColumn('factures', 'commercial_uuid')
            || ! Schema::hasColumn('factures', 'uuid')
            || ! Schema::hasTable('proformas')
            || ! Schema::hasColumn('proformas', 'facture_uuid')
            || ! Schema::hasColumn('proformas', 'commercial_uuid')
        ) {
            return;
        }

        DB::table('factures')
            ->whereNull('commercial_uuid')
            ->whereNotNull('uuid')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $commercialUuids = DB::table('proformas')
                        ->where('facture_uuid', $row->uuid)
                        ->whereNotNull('commercial_uuid')
                        ->distinct()
                        ->pluck('commercial_uuid');

                    if ($commercialUuids->count() !== 1) {
                        continue;
                    }

                    DB::table('factures')
                        ->where('id', $row->id)
                        ->update(['commercial_uuid' => $commercialUuids->first()]);
                }
            });
    }
};
