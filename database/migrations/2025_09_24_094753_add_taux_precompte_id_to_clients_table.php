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
        Schema::table('clients', function (Blueprint $table) {
            $table->unsignedBigInteger('taux_precompte_id')->nullable()->after('taux_tva_id');
            $table->foreign('taux_precompte_id')->references('id')->on('taux_precomptes')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign(['taux_precompte_id']);
            $table->dropColumn('taux_precompte_id');
        });
    }
};
