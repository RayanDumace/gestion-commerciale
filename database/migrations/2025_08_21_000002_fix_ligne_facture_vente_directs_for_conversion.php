<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            // Ajouter les champs manquants pour la conversion
            $table->string('designation')->nullable()->after('article_id');
            $table->decimal('montant_ht', 15, 2)->default(0)->after('total_ligne_ht');
            $table->decimal('montant_tva', 15, 2)->default(0)->after('montant_ht');
            $table->decimal('montant_ttc', 15, 2)->default(0)->after('montant_tva');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            // Supprimer les colonnes ajoutées
            $table->dropColumn([
                'designation',
                'montant_ht',
                'montant_tva',
                'montant_ttc'
            ]);
        });
    }
};
