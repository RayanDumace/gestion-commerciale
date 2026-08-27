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
        Schema::table('categories_mp', function (Blueprint $table) {
            // Hiérarchie et responsabilité
            $table->unsignedBigInteger('categorie_parente_id')->nullable()->after('description');
            $table->unsignedBigInteger('responsable_id')->nullable()->after('categorie_parente_id');

            // Comptabilité et gestion
            $table->string('compte_comptable', 20)->nullable()->after('responsable_id');
            $table->string('unite_mesure', 10)->nullable()->after('compte_comptable');
            $table->decimal('taux_tva', 5, 2)->default(0)->after('unite_mesure');

            // Gestion des stocks
            $table->decimal('seuil_alerte', 10, 3)->nullable()->after('taux_tva');
            $table->enum('conditions_stockage', [
                'standard',
                'refrigere',
                'congele',
                'sec',
                'humide',
                'ventile',
                'obscurite'
            ])->nullable()->after('seuil_alerte');

            // Métadonnées
            $table->text('tags')->nullable()->after('conditions_stockage');
            $table->text('notes_internes')->nullable()->after('tags');

            // Audit
            $table->unsignedBigInteger('created_by')->nullable()->after('notes_internes');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');

            // Index pour les performances
            $table->index('categorie_parente_id');
            $table->index('responsable_id');
            $table->index('compte_comptable');
            $table->index('actif');

            // Clés étrangères
            $table->foreign('categorie_parente_id')->references('id')->on('categories_mp')->onDelete('set null');
            $table->foreign('responsable_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories_mp', function (Blueprint $table) {
            // Supprimer les clés étrangères
            $table->dropForeign(['categorie_parente_id']);
            $table->dropForeign(['responsable_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            // Supprimer les index
            $table->dropIndex(['categorie_parente_id']);
            $table->dropIndex(['responsable_id']);
            $table->dropIndex(['compte_comptable']);
            $table->dropIndex(['actif']);

            // Supprimer les colonnes
            $table->dropColumn([
                'categorie_parente_id',
                'responsable_id',
                'compte_comptable',
                'unite_mesure',
                'taux_tva',
                'seuil_alerte',
                'conditions_stockage',
                'tags',
                'notes_internes',
                'created_by',
                'updated_by'
            ]);
        });
    }
};
