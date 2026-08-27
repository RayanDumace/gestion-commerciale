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
            // Rendre matiere_premiere_produite_id nullable
            $table->unsignedBigInteger('matiere_premiere_produite_id')->nullable()->change();

            // Rendre ordre_production_m_p_id nullable (car il peut être pour les marchandises)
            $table->unsignedBigInteger('ordre_production_m_p_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            // Remettre les champs comme NOT NULL
            $table->unsignedBigInteger('matiere_premiere_produite_id')->nullable(false)->change();
            $table->unsignedBigInteger('ordre_production_m_p_id')->nullable(false)->change();
        });
    }
};
