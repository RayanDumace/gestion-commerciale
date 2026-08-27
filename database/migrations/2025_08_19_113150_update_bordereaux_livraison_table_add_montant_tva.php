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
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Ajouter le champ montant_tva
            $table->decimal('montant_tva', 15, 2)->default(0)->after('montant_ht');

            // Supprimer le champ numero_livraison qui n'est plus nécessaire
            $table->dropColumn('numero_livraison');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Supprimer le champ montant_tva
            $table->dropColumn('montant_tva');

            // Remettre le champ numero_livraison
            $table->string('numero_livraison')->after('facture_id');
        });
    }
};
