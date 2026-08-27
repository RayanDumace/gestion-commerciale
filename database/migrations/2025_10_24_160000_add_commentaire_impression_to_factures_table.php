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
        if (!Schema::hasTable('factures')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('factures', 'commentaire_impression')) {
            Schema::table('factures', function (Blueprint $table) {
                $table->text('commentaire_impression')->nullable()->after('commentaire');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('factures')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('factures', 'commentaire_impression')) {
            Schema::table('factures', function (Blueprint $table) {
                $table->dropColumn('commentaire_impression');
            });
        }
    }
};

