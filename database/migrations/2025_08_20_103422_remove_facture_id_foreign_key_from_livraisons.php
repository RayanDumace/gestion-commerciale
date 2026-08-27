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
            // Supprimer la contrainte de clé étrangère sur facture_id si elle existe
            try {
                $table->dropForeign(['facture_id']);
            } catch (\Exception $e) {
                // La contrainte n'existe pas, on continue
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('livraisons', function (Blueprint $table) {
            // Ne pas recréer la contrainte car la table factures_vente_direct n'existe pas
        });
    }
};
