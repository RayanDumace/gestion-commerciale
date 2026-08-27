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
        Schema::table('lignes_avoirs', function (Blueprint $table) {
            // Champs pour les corrections (erreur de facturation)
            $table->decimal('prix_unitaire_corrige', 15, 2)->nullable()->after('prix_unitaire');
            $table->decimal('taux_tva_corrige', 5, 2)->nullable()->after('taux_tva');
            
            // Champ pour remise commerciale
            $table->decimal('pourcentage_remise', 5, 2)->nullable()->after('taux_tva_corrige');
            
            // Champ pour indiquer si l'article était sélectionné
            $table->boolean('selectionne')->default(false)->after('pourcentage_remise');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_avoirs', function (Blueprint $table) {
            $table->dropColumn(['prix_unitaire_corrige', 'taux_tva_corrige', 'pourcentage_remise', 'selectionne']);
        });
    }
};

