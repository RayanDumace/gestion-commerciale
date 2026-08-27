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
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['taux_tva', 'prix_vente_ht']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->decimal('taux_tva', 5, 2)->nullable()->after('prix_detailant');
            $table->decimal('prix_vente_ht', 15, 2)->nullable()->after('prix_achat');
        });
    }
};
