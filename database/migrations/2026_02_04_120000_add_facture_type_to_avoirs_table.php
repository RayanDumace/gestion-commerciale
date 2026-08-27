<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ajoute facture_type pour distinguer avoirs liés à facture_vente_directs
     * vs factures (converties). Évite de sommer des avoirs d'une autre table
     * quand facture_reference peut exister dans les deux (même id).
     */
    public function up(): void
    {
        Schema::table('avoirs', function (Blueprint $table) {
            $table->string('facture_type', 32)->nullable()->after('facture_reference');
        });

        // Rétro remplir : avoirs dont facture_reference existe dans facture_vente_directs
        DB::table('avoirs')
            ->whereIn('facture_reference', DB::table('facture_vente_directs')->select('id'))
            ->update(['facture_type' => 'facture_vente_direct']);

        // Ceux restants dont facture_reference existe dans factures
        DB::table('avoirs')
            ->whereNull('facture_type')
            ->whereIn('facture_reference', DB::table('factures')->select('id'))
            ->update(['facture_type' => 'facture']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avoirs', function (Blueprint $table) {
            $table->dropColumn('facture_type');
        });
    }
};
