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
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            // Ajouter la colonne precompte après la colonne tva
            $table->decimal('precompte', 5, 2)->default(0)->after('tva');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            $table->dropColumn('precompte');
        });
    }
};
