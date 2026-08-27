<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Normaliser les statuts des factures de vente directe
        // Remplacer "validée" par "validee" (sans accent)
        DB::table('facture_vente_directs')
            ->where('statut', 'validée')
            ->update(['statut' => 'validee']);

        // Remplacer "annulée" par "annulee" (sans accent)
        DB::table('facture_vente_directs')
            ->where('statut', 'annulée')
            ->update(['statut' => 'annulee']);

        // Remplacer "valide" par "validee" (format court)
        DB::table('facture_vente_directs')
            ->where('statut', 'valide')
            ->update(['statut' => 'validee']);

        // Remplacer "annule" par "annulee" (format court)
        DB::table('facture_vente_directs')
            ->where('statut', 'annule')
            ->update(['statut' => 'annulee']);

        // Aussi normaliser les mouvements de caisse
        DB::table('mouvements_caisse')
            ->where('statut', 'validé')
            ->update(['statut' => 'valide']);

        DB::table('mouvements_caisse')
            ->where('statut', 'validée')
            ->update(['statut' => 'valide']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remettre les accents si on rollback
        DB::table('facture_vente_directs')
            ->where('statut', 'validee')
            ->update(['statut' => 'validée']);

        DB::table('facture_vente_directs')
            ->where('statut', 'annulee')
            ->update(['statut' => 'annulée']);

        DB::table('mouvements_caisse')
            ->where('statut', 'valide')
            ->update(['statut', 'validée']);
    }
};

