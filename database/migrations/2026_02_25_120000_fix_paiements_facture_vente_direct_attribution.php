<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Corrige les paiements historiques mal attribués : ceux dont facture_id
     * pointe vers un id de facture_vente_directs sont rattachés à la FVD
     * (facture_vente_direct_id) et détachés de la table factures (facture_id = null).
     * À exécuter après backup de la base.
     */
    public function up(): void
    {
        $fvdIds = DB::table('facture_vente_directs')->pluck('id');

        if ($fvdIds->isEmpty()) {
            return;
        }

        DB::table('paiements')
            ->whereNotNull('facture_id')
            ->whereIn('facture_id', $fvdIds->toArray())
            ->whereNull('facture_vente_direct_id')
            ->orderBy('id')
            ->chunk(500, function ($paiements) {
                foreach ($paiements as $p) {
                    DB::table('paiements')
                        ->where('id', $p->id)
                        ->update([
                            'facture_vente_direct_id' => $p->facture_id,
                            'facture_id' => null,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     * Remet facture_id à partir de facture_vente_direct_id pour les lignes
     * qui viennent d’être migrées (facture_id était dans facture_vente_directs).
     */
    public function down(): void
    {
        // Migration de donnees : rollback volontairement vide.
    }
};
