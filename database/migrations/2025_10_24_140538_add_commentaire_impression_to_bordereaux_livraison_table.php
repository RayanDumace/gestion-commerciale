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
        if (!Schema::hasTable('bordereaux_livraison')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('bordereaux_livraison', 'commentaire_impression')) {
            Schema::table('bordereaux_livraison', function (Blueprint $table) {
                $table->text('commentaire_impression')->nullable()->after('observations');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('bordereaux_livraison')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('bordereaux_livraison', 'commentaire_impression')) {
            Schema::table('bordereaux_livraison', function (Blueprint $table) {
                $table->dropColumn('commentaire_impression');
            });
        }
    }
};
