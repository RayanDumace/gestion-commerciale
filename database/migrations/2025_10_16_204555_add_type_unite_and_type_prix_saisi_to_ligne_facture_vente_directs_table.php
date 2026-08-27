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
            // Ajouter la colonne type_unite après unite
            $table->string('type_unite')->default('pack')->after('unite')->comment('piece ou pack - unité de vente');
            
            // Ajouter la colonne type_prix_saisi après type_unite
            $table->string('type_prix_saisi')->default('pack')->after('type_unite')->comment('piece ou pack - indique si le prix saisi est pour une pièce ou un pack');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            $table->dropColumn(['type_unite', 'type_prix_saisi']);
        });
    }
};
