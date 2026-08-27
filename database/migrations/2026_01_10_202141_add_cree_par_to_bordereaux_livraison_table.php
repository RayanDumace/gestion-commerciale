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
            // Ajouter le champ cree_par pour enregistrer qui a créé le bordereau
            $table->foreignId('cree_par')->nullable()->constrained('users')->onDelete('set null')->after('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Supprimer la clé étrangère d'abord
            $table->dropForeign(['cree_par']);
            
            // Supprimer le champ
            $table->dropColumn('cree_par');
        });
    }
};
