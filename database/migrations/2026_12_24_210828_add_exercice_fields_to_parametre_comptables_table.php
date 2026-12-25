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
        Schema::table('parametre_comptables', function (Blueprint $table) {
            $table->date('exercice_debut')->nullable()->after('monnaie_decimales_active');
            $table->date('exercice_fin')->nullable()->after('exercice_debut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parametre_comptables', function (Blueprint $table) {
            $table->dropColumn('exercice_fin');
            $table->dropColumn('exercice_debut');
        });
    }
};
