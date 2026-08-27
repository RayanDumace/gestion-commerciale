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
        Schema::table('conversions_bordereau_factures', function (Blueprint $table) {
            // Supprimer l'ancienne contrainte qui référence facture_vente_directs
            $table->dropForeign(['facture_id']);
            
            // Ajouter la nouvelle contrainte qui référence factures (factures normales)
            $table->foreign('facture_id')->references('id')->on('factures')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversions_bordereau_factures', function (Blueprint $table) {
            // Remettre l'ancienne contrainte
            $table->dropForeign(['facture_id']);
            $table->foreign('facture_id')->references('id')->on('facture_vente_directs')->onDelete('cascade');
        });
    }
};
