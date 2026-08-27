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
        Schema::table('parametres_comptables_mp', function (Blueprint $table) {
            // Supprimer les comptes liés aux achats et stock (déplacés vers Gestion Stock)
            $table->dropColumn([
                'achats_mp',
                'stock_mp',
                'consommation_mp'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parametres_comptables_mp', function (Blueprint $table) {
            // Restaurer les colonnes supprimées
            $table->string('achats_mp', 20)->nullable();
            $table->string('stock_mp', 20)->nullable();
            $table->string('consommation_mp', 20)->nullable();
        });
    }
};
