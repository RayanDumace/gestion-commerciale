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
            $table->decimal('prix_grossiste', 15, 2)->nullable()->after('prix_vente_ht')->comment('Prix de vente HT pour les grossistes');
            $table->decimal('prix_detailant', 15, 2)->nullable()->after('prix_grossiste')->comment('Prix de vente HT pour les détaillants');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['prix_grossiste', 'prix_detailant']);
        });
    }
};
