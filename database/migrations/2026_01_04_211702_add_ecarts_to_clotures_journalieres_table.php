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
        Schema::table('clotures_journalieres', function (Blueprint $table) {
            $table->json('ecarts')->nullable()->after('commentaire')->comment('Écarts détectés avec leurs justifications');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clotures_journalieres', function (Blueprint $table) {
            $table->dropColumn('ecarts');
        });
    }
};
