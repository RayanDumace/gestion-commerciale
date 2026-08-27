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
        if (!Schema::hasTable('livraisons')) {
            return;
        }

        // Ajouter la colonne seulement si elle n'existe pas
        // On ajoute sans spécifier 'after' pour éviter les problèmes avec les colonnes qui n'existent pas
        if (!Schema::hasColumn('livraisons', 'commentaire_impression')) {
            Schema::table('livraisons', function (Blueprint $table) {
                $table->text('commentaire_impression')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('livraisons')) {
            return;
        }

        // Supprimer la colonne seulement si elle existe
        if (Schema::hasColumn('livraisons', 'commentaire_impression')) {
            Schema::table('livraisons', function (Blueprint $table) {
                $table->dropColumn('commentaire_impression');
            });
        }
    }
};
