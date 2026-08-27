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
        Schema::table('comptes_bancaires', function (Blueprint $table) {
            // Ajouter la colonne compte_comptable si elle n'existe pas
            if (!Schema::hasColumn('comptes_bancaires', 'compte_comptable')) {
                $table->string('compte_comptable', 20)->nullable()->after('banque_id');
            }

            // Ajouter la colonne deleted_at pour le soft delete
            if (!Schema::hasColumn('comptes_bancaires', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comptes_bancaires', function (Blueprint $table) {
            // Supprimer la colonne compte_comptable
            if (Schema::hasColumn('comptes_bancaires', 'compte_comptable')) {
                $table->dropColumn('compte_comptable');
            }

            // Supprimer la colonne deleted_at
            if (Schema::hasColumn('comptes_bancaires', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
