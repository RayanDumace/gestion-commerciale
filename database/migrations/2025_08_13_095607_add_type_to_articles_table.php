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
        Schema::table('articles', function (Blueprint $table) {
            // Modifier le type existant pour être un enum
            $table->enum('type', ['marchandise', 'matiere_premiere'])->default('marchandise')->change();

            // Champs pour les matières premières
            $table->unsignedBigInteger('categorie_mp_id')->nullable()->after('categorie_id')->comment('Catégorie MP si applicable');
            $table->unsignedBigInteger('responsable_id')->nullable()->after('categorie_mp_id')->comment('Responsable de la MP');
            $table->decimal('seuil_alerte', 15, 3)->nullable()->after('stock_max')->comment('Seuil d\'alerte stock');
            $table->decimal('stock_maximum', 15, 3)->nullable()->after('seuil_alerte')->comment('Stock maximum');
            $table->enum('conditions_stockage', ['ambiant', 'refrigere', 'congele', 'sec', 'hors_sol'])->nullable()->after('stock_maximum')->comment('Conditions de stockage');

            // Champs comptables
            $table->string('compte_comptable', 20)->nullable()->after('conditions_stockage')->comment('Compte comptable associé');

            // Métadonnées
            $table->text('tags')->nullable()->after('compte_comptable')->comment('Tags pour classification');
            $table->text('notes_internes')->nullable()->after('tags')->comment('Notes pour usage interne');

            // Index pour les performances
            $table->index('type');
            $table->index('categorie_mp_id');
            $table->index('responsable_id');
            $table->index('seuil_alerte');
            $table->index('compte_comptable');

            // Clés étrangères
            $table->foreign('categorie_mp_id')->references('id')->on('categories_mp')->onDelete('set null');
            $table->foreign('responsable_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // Supprimer les clés étrangères
            $table->dropForeign(['categorie_mp_id']);
            $table->dropForeign(['responsable_id']);

            // Supprimer les index
            $table->dropIndex(['type']);
            $table->dropIndex(['categorie_mp_id']);
            $table->dropIndex(['responsable_id']);
            $table->dropIndex(['seuil_alerte']);
            $table->dropIndex(['compte_comptable']);

            // Supprimer les colonnes
            $table->dropColumn([
                'categorie_mp_id',
                'responsable_id',
                'seuil_alerte',
                'stock_maximum',
                'conditions_stockage',
                'compte_comptable',
                'tags',
                'notes_internes'
            ]);

            // Remettre le type en string nullable
            $table->string('type')->nullable()->change();
        });
    }
};
