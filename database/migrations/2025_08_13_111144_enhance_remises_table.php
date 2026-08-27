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
        Schema::table('remises', function (Blueprint $table) {
            // Renommer les colonnes existantes pour plus de clarté
            $table->renameColumn('categories', 'libelle');
            $table->renameColumn('taux', 'taux_remise');
            
            // Ajouter de nouveaux champs pour un ERP complet
            $table->string('code', 20)->unique()->after('id');
            $table->text('description')->nullable()->after('libelle');
            $table->decimal('taux_remise', 5, 2)->change(); // Changer le type pour decimal
            $table->enum('type_remise', ['pourcentage', 'montant_fixe', 'quantite'])->default('pourcentage')->after('taux_remise');
            $table->enum('categorie_client', ['particulier', 'professionnel', 'gros_client', 'distributeur', 'tous'])->default('tous')->after('type_remise');
            $table->boolean('actif')->default(true)->after('categorie_client');
            $table->date('date_debut')->nullable()->after('actif');
            $table->date('date_fin')->nullable()->after('date_debut');
            $table->decimal('montant_minimum', 15, 2)->nullable()->after('date_fin');
            $table->decimal('montant_maximum', 15, 2)->nullable()->after('montant_minimum');
            $table->integer('quantite_minimum')->nullable()->after('montant_maximum');
            $table->integer('quantite_maximum')->nullable()->after('quantite_minimum');
            $table->boolean('cumulable')->default(false)->after('quantite_maximum');
            $table->string('compte_comptable', 20)->nullable()->after('cumulable');
            $table->text('notes')->nullable()->after('compte_comptable');
            $table->unsignedBigInteger('created_by')->nullable()->after('notes');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');
            
            // Ajouter les clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            // Ajouter les index
            $table->index('code');
            $table->index('type_remise');
            $table->index('categorie_client');
            $table->index('actif');
            $table->index('taux_remise');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('remises', function (Blueprint $table) {
            // Supprimer les index
            $table->dropIndex(['code']);
            $table->dropIndex(['type_remise']);
            $table->dropIndex(['categorie_client']);
            $table->dropIndex(['actif']);
            $table->dropIndex(['taux_remise']);
            
            // Supprimer les clés étrangères
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            
            // Supprimer les nouvelles colonnes
            $table->dropColumn([
                'code', 'description', 'type_remise', 'categorie_client', 'actif',
                'date_debut', 'date_fin', 'montant_minimum', 'montant_maximum',
                'quantite_minimum', 'quantite_maximum', 'cumulable', 'compte_comptable',
                'notes', 'created_by', 'updated_by'
            ]);
            
            // Remettre les colonnes originales
            $table->renameColumn('libelle', 'categories');
            $table->renameColumn('taux_remise', 'taux');
            $table->string('taux')->change();
        });
    }
};
