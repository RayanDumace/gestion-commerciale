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
        if (!Schema::hasTable('proformas')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('proformas', 'commentaire_impression')) {
            Schema::table('proformas', function (Blueprint $table) {
                $table->text('commentaire_impression')->nullable()->after('commentaire');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('proformas')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('proformas', 'commentaire_impression')) {
            Schema::table('proformas', function (Blueprint $table) {
                $table->dropColumn('commentaire_impression');
            });
        }
    }
};
