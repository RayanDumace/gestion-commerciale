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
        Schema::table('livraisons', function (Blueprint $table) {
            // Ajouter le champ commence_par pour enregistrer qui a commencé la livraison
            $table->foreignId('commence_par')->nullable()->after('statut')->constrained('users')->onDelete('set null');
            
            // Ajouter le champ termine_par pour enregistrer qui a terminé la livraison
            $table->foreignId('termine_par')->nullable()->after('commence_par')->constrained('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('livraisons', function (Blueprint $table) {
            // Supprimer les clés étrangères d'abord
            $table->dropForeign(['commence_par']);
            $table->dropForeign(['termine_par']);
            
            // Supprimer les champs
            $table->dropColumn(['commence_par', 'termine_par']);
        });
    }
};
