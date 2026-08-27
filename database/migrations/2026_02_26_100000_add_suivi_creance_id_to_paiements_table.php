<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lier les paiements enregistrés via une créance manuelle à cette créance.
     * Les paiements caisse (sans suivi_creance_id) ne s'affichent pas dans l'historique de la créance.
     */
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->unsignedBigInteger('suivi_creance_id')->nullable()->after('facture_vente_direct_id');
            $table->foreign('suivi_creance_id')->references('id')->on('suivi_creances')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropForeign(['suivi_creance_id']);
            $table->dropColumn('suivi_creance_id');
        });
    }
};
