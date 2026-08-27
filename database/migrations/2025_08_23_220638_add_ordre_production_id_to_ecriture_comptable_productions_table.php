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
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            $table->unsignedBigInteger('ordre_production_id')->nullable()->after('ordre_production_m_p_id');
            $table->foreign('ordre_production_id')->references('id')->on('ordres_production')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            $table->dropForeign(['ordre_production_id']);
            $table->dropColumn('ordre_production_id');
        });
    }
};
