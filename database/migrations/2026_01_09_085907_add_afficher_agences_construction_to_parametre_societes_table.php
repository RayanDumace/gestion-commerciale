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
        Schema::table('parametre_societes', function (Blueprint $table) {
            $table->boolean('afficher_agences_construction')->default(false)->after('modele_facture_complet');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parametre_societes', function (Blueprint $table) {
            $table->dropColumn('afficher_agences_construction');
        });
    }
};
