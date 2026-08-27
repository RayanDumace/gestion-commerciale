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
        // Ajouter taux_tva et montant_precompte aux lignes de bordereau
        Schema::table('lignes_bordereau_livraison', function (Blueprint $table) {
            $table->decimal('taux_tva', 5, 2)->nullable()->after('prix_unitaire');
            $table->decimal('montant_precompte', 15, 2)->nullable()->after('montant_tva');
        });

        // Ajouter montant_precompte à la table principale bordereaux_livraison
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            $table->decimal('montant_precompte', 15, 2)->nullable()->after('montant_tva');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_bordereau_livraison', function (Blueprint $table) {
            $table->dropColumn(['taux_tva', 'montant_precompte']);
        });

        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            $table->dropColumn('montant_precompte');
        });
    }
};

