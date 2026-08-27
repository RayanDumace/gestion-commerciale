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
        if (!Schema::hasTable('facture_vente_directs')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        if (!Schema::hasColumn('facture_vente_directs', 'commentaire_impression')) {
            Schema::table('facture_vente_directs', function (Blueprint $table) {
                // Ajouter le champ pour stocker le commentaire formaté avant impression
                $table->text('commentaire_impression')->nullable()->after('commentaire');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('facture_vente_directs')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('facture_vente_directs', 'commentaire_impression')) {
            Schema::table('facture_vente_directs', function (Blueprint $table) {
                $table->dropColumn('commentaire_impression');
            });
        }
    }
};
