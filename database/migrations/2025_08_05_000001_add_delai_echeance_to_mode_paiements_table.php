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
        Schema::table('mode_paiements', function (Blueprint $table) {
            $table->integer('delai_echeance')->default(30)->after('description');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mode_paiements', function (Blueprint $table) {
            $table->dropColumn('delai_echeance');
        });
    }
};
