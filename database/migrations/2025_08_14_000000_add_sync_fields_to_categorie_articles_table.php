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
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Champs pour la synchronisation avec les catégories MP et marchandises
            $table->unsignedBigInteger('categorie_mp_id')->nullable()->after('type_element')->comment('Référence vers categories_mp');
            $table->unsignedBigInteger('categorie_marchandise_id')->nullable()->after('categorie_mp_id')->comment('Référence vers categorie_marchandises');
            $table->string('source_sync')->nullable()->after('categorie_marchandise_id')->comment('Source de synchronisation: mp, marchandise, manuel');
            $table->timestamp('last_sync_at')->nullable()->after('source_sync')->comment('Dernière synchronisation');

            // Champs supplémentaires pour la compatibilité avec les catégories MP
            $table->unsignedBigInteger('responsable_id')->nullable()->after('last_sync_at')->comment('Responsable de la catégorie');
            $table->decimal('seuil_alerte', 10, 3)->nullable()->after('responsable_id')->comment('Seuil d\'alerte stock');
            $table->enum('conditions_stockage', [
                'standard',
                'refrigere',
                'congele',
                'sec',
                'humide',
                'ventile',
                'obscurite'
            ])->nullable()->after('seuil_alerte')->comment('Conditions de stockage');
            $table->text('tags')->nullable()->after('conditions_stockage')->comment('Tags pour classification');
            $table->text('notes_internes')->nullable()->after('tags')->comment('Notes internes');

            // Champs supplémentaires pour la compatibilité avec les catégories marchandises
            $table->enum('type_produit', ['PRODUIT_FINI', 'PRODUIT_SEMI_FINI', 'SOUS_TRAITANCE'])->nullable()->after('notes_internes')->comment('Type de produit');
            $table->enum('niveau_criticite', ['FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE'])->nullable()->after('type_produit')->comment('Niveau de criticité');
            $table->integer('delai_production_jours')->nullable()->after('niveau_criticite')->comment('Délai de production en jours');
            $table->decimal('cout_production_standard', 15, 2)->nullable()->after('delai_production_jours')->comment('Coût de production standard');
            $table->decimal('marge_beneficiaire', 5, 2)->nullable()->after('cout_production_standard')->comment('Marge bénéficiaire');

            // Index pour les performances
            $table->index('categorie_mp_id');
            $table->index('categorie_marchandise_id');
            $table->index('source_sync');
            $table->index('responsable_id');

            // Clés étrangères
            $table->foreign('categorie_mp_id')->references('id')->on('categories_mp')->onDelete('set null');
            $table->foreign('categorie_marchandise_id')->references('id')->on('categorie_marchandises')->onDelete('set null');
            $table->foreign('responsable_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categorie_articles', function (Blueprint $table) {
            // Supprimer les clés étrangères
            $table->dropForeign(['categorie_mp_id']);
            $table->dropForeign(['categorie_marchandise_id']);
            $table->dropForeign(['responsable_id']);

            // Supprimer les index
            $table->dropIndex(['categorie_mp_id']);
            $table->dropIndex(['categorie_marchandise_id']);
            $table->dropIndex(['source_sync']);
            $table->dropIndex(['responsable_id']);

            // Supprimer les colonnes
            $table->dropColumn([
                'categorie_mp_id',
                'categorie_marchandise_id',
                'source_sync',
                'last_sync_at',
                'responsable_id',
                'seuil_alerte',
                'conditions_stockage',
                'tags',
                'notes_internes',
                'type_produit',
                'niveau_criticite',
                'delai_production_jours',
                'cout_production_standard',
                'marge_beneficiaire'
            ]);
        });
    }
};
